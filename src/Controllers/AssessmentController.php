<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Repositories\{AssessmentRepository, ClassRepository, GradingRepository};
use E2060\Repositories\TeacherRepository;
use E2060\Security\AssessmentRolePolicy;
use E2060\Services\AuthService;
use E2060\Services\AcademicService;

class AssessmentController extends Controller
{
    public function __construct(
        private AssessmentRepository $assessmentRepo,
        private ClassRepository $classRepo,
        private GradingRepository $gradingRepo,
        private AcademicService $academicService,
        private AuthService $auth,
        private TeacherRepository $teacherRepo
    ) {
    }

    /**
     * Display list of assessments
     */
    public function index(): string
    {
        $period = trim((string)$this->input('period', 'all'));
        if ($period === '' && $this->input('year') !== null) {
            $legacyYear = trim((string)$this->input('year', date('Y')));
            $legacyTerm = (int)$this->input('term', 0);
            $period = $legacyTerm > 0 ? $legacyYear . '-' . $legacyTerm : 'all';
        }
        if ($period !== 'all' && !preg_match('/^\d{4}-[1-3]$/', $period)) $period = 'all';
        $user = $this->auth->getCurrentUser();
        $teacherUserId = $user && $this->roleIsTeacher($user) && !$this->roleIsAdministrator($user) ? (int)$user['id'] : null;
        $allRows = $this->assessmentRepo->all('', 0, $teacherUserId);
        $teacherClasses = [];
        if ($teacherUserId !== null) {
            $teacherProfile = $this->teacherRepo->findByUserId($teacherUserId);
            if ($teacherProfile) $teacherClasses = $this->classRepo->getByTeacher((int)$teacherProfile['id']);
        }
        $periods = [];
        $grouped = [];
        foreach ($allRows as $row) {
            $periodKey = $row['academic_year'] . '-' . (int)$row['term'];
            $periods[$periodKey] = ['value' => $periodKey, 'year' => $row['academic_year'], 'term' => (int)$row['term']];
            if ($period !== 'all' && $periodKey !== $period) continue;
            $groupKey = implode('|', [
                $row['title'], $row['assessment_type_id'], $row['academic_year'], $row['term'],
                $row['assessment_date'], $row['created_by_user_id'] ?? $row['created_by'] ?? '',
            ]);
            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'id' => (int)$row['id'], 'title' => $row['title'],
                    'assessment_type_name' => $row['assessment_type_name'],
                    'academic_year' => $row['academic_year'], 'term' => (int)$row['term'],
                    'assessment_date' => $row['assessment_date'], 'sheets' => 0,
                    'approved_sheets' => 0, 'missing_sheets' => 0,
                    'locked_sheets' => 0, 'assessment_ids' => [],
                ];
            }
            $grouped[$groupKey]['assessment_ids'][] = (int)$row['id'];
            $grouped[$groupKey]['sheets']++;
            $status = strtolower((string)($row['submission_status'] ?? ''));
            if (!empty($row['is_locked']) || $status === 'locked') {
                $grouped[$groupKey]['locked_sheets']++;
            }
            $complete = in_array($status, ['approved', 'locked'], true)
                && (int)($row['submitted_count'] ?? 0) >= (int)($row['total_students'] ?? 0)
                && (int)($row['total_students'] ?? 0) > 0;
            if ($complete) $grouped[$groupKey]['approved_sheets']++;
            else $grouped[$groupKey]['missing_sheets']++;
        }
        usort($periods, static fn(array $a, array $b): int => [$b['year'], $b['term']] <=> [$a['year'], $a['term']]);
        $assessments = array_values(array_filter($grouped, function (array $group): bool {
            $view = (string)$this->input('view', 'marks');
            return $view !== 'missing' || $group['missing_sheets'] > 0;
        }));
        $viewMode = (string)$this->input('view', 'marks') === 'missing' ? 'missing' : 'marks';
        $summaryYear = $period === 'all' ? date('Y') : substr($period, 0, 4);
        $summaryTerm = $period === 'all' ? 0 : (int)substr($period, 5, 1);
        $summary = $this->assessmentRepo->dashboardSummary($summaryYear, $summaryTerm);
        $markSummary = $this->assessmentRepo->markEntrySummary($summaryYear, $summaryTerm);
        $missingTeacherEntries = $viewMode === 'missing'
            ? $this->assessmentRepo->teachersWithMissingMarks(
                $period === 'all' ? '' : $summaryYear,
                $summaryTerm,
                $teacherUserId
            )
            : [];
        
        return $this->view('assessments/index', [
            'assessments' => $assessments,
            'academic_year' => $summaryYear,
            'term' => $summaryTerm,
            'period' => $period,
            'periods' => array_values($periods),
            'view_mode' => $viewMode,
            'summary' => $summary,
            'mark_summary' => $markSummary,
            'missing_teacher_entries' => $missingTeacherEntries,
            'teacher_classes' => $teacherClasses,
            'assessment_streams' => $this->classRepo->getActiveStreams(),
            'assessment_grades' => $this->classRepo->getGrades(),
            'user' => $user,
            'is_assessment_admin' => $this->roleIsAdministrator($user ?? []),
            'can_lock_assessment' => AssessmentRolePolicy::canLock($user ?? []),
            'title' => 'Assessments Management',
        ]);
    }

    /**
     * Show create assessment form
     */
    public function create(): string
    {
        $this->requireAdministrator();
        $academicYear = (string)$this->input('year', date('Y'));
        $sections = $this->assessmentRepo->getAvailableSections($academicYear);
        $subjects = $this->assessmentRepo->getAvailableSubjects();
        $assessmentTypes = $this->assessmentRepo->getTypes();
        $gradingScales   = $this->assessmentRepo->getGradingScales();

        return $this->view('assessments/create', [
            'sections'         => $sections,
            'subjects'         => $subjects,
            'assessment_types' => $assessmentTypes,
            'grading_scales'   => $gradingScales,
            'academic_year'    => $academicYear,
            'user'             => $this->auth->getCurrentUser(),
            'title'            => 'Create Assessment',
        ]);
    }

    /**
     * Store new assessment
     */
    public function store(): void
    {
        try {
            $user = $this->auth->getCurrentUser();
            if (!$user) {
                throw new \RuntimeException('Please sign in again.');
            }
            if (!$this->roleIsAdministrator($user)) {
                throw new \RuntimeException('Only administrators can create assessment definitions.');
            }

            $assessmentTypeId  = (int)$this->input('assessment_type_id');
            $year = trim((string)$this->input('academic_year', date('Y')));
            $streamIds = (array)$this->input('stream_ids', []);
            if (!$streamIds) {
                $streamIds = array_column($this->assessmentRepo->getAvailableSections($year), 'stream_id');
            }
            $allSubjects = $this->input('subject_mode') === 'all';
            $subjectIds = $allSubjects
                ? array_column($this->assessmentRepo->getAvailableSubjects(), 'id')
                : (array)$this->input('subject_ids', []);

            $title = trim((string)$this->input('title', ''));
            $term = (int)$this->input('term', 1);
            if ($title === '' || !$assessmentTypeId || !$subjectIds || !preg_match('/^\d{4}$/', $year) || !in_array($term, [1,2,3], true)) {
                $_SESSION['error'] = 'Enter the assessment name, year, term, type and at least one subject.';
                $this->redirect('/assessments/create');
                return;
            }
            if (!$streamIds) {
                $_SESSION['error'] = 'No subject class assignments were found for ' . $year . '. Assign subjects to grade streams for this academic year, then create the assessment again.';
                $this->redirect('/assessments/create');
                return;
            }

            $data = [
                'assessment_type_id' => $assessmentTypeId,
                'title'              => $title,
                'description'        => $this->input('description'),
                'academic_year'      => $year,
                'term'               => $term,
                'assessment_date'    => $this->input('assessment_date') ?: date('Y-m-d'),
                'due_date'           => $this->input('due_date') ?: null,
                'grading_scale_id'   => (int)$this->input('grading_scale_id', 0),
            ];

            $teacher = $this->teacherRepo->findByUserId((int)$user['id']);
            $ids = $this->assessmentRepo->createBatch($data, $streamIds, $subjectIds, $teacher ? (int)$teacher['id'] : null, (int)$user['id']);
            $_SESSION['flash'] = count($ids) . ' subject mark sheet' . (count($ids) === 1 ? '' : 's') . ' created. Maximum marks are set during marks entry.';
            $this->redirect('/assessments/' . $ids[0]);
        } catch (\Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/assessments/create');
        }
    }

    /**
     * Show assessment details
     */
    public function show(): string
    {
        $id = (int)$this->input('id');
        $assessment = $this->assessmentRepo->find($id);
        
        if (!$assessment) {
            return $this->view('errors/404', ['title' => 'Assessment Not Found']);
        }

        $this->assertClassAccess($this->auth->getCurrentUser(), $this->classRepo->find((int)$assessment['class_id']));

        $marks = $this->gradingRepo->getAssessmentMarks($id);
        $submission = $this->gradingRepo->getSubmissionStatus($id, (int)$assessment['class_id']);
        $markedCount = $this->assessmentRepo->getMarkedCount($id);
        $averageScore = $this->assessmentRepo->getAverageScore($id);
        $user = $this->auth->getCurrentUser();

        return $this->view('assessments/show', [
            'assessment' => $assessment,
            'marks' => $marks,
            'marked_count' => $markedCount,
            'average_score' => $averageScore,
            'missing_count' => count(array_filter($marks, static fn($mark) => ($mark['special_code'] ?? null) === 'X')),
            'irregularity_count' => count(array_filter($marks, static fn($mark) => ($mark['special_code'] ?? null) === 'Y')),
            'user' => $user,
            'is_assessment_admin' => $this->roleIsAdministrator($user ?? []),
            'can_lock_assessment' => AssessmentRolePolicy::canLock($user ?? []),
            'submission' => $submission,
            'title' => $assessment['title'],
        ]);
    }

    /** Display the full class results for a selected grade and stream. */
    public function results(): string
    {
        $id = (int)$this->input('id');
        $assessment = $this->assessmentRepo->find($id);
        if (!$assessment) return $this->view('errors/404', ['title' => 'Assessment Not Found']);

        $user = $this->auth->getCurrentUser();
        $sheets = $this->assessmentRepo->getMarkingSheetsForAssessment($assessment);
        $allowedClassIds = null;
        if (!$this->roleIsAdministrator($user ?? [])) {
            $teacher = $user ? $this->teacherRepo->findByUserId((int)$user['id']) : null;
            $allowedClassIds = $teacher
                ? array_map('intval', array_column($this->classRepo->getByTeacher((int)$teacher['id'], (string)$assessment['academic_year']), 'id'))
                : [];
            $allowedMap = array_fill_keys($allowedClassIds, true);
            $sheets = array_values(array_filter($sheets, static fn(array $sheet): bool => isset($allowedMap[(int)$sheet['class_id']])));
        }

        $streams = [];
        $grades = [];
        foreach ($sheets as $sheet) {
            $streams[(int)$sheet['stream_id']] = [
                'id' => (int)$sheet['stream_id'], 'grade_id' => (int)$sheet['grade_id'],
                'label' => $sheet['grade_name'] . ' ' . $sheet['stream_name'],
            ];
            $grades[(int)$sheet['grade_id']] = [
                'id' => (int)$sheet['grade_id'],
                'label' => $sheet['grade_name'],
            ];
        }
        $gradeIds = array_column(array_values($grades), 'id');
        foreach ($this->assessmentRepo->getStreamsWithActiveStudentsForGrades($gradeIds, $allowedClassIds) as $stream) {
            $streams[(int)$stream['id']] = [
                'id' => (int)$stream['id'], 'grade_id' => (int)$stream['grade_id'],
                'label' => $stream['grade_name'] . ' ' . $stream['stream_name'],
            ];
        }
        $streams = array_values($streams);
        $scope = trim((string)$this->input('scope', ''));
        $streamId = 0;
        $gradeId = 0;
        if (preg_match('/^stream:(\d+)$/', $scope, $matches)) {
            $streamId = (int)$matches[1];
        } elseif (preg_match('/^grade:(\d+)$/', $scope, $matches)) {
            $gradeId = (int)$matches[1];
        } else {
            $streamId = max(0, (int)$this->input('stream_id', 0));
            $gradeId = max(0, (int)$this->input('grade_id', 0));
        }
        $selectedStream = null;
        foreach ($streams as $stream) if ($stream['id'] === $streamId) { $selectedStream = $stream; break; }
        if ($selectedStream === null && isset($grades[$gradeId])) {
            $selectedStream = [
                'id' => 0,
                'grade_id' => $gradeId,
                'label' => $grades[$gradeId]['label'] . ' (All Streams)',
                'is_grade' => true,
            ];
        }

        $students = [];
        $subjects = [];
        $marks = [];
        if ($selectedStream) {
            $selectedGradeId = (int)$selectedStream['grade_id'];
            $roster = $this->assessmentRepo->getActiveStudentsForScope(
                !empty($selectedStream['is_grade']) ? null : $streamId,
                !empty($selectedStream['is_grade']) ? $selectedGradeId : null,
                $allowedClassIds
            );
            foreach ($roster as $student) {
                $studentId = (int)$student['student_id'];
                $students[$studentId] = [
                    'id' => $studentId, 'admission_number' => $student['admission_number'],
                    'first_name' => $student['first_name'], 'middle_name' => $student['middle_name'], 'last_name' => $student['last_name'],
                    'gender' => $student['gender'], 'stream_id' => (int)$student['stream_id'],
                    'stream_name' => $student['stream_name'],
                ];
            }
            foreach ($this->assessmentRepo->getEventResultsForScope($assessment, null, $selectedGradeId, $allowedClassIds) as $row) {
                $studentId = (int)$row['student_id'];
                $subjectId = (int)$row['subject_id'];
                $subjects[$subjectId] = [
                    'id' => $subjectId, 'code' => $row['subject_code'], 'name' => $row['subject_name'],
                    'max_score' => $row['max_score'], 'scale_type' => $row['scale_type'],
                ];
                if (isset($students[$studentId]) && $row['mark_id'] !== null) {
                    $existingMark = $marks[$studentId][$subjectId] ?? null;
                    $matchesCurrentStream = (int)$row['assessment_stream_id'] === (int)$students[$studentId]['stream_id'];
                    $existingMatchesCurrentStream = $existingMark !== null
                        && (int)$existingMark['assessment_stream_id'] === (int)$students[$studentId]['stream_id'];
                    if ($existingMark === null || ($matchesCurrentStream && !$existingMatchesCurrentStream)) {
                        $marks[$studentId][$subjectId] = $row;
                    }
                }
            }
        }
        $resultStreamCount = count(array_unique(array_column(array_values($students), 'stream_name')));

        return $this->view('assessments/results', [
            'assessment' => $assessment, 'streams' => $streams, 'grades' => array_values($grades),
            'selected_stream' => $selectedStream, 'selected_stream_id' => $streamId, 'selected_grade_id' => $gradeId,
            'students' => array_values($students), 'subjects' => array_values($subjects), 'marks' => $marks,
            'result_stream_count' => $resultStreamCount,
            'school' => (new \E2060\Services\SchoolInformationService())->get(),
            'is_assessment_admin' => $this->roleIsAdministrator($user ?? []), 'title' => 'Assessment Results',
        ]);
    }

    /**
     * Show edit assessment form
     */
    public function edit(): string
    {
        $this->requireAdministrator();
        $id = (int)$this->input('id');
        $assessment = $this->assessmentRepo->find($id);
        
        if (!$assessment) {
            return $this->view('errors/404', ['title' => 'Assessment Not Found']);
        }

        return $this->view('assessments/edit', [
            'assessment' => $assessment,
            'title' => 'Edit Assessment',
        ]);
    }

    /**
     * Update assessment
     */
    public function update(): void
    {
        $this->requireAdministrator();
        try {
            $id = (int)$this->input('id');
            $assessment = $this->assessmentRepo->find($id);
            
            if (!$assessment) {
                $this->json(['error' => 'Assessment not found'], 404);
                return;
            }

            $data = [
                'title' => $this->input('title'),
                'description' => $this->input('description'),
                'assessment_date' => $this->input('assessment_date'),
                'due_date' => $this->input('due_date') ?: null,
                'status' => $this->input('status'),
            ];

            $this->assessmentRepo->updateEvent($id, $data);
            
            $this->redirect('/assessments');
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Delete assessment
     */
    public function delete(): void
    {
        $this->requireAdministrator();
        try {
            $id = (int)$this->input('id');
            
            $this->assessmentRepo->delete($id);
            
            $this->redirect('/assessments');
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Show marks entry form
     */
    public function enterMarks(): string
    {
        $id = (int)$this->input('id');
        $assessment = $this->assessmentRepo->find($id);
        
        if (!$assessment) {
            return $this->view('errors/404', ['title' => 'Assessment Not Found']);
        }

        $class = $this->classRepo->find($assessment['class_id']);
        $user = $this->auth->getCurrentUser();
        $this->assertClassAccess($user, $class);
        $isAdministrator = $this->roleIsAdministrator($user ?? []);
        $teacher = (!$isAdministrator && $this->roleIsTeacher($user ?? []) && $user)
            ? $this->teacherRepo->findByUserId((int)$user['id'])
            : null;
        $markingSheets = $isAdministrator
            ? $this->assessmentRepo->getMarkingSheetsForAssessment($assessment)
            : ($teacher
                ? $this->assessmentRepo->getMarkingSheetsForAssessment($assessment, (int)$teacher['id'])
                : []);
        if ($markingSheets) {
            $selectedSheet = null;
            $requestedSheetId = (int)$this->input('sheet_id', 0);
            if ($requestedSheetId > 0) {
                foreach ($markingSheets as $sheet) {
                    if ((int)$sheet['assessment_id'] === $requestedSheetId) { $selectedSheet = $sheet; break; }
                }
            }
            if (!$selectedSheet) {
                $requestedClassId = (int)$this->input('class_id', $class['id']);
                $requestedSubjectId = (int)$this->input('subject_id', $assessment['subject_id']);
                foreach ($markingSheets as $sheet) {
                    if ((int)$sheet['class_id'] === $requestedClassId && (int)$sheet['subject_id'] === $requestedSubjectId) { $selectedSheet = $sheet; break; }
                }
            }
            if ($selectedSheet && (int)$selectedSheet['assessment_id'] !== $id) {
                $this->redirect('/assessments/' . (int)$selectedSheet['assessment_id'] . '/marks?class_id=' . (int)$selectedSheet['class_id'] . '&subject_id=' . (int)$selectedSheet['subject_id']);
            }
            if ($selectedSheet) {
                $assessment['subject_id'] = $selectedSheet['subject_id'];
                $assessment['subject_name'] = $selectedSheet['subject_name'];
                $class = $this->classRepo->find((int)$selectedSheet['class_id']);
            }
        }
        // The class roster is defined by the assessment class's grade and stream.
        // Many active students are not separately inserted into class_enrollments,
        // so using that optional table here left teachers with an empty mark sheet.
        $enrollments = $this->classRepo->getActiveStudentsForClass((int)$assessment['class_id']);
        $marks = $this->gradingRepo->getAssessmentMarks($id);
        $submission = $this->gradingRepo->getSubmissionStatus($id, (int)$assessment['class_id']);
        $resolvedScaleId = $this->assessmentRepo->ensureGradingScale($assessment);
        if ($resolvedScaleId) $assessment['grading_scale_id'] = $resolvedScaleId;
        $gradingRanges = $resolvedScaleId ? $this->gradingRepo->getScaleRanges($resolvedScaleId) : [];
        $readOnly = !empty($assessment['is_locked']) || ($submission['status'] ?? '') === 'Locked';

        $marksMap = [];
        foreach ($marks as $mark) {
            $marksMap[$mark['student_id']] = $mark;
        }

        return $this->view('assessments/enter-marks', [
            'assessment' => $assessment,
            'class' => $class,
            'enrollments' => $enrollments,
            'marks' => $marksMap,
            'submission' => $submission,
            'user' => $user,
            'grading_ranges' => $gradingRanges,
            'read_only' => $readOnly,
            'is_administrator' => $isAdministrator,
            'marking_sheets' => $markingSheets,
            'selected_class_id' => (int)($class['id'] ?? $assessment['class_id']),
            'selected_subject_id' => (int)$assessment['subject_id'],
            'title' => 'Enter Marks',
        ]);
    }

    /**
     * Save marks
     */
    public function saveMarks(): void
    {
        try {
            $assessmentId = (int)$this->input('assessment_id');
            $marks = (array)$this->input('marks', []);
            $comments = (array)$this->input('comments', []);
            $user = $this->auth->getCurrentUser();
            if (!$user) throw new \RuntimeException('Please sign in again.');
            $assessment = $this->assessmentRepo->find($assessmentId);
            if (!$assessment) throw new \RuntimeException('Assessment not found.');
            $resolvedScaleId = $this->assessmentRepo->ensureGradingScale($assessment);
            if ($resolvedScaleId) $assessment['grading_scale_id'] = $resolvedScaleId;
            $class = $this->classRepo->find((int)$assessment['class_id']);
            $this->assertClassAccess($user, $class);
            if (!empty($assessment['is_locked'])) throw new \RuntimeException('This result set is locked.');
            $submission = $this->gradingRepo->getSubmissionStatus($assessmentId, (int)$assessment['class_id']);
            if ($submission && $submission['status'] === 'Locked') {
                throw new \RuntimeException('These results are locked. Ask an administrator to reopen them.');
            }

            $studentRows = $this->classRepo->getActiveStudentsForClass((int)$assessment['class_id']);
            $studentIds = array_map('intval', array_column($studentRows, 'student_id'));
            $teacher = $this->teacherRepo->findByUserId((int)$user['id']);
            $result = $this->gradingRepo->saveAssessmentMarks(
                $assessmentId,
                max(1, (int)($this->input('max_score') ?: ($assessment['effective_max_score'] ?? 100))),
                $marks,
                $comments,
                $studentIds,
                (int)$user['id'],
                $teacher ? (int)$teacher['id'] : null
            );
            $this->gradingRepo->saveApprovedSubmission(
                $assessmentId,
                (int)$assessment['class_id'],
                $teacher ? (int)$teacher['id'] : null,
                (int)$user['id'],
                ['marked' => $result['marked'], 'total' => count($studentIds)]
            );
            $this->json(['status' => 'success', 'results' => $result]);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get assessment marks API
     */
    public function getMarks(): void
    {
        $assessmentId = (int)$this->input('id');
        $assessment = $this->assessmentRepo->find($assessmentId);
        $this->assertClassAccess($this->auth->getCurrentUser(), $assessment ? $this->classRepo->find((int)$assessment['class_id']) : null);
        $marks = $this->gradingRepo->getAssessmentMarks($assessmentId);
        
        $this->json(['marks' => $marks]);
    }

    public function approve(): void
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !$this->roleIsAdministrator($user)) {
            http_response_code(403);
            $this->redirect('/assessments');
        }
        try {
            $this->assessmentRepo->approveMarkSheet((int)$this->input('id'), (int)$user['id']);
            $_SESSION['flash'] = 'Submitted marks approved.';
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('/assessments/' . (int)$this->input('id'));
    }

    public function lock(): void
    {
        $this->setLockState(true);
    }

    public function unlock(): void
    {
        $this->setLockState(false);
    }

    public function lockGroup(): void
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !AssessmentRolePolicy::canLock($user)) {
            http_response_code(403);
            $this->redirect('/assessments');
        }

        $ids = $this->input('assessment_ids', []);
        $lockedValue = $this->input('locked', '1');
        if (!is_array($ids) || !is_scalar($lockedValue) || !in_array((string)$lockedValue, ['0', '1'], true)) {
            $_SESSION['error'] = 'Invalid assessment lock request.';
            $this->redirect('/assessments');
            return;
        }

        try {
            $locked = (string)$lockedValue === '1';
            $this->assessmentRepo->setMarkSheetsLocked(
                array_map('intval', $ids),
                (int)$user['id'],
                $locked
            );
            $_SESSION['flash'] = $locked ? 'Assessment mark sheets locked.' : 'Assessment mark sheets reopened for correction.';
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('/assessments');
    }

    private function setLockState(bool $locked): void
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !AssessmentRolePolicy::canLock($user)) {
            http_response_code(403);
            $this->redirect('/assessments');
        }
        $id = (int)$this->input('id');
        try {
            $this->assessmentRepo->setMarkSheetLocked($id, (int)$user['id'], $locked);
            $_SESSION['flash'] = $locked ? 'Results locked.' : 'Results reopened for correction.';
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('/assessments/' . $id);
    }

    private function roleIsTeacher(array $user): bool
    {
        return stripos((string)($user['role_name'] ?? ''), 'teacher') !== false;
    }

    private function roleIsAdministrator(array $user): bool
    {
        $role = strtolower((string)($user['role_name'] ?? ''));
        return str_contains($role, 'admin') || str_contains($role, 'head') || str_contains($role, 'principal')
            || str_contains($role, 'dean') || str_contains($role, 'deput');
    }

    private function requireAdministrator(): void
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !$this->roleIsAdministrator($user)) {
            http_response_code(403);
            $this->redirect('/assessments');
        }
    }

    private function assertClassAccess(?array $user, ?array $class): void
    {
        if (!$user || !$class) throw new \RuntimeException('Class not found.');
        if ($this->roleIsAdministrator($user)) return;
        if (!$this->roleIsTeacher($user) || (int)($class['teacher_user_id'] ?? 0) !== (int)$user['id']) {
            http_response_code(403);
            throw new \RuntimeException('You can only access classes and subjects assigned to you.');
        }
    }
}
