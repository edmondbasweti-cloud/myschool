<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Repositories\{TranscriptRepository, StudentRepository, GradingRepository};
use E2060\Services\AcademicService;
use E2060\Services\PermissionService;
use E2060\Services\AuthService;
use E2060\Services\PdfExportService;
use E2060\Core\Database;

class TranscriptController extends Controller
{
    public function __construct(
        private TranscriptRepository $transcriptRepo,
        private StudentRepository $studentRepo,
        private GradingRepository $gradingRepo,
        private PermissionService $permissions,
        private AcademicService $academicService,
        private AuthService $authService,
        private Database $db,
        private PdfExportService $pdf
    ) {
    }

    /**
     * Display student transcripts
     */
    public function index(): string
    {
        $typeId = max(0, (int)$this->input('assessment_type_id', 0));
        $year = trim((string)$this->input('academic_year', date('Y')));
        if (!preg_match('/^\d{4}$/', $year)) $year = date('Y');
        $term = (int)$this->input('term', 1);
        if (!in_array($term, [1, 2, 3], true)) $term = 1;
        $gradeId = max(0, (int)$this->input('grade_id', 0));
        $streamId = max(0, (int)$this->input('stream_id', 0));
        $studentId = max(0, (int)$this->input('student_id', 0));
        $types = $this->transcriptRepo->getAssessmentReportTypes();
        $grades = $this->transcriptRepo->getAssessmentReportGrades();
        $streams = $this->transcriptRepo->getAssessmentReportStreams($gradeId);
        $events = $this->transcriptRepo->getAssessmentReportEvents($typeId, $year, $term, $gradeId, $streamId);
        $eventId = max(0, (int)$this->input('event_id', 0));
        $selectedEvent = null;
        foreach ($events as $event) {
            if ((int)$event['event_id'] === $eventId) { $selectedEvent = $event; break; }
        }
        $students = $this->transcriptRepo->getAssessmentReportStudents($gradeId, $streamId);
        if ($studentId && !in_array($studentId, array_map('intval', array_column($students, 'id')), true)) $studentId = 0;

        $columns = [];
        $marks = [];
        if ($selectedEvent && $typeId && $gradeId) {
            $rows = $this->transcriptRepo->getAssessmentReportRows(
                $typeId, $year, $term, $gradeId, $streamId,
                (string)$selectedEvent['title'], (string)$selectedEvent['assessment_date']
            );
            foreach ($rows as $row) {
                $subjectId = (int)$row['subject_id'];
                $columns[$subjectId] = [
                    'subject_id' => $subjectId,
                    'subject_code' => $row['subject_code'],
                    'subject_name' => $row['subject_name'],
                    'max_score' => $row['max_score'],
                ];
                if ($row['student_id'] !== null) {
                    $marks[(int)$row['student_id']][$subjectId] = $row;
                }
            }
        }
        return $this->renderPage('transcripts/index', [
            'types' => $types,
            'grades' => $grades,
            'streams' => $streams,
            'events' => $events,
            'students' => $students,
            'columns' => array_values($columns),
            'marks' => $marks,
            'selectedTypeId' => $typeId,
            'academicYear' => $year,
            'selectedTerm' => $term,
            'selectedGradeId' => $gradeId,
            'selectedStreamId' => $streamId,
            'selectedEventId' => $eventId,
            'selectedStudentId' => $studentId,
            'selectedEvent' => $selectedEvent,
            'title' => 'Assessment Reports',
        ]);
    }

    /**
     * Show transcript details
     */
    public function show(): string
    {
        $id = (int)$this->input('id');
        $transcript = $this->transcriptRepo->find($id);
        
        if (!$transcript) {
            return $this->renderPage('errors/404', ['title' => 'Transcript Not Found']);
        }

        $details = $this->transcriptRepo->getDetails($id);
        $student = $this->studentRepo->findById((int)$transcript['student_id']);

        return $this->renderPage('transcripts/show', [
            'transcript' => $transcript,
            'details' => $details,
            'student' => $student,
            'title' => 'Transcript - ' . $transcript['academic_year'],
        ]);
    }

    /**
     * Generate transcript
     */
    public function generate(): string
    {
        $studentId = (int)$this->input('student_id');
        $academicYear = $this->input('academic_year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);
        $student = $studentId > 0 ? $this->studentRepo->findById($studentId) : null;

        return $this->renderPage('transcripts/generate', [
            'student' => $student,
            'studentId' => $studentId,
            'studentNotFound' => $studentId > 0 && !$student,
            'academic_year' => $academicYear,
            'term' => $term,
            'title' => 'Generate Transcript',
        ]);
    }

    /**
     * Store generated transcript
     */
    public function storeGenerated(): void
    {
        try {
            $studentId = (int)$this->input('student_id');
            $academicYear = $this->input('academic_year');
            $term = (int)$this->input('term');
            
            $transcriptId = $this->academicService->generateTranscript($studentId, $academicYear, $term);
            
            $this->redirect("/transcripts/{$transcriptId}");
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Show or create report card
     */
    public function reportCard(): string
    {
        $user = $this->authService->getCurrentUser();
        $studentPortal = strtolower(trim((string)($user['role_name'] ?? ''))) === 'student';
        $studentId = $studentPortal ? 0 : max(0, (int)$this->input('student_id', 0));
        $canViewFeePayments = $this->permissions->canAny(['finance.view', 'finance.manage']);
        $academicYear = trim((string)$this->input('academic_year', date('Y')));
        if (!preg_match('/^\d{4}$/', $academicYear)) $academicYear = date('Y');
        $term = (int)$this->input('term', 1);
        if (!in_array($term, [1, 2, 3], true)) $term = 1;

        if ($studentPortal) {
            $linkedStudent = $this->db->queryOne(
                'SELECT id FROM students WHERE portal_user_id=? AND deleted_at IS NULL LIMIT 1',
                [(int)$user['id']]
            );
            if (!$linkedStudent) {
                http_response_code(404);
                return \E2060\Core\ErrorPage::respond(404, 'No student profile is linked to this account.');
            }
            $studentId = (int)$linkedStudent['id'];
            $termPeriod = $this->db->queryOne(
                'SELECT academic_year,term FROM term_grades WHERE student_id=? ORDER BY academic_year DESC,term DESC,updated_at DESC LIMIT 1',
                [$studentId]
            );
            $assessmentPeriod = $this->db->queryOne(
                'SELECT a.academic_year,a.term FROM student_marks sm JOIN assessments a ON a.id=sm.assessment_id
                 LEFT JOIN assessment_submissions submission ON submission.assessment_id=a.id AND submission.class_id=a.class_id
                 WHERE sm.student_id=? AND sm.is_marked=1 AND (submission.status IN ("Approved","Locked") OR a.is_locked=1)
                 ORDER BY a.academic_year DESC,a.term DESC,a.assessment_date DESC LIMIT 1',
                [$studentId]
            );
            $periods = array_values(array_filter([$termPeriod, $assessmentPeriod]));
            usort($periods, static fn(array $a, array $b): int => ((int)$b['academic_year'] <=> (int)$a['academic_year']) ?: ((int)$b['term'] <=> (int)$a['term']));
            if (!$periods) {
                http_response_code(404);
                return \E2060\Core\ErrorPage::respond(404, 'No published results are available for your report card yet.');
            }
            $academicYear = (string)$periods[0]['academic_year'];
            $term = (int)$periods[0]['term'];
            $canViewFeePayments = false;
        }

        if ($studentId < 1) {
            $gradeId = max(0, (int)$this->input('grade_id', 0));
            $streamId = max(0, (int)$this->input('stream_id', 0));
            $grades = $this->transcriptRepo->getAssessmentReportGrades();
            $streams = $this->transcriptRepo->getAssessmentReportStreams($gradeId);
            $students = $this->transcriptRepo->getAssessmentReportStudents($gradeId, $streamId);
            if ((string)$this->input('print_all', '') === '1' && $students) {
                $cards = [];
                $gradingScaleIds = [];
                foreach ($students as $studentRow) {
                    $cardId = $this->transcriptRepo->findOrCreateReportCard((int)$studentRow['id'], $academicYear, $term);
                    $card = $this->transcriptRepo->getReportCard($cardId);
                    $subjectRows = $this->transcriptRepo->getAssessmentReportCardSubjects((int)$studentRow['id'], $academicYear, $term)
                        ?: $this->transcriptRepo->getReportCardSubjects($cardId);
                    $scoredRows = array_values(array_filter($subjectRows, static fn(array $row): bool => $row['score'] !== null));
                    if ($card && $scoredRows) {
                        $card['overall_score'] = array_sum(array_map(static fn(array $row): float => (float)$row['score'], $scoredRows)) / count($scoredRows);
                        $scaleKey = (int)$studentRow['grade_id'] . ':' . (int)$studentRow['stream_id'];
                        if (!array_key_exists($scaleKey, $gradingScaleIds)) {
                            $gradingScaleIds[$scaleKey] = $this->transcriptRepo->getAssessmentReportGradingScaleId(
                                (int)$studentRow['grade_id'],
                                (int)$studentRow['stream_id'],
                                $academicYear,
                                $term
                            );
                        }
                        $this->applyOverallGrade($card, $gradingScaleIds[$scaleKey]);
                    }
                    if ($card) {
                        $card['form_teacher_comment'] = $this->generateFormTeacherRemark(
                            $scoredRows ? (float)$card['overall_score'] : null
                        );
                    }
                    $feePayments = $canViewFeePayments
                        ? $this->transcriptRepo->getAssessmentReportCardPayments((int)$studentRow['id'], $academicYear, $term)
                        : [];
                    $feeBalance = $canViewFeePayments
                        ? $this->transcriptRepo->getAssessmentReportCardFeeBalance((int)$studentRow['id'], $academicYear, $term)
                        : 0.0;
                    $performanceTrend = $this->transcriptRepo->getAssessmentReportCardPerformanceTrend((int)$studentRow['id']);
                    $cards[] = [
                        'card' => $card,
                        'student' => $studentRow,
                        'subjects' => $subjectRows,
                        'performanceTrend' => $performanceTrend,
                        'feePayments' => $feePayments,
                        'feePaymentTotal' => array_sum(array_map(static fn(array $payment): float => (float)$payment['amount'], $feePayments)),
                        'feeBalance' => $feeBalance,
                    ];
                }
                $this->assignReportCardPositions($cards);
                return $this->renderPage('transcripts/report-cards-print', [
                    'cards' => $cards,
                    'academicYear' => $academicYear,
                    'term' => $term,
                    'school' => (new \E2060\Services\SchoolInformationService())->get(),
                    'gradeName' => (string)(array_column($grades, 'name', 'id')[$gradeId] ?? ''),
                    'streamName' => (string)(array_column($streams, 'name', 'id')[$streamId] ?? 'All streams'),
                    'canViewFeePayments' => $canViewFeePayments,
                    'title' => 'Print Report Cards',
                ]);
            }
            $subjectsByStudent = [];
            if ($students) {
                $studentIds = array_map(static fn(array $student): int => (int)$student['id'], $students);
                $subjectsByStudent = $this->transcriptRepo->getAssessmentReportCardSubjectsForStudents(
                    $studentIds,
                    $academicYear,
                    $term
                );
                $studentsWithoutLiveResults = array_values(array_filter(
                    $studentIds,
                    static fn(int $id): bool => !array_key_exists($id, $subjectsByStudent)
                ));
                if ($studentsWithoutLiveResults) {
                    $storedSubjects = $this->transcriptRepo->getExistingReportCardSubjectsForStudents(
                        $studentsWithoutLiveResults,
                        $academicYear,
                        $term
                    );
                    $subjectsByStudent += $storedSubjects;
                }
            }
            $allSubjectsById = [];
            $overallScores = [];
            $overallGrades = [];
            $gradingScaleIds = [];
            foreach ($students as $student) {
                $studentId = (int)$student['id'];
                $studentSubjects = $subjectsByStudent[$studentId] ?? [];
                foreach ($studentSubjects as $subject) {
                    $subjectId = (int)($subject['subject_id'] ?? 0);
                    if ($subjectId > 0) {
                        $allSubjectsById[$subjectId] = [
                            'id' => $subjectId,
                            'name' => (string)($subject['subject_name'] ?? ''),
                            'code' => (string)($subject['subject_code'] ?? ''),
                        ];
                    }
                }

                $scoredSubjects = array_values(array_filter(
                    $studentSubjects,
                    static fn(array $subject): bool => ($subject['score'] ?? null) !== null
                ));
                if (!$scoredSubjects) {
                    continue;
                }

                $overallScore = array_sum(array_map(
                    static fn(array $subject): float => (float)$subject['score'],
                    $scoredSubjects
                )) / count($scoredSubjects);
                $overallScores[$studentId] = $overallScore;
                $scaleKey = (int)$student['grade_id'] . ':' . (int)$student['stream_id'];
                if (!array_key_exists($scaleKey, $gradingScaleIds)) {
                    $gradingScaleIds[$scaleKey] = $this->transcriptRepo->getAssessmentReportGradingScaleId(
                        (int)$student['grade_id'],
                        (int)$student['stream_id'],
                        $academicYear,
                        $term
                    );
                }
                if ($gradingScaleIds[$scaleKey] !== null) {
                    $gradeInfo = $this->gradingRepo->getGradeForScore($gradingScaleIds[$scaleKey], $overallScore);
                    if ($gradeInfo !== null) {
                        $overallGrades[$studentId] = (string)$gradeInfo['grade_code'];
                    }
                }
            }
            $allSubjects = array_values($allSubjectsById);
            usort($allSubjects, static fn(array $left, array $right): int => strnatcasecmp($left['name'], $right['name']));
            return $this->renderPage('transcripts/report-cards', [
                'grades' => $grades,
                'streams' => $streams,
                'students' => $students,
                'subjectsByStudent' => $subjectsByStudent,
                'allSubjects' => $allSubjects,
                'overallScores' => $overallScores,
                'overallGrades' => $overallGrades,
                'gradeId' => $gradeId,
                'streamId' => $streamId,
                'academicYear' => $academicYear,
                'term' => $term,
                'title' => 'Student Report Cards',
            ]);
        }
        
        $student = $this->studentRepo->findById($studentId);
        
        if (!$student) {
            return $this->renderPage('errors/404', ['title' => 'Student Not Found']);
        }

        // Get or create report card
        $reportCardId = $this->transcriptRepo->findOrCreateReportCard($studentId, $academicYear, $term);
        $reportCard = $this->transcriptRepo->getReportCard($reportCardId);
        $subjects = $this->transcriptRepo->getAssessmentReportCardSubjects($studentId, (string)$academicYear, $term)
            ?: $this->transcriptRepo->getReportCardSubjects($reportCardId);
        $scoredSubjects = array_values(array_filter($subjects, static fn(array $row): bool => $row['score'] !== null));
        if ($reportCard && $scoredSubjects) {
            $reportCard['overall_score'] = array_sum(array_map(static fn(array $row): float => (float)$row['score'], $scoredSubjects)) / count($scoredSubjects);
            $scaleId = $this->transcriptRepo->getAssessmentReportGradingScaleId(
                (int)$student['grade_id'],
                (int)$student['stream_id'],
                $academicYear,
                $term
            );
            $this->applyOverallGrade($reportCard, $scaleId);
        }
        if ($reportCard) {
            $reportCard['form_teacher_comment'] = $this->generateFormTeacherRemark(
                $scoredSubjects ? (float)$reportCard['overall_score'] : null
            );
        }

        $cohortStudents = $this->transcriptRepo->getAssessmentReportStudents(
            (int)$student['grade_id'],
            (int)$student['stream_id']
        );
        $cohortCards = [];
        foreach ($cohortStudents as $cohortStudent) {
            $cohortStudentId = (int)$cohortStudent['id'];
            $cohortSubjects = $cohortStudentId === $studentId
                ? $subjects
                : ($this->transcriptRepo->getAssessmentReportCardSubjects($cohortStudentId, $academicYear, $term)
                    ?: $this->transcriptRepo->getExistingReportCardSubjects($cohortStudentId, $academicYear, $term));
            $cohortCards[] = [
                'card' => [],
                'student' => $cohortStudent,
                'subjects' => $cohortSubjects,
            ];
        }
        $this->assignReportCardPositions($cohortCards);
        foreach ($cohortCards as $cohortCard) {
            if ((int)$cohortCard['student']['id'] === $studentId) {
                $reportCard['position'] = $cohortCard['card']['position'] ?? null;
                $subjects = $cohortCard['subjects'];
                break;
            }
        }

        $feePayments = $canViewFeePayments
            ? $this->transcriptRepo->getAssessmentReportCardPayments($studentId, $academicYear, $term)
            : [];
        $feeBalance = $canViewFeePayments
            ? $this->transcriptRepo->getAssessmentReportCardFeeBalance($studentId, $academicYear, $term)
            : 0.0;
        $performanceTrend = $this->transcriptRepo->getAssessmentReportCardPerformanceTrend($studentId);
        $reportCardData = [
            'report_card' => $reportCard,
            'subjects' => $subjects,
            'performanceTrend' => $performanceTrend,
            'feePayments' => $feePayments,
            'feeBalance' => $feeBalance,
            'feePaymentTotal' => array_sum(array_map(
                static fn(array $payment): float => (float)$payment['amount'],
                $feePayments
            )),
            'canViewFeePayments' => $canViewFeePayments,
            'academic_year' => $academicYear,
            'term' => $term,
            'school' => (new \E2060\Services\SchoolInformationService())->get(),
            'studentPortal' => $studentPortal,
            'title' => 'Report Card',
        ];
        if ((string)$this->input('download', '') === 'pdf') {
            $pdf = $this->pdf->render(
                'Student Report Card',
                $this->reportCardPdfHtml($student, $reportCard, $subjects),
                'transcripts'
            );
            $admissionNumber = preg_replace('/[^A-Za-z0-9_-]/', '-', (string)$student['admission_number']);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="report-card-' . $admissionNumber . '-' . $academicYear . '-term-' . $term . '.pdf"');
            header('Content-Length: ' . strlen($pdf));
            header('Cache-Control: private, no-store, max-age=0');
            echo $pdf;
            exit;
        }

        return $this->renderPage('transcripts/report-card-detail', $reportCardData);
    }

    private function renderPage(string $view, array $data = []): string
    {
        $data['user'] = $this->authService->getCurrentUser();
        return $this->view($view, $data);
    }

    private function reportCardPdfHtml(array $student, ?array $reportCard, array $subjects): string
    {
        $escape = static fn(mixed $value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
        $studentName = trim(implode(' ', array_filter([
            $student['first_name'] ?? '',
            $student['middle_name'] ?? '',
            $student['last_name'] ?? '',
        ])));
        $academicYear = (string)($reportCard['academic_year'] ?? date('Y'));
        $term = (int)($reportCard['term'] ?? 1);
        $rows = '';
        foreach ($subjects as $subject) {
            $score = $subject['score'] ?? null;
            $scoreText = $score === null ? '—' : number_format((float)$score, 2) . '%';
            $rows .= '<tr><td>' . $escape($subject['subject_code'] ?? '—') . '</td>'
                . '<td>' . $scoreText . '</td>'
                . '<td>' . $escape($subject['grade'] ?? '') . '</td>'
                . '<td>' . $escape($subject['remarks'] ?? $subject['teacher_remarks'] ?? '') . '</td></tr>';
        }
        if ($rows === '') {
            $rows = '<tr><td colspan="4" style="text-align:center;color:#68766d;">No assessment marks have been recorded for this student and term yet.</td></tr>';
        }
        $overallScore = is_numeric($reportCard['overall_score'] ?? null)
            ? number_format((float)$reportCard['overall_score'], 2) . '%'
            : '—';

        return '<h1 style="text-align:center">Student Assessment Report</h1>'
            . '<h3 style="text-align:center">' . $escape($academicYear) . ' | Term ' . $term . '</h3>'
            . '<table class="report" cellpadding="7" style="margin:12px 0">'
            . '<tr><td><strong>Student</strong><br>' . $escape($studentName) . '</td>'
            . '<td><strong>Admission No.</strong><br>' . $escape($student['admission_number'] ?? '') . '</td>'
            . '<td><strong>Grade / Stream</strong><br>' . $escape(trim(($student['grade_name'] ?? '') . ' / ' . ($student['stream_name'] ?? ''))) . '</td></tr></table>'
            . '<table class="report" cellpadding="7"><thead><tr><th>Subject code</th><th>Score</th><th>Grade</th><th>Remarks</th></tr></thead>'
            . '<tbody>' . $rows . '</tbody></table>'
            . '<p style="text-align:right"><strong>Overall percentage: ' . $overallScore . '</strong></p>';
    }

    private function applyOverallGrade(array &$card, ?int $gradingScaleId): void
    {
        if (!empty($card['overall_grade'])
            || $gradingScaleId === null
            || !isset($card['overall_score'])
            || !is_numeric($card['overall_score'])) {
            return;
        }

        $gradeInfo = $this->gradingRepo->getGradeForScore($gradingScaleId, (float)$card['overall_score']);
        if ($gradeInfo !== null) {
            $card['overall_grade'] = $gradeInfo['grade_code'];
        }
    }

    private function generateFormTeacherRemark(?float $score): string
    {
        if ($score === null) {
            return 'No assessment results are available for this term.';
        }

        if ($score >= 80) {
            return 'Excellent performance. Keep up the great work and continue challenging yourself.';
        }
        if ($score >= 70) {
            return 'Very good performance. Keep working consistently to reach even higher goals.';
        }
        if ($score >= 60) {
            return 'Good progress. Stay focused and keep strengthening your understanding.';
        }
        if ($score >= 50) {
            return 'Satisfactory progress. More regular practice will help improve your results.';
        }
        if ($score >= 40) {
            return 'Keep working steadily. Ask for help when needed and practise regularly.';
        }

        return 'Please put in more consistent effort, attend lessons regularly, and seek support where needed.';
    }

    private function assignReportCardPositions(array &$cards): void
    {
        $cohorts = [];
        foreach ($cards as $cardIndex => $item) {
            $studentId = (int)($item['student']['id'] ?? 0);
            $streamId = (int)($item['student']['stream_id'] ?? 0);
            if ($studentId < 1 || $streamId < 1) {
                continue;
            }

            $scores = [];
            foreach ($item['subjects'] as $subjectIndex => $subject) {
                $cards[$cardIndex]['subjects'][$subjectIndex]['position'] = null;
                if ($subject['score'] === null) {
                    continue;
                }

                $score = (float)$subject['score'];
                $scores[] = $score;
                $subjectId = (int)($subject['subject_id'] ?? 0);
                if ($subjectId > 0) {
                    $cohorts[$streamId]['subjects'][$subjectId][$studentId] = $score;
                }
            }

            $cards[$cardIndex]['card']['position'] = null;
            if ($scores !== []) {
                $cohorts[$streamId]['overall'][$studentId] = array_sum($scores) / count($scores);
                $cohorts[$streamId]['card_indexes'][$studentId] = $cardIndex;
            }
        }

        foreach ($cohorts as $cohort) {
            $overallPositions = self::rankReportScores($cohort['overall'] ?? []);
            $subjectPositionsById = [];
            foreach ($cohort['subjects'] ?? [] as $subjectId => $scores) {
                $subjectPositionsById[$subjectId] = self::rankReportScores($scores);
            }
            foreach ($cohort['card_indexes'] ?? [] as $studentId => $cardIndex) {
                $cards[$cardIndex]['card']['position'] = $overallPositions[$studentId] ?? null;

                foreach ($cards[$cardIndex]['subjects'] as $subjectIndex => $subject) {
                    $subjectId = (int)($subject['subject_id'] ?? 0);
                    if ($subjectId < 1) {
                        continue;
                    }
                    $cards[$cardIndex]['subjects'][$subjectIndex]['position'] = $subjectPositionsById[$subjectId][$studentId] ?? null;
                }
            }
        }
    }

    private static function rankReportScores(array $scores): array
    {
        arsort($scores, SORT_NUMERIC);
        $positions = [];
        $previousScore = null;
        $position = 0;
        $rank = 0;

        foreach ($scores as $studentId => $score) {
            $rank++;
            $score = (float)$score;
            if ($previousScore === null || $score !== $previousScore) {
                $position = $rank;
                $previousScore = $score;
            }
            $positions[(int)$studentId] = $position;
        }

        return $positions;
    }

    /**
     * Update report card
     */
    public function updateReportCard(): void
    {
        try {
            $reportCardId = (int)$this->input('report_card_id');
            
            $data = [
                'overall_grade' => $this->input('overall_grade'),
                'overall_score' => (float)($this->input('overall_score') ?? 0),
                'gpa' => (float)($this->input('gpa') ?? 0),
                'position' => (int)($this->input('position') ?? 0),
                'next_term_comment' => $this->input('next_term_comment'),
                'principal_comment' => $this->input('principal_comment'),
                'form_teacher_comment' => $this->input('form_teacher_comment'),
            ];

            $this->transcriptRepo->updateReportCard($reportCardId, $data);
            
            $this->json(['status' => 'success']);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Finalize report card
     */
    public function finalizeReportCard(): void
    {
        try {
            $reportCardId = (int)$this->input('report_card_id');
            $userId = 1; // Get from auth
            
            $this->transcriptRepo->finalizeReportCard($reportCardId, $userId);
            
            $this->json(['status' => 'success']);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get student activities
     */
    public function getActivities(): void
    {
        $studentId = (int)$this->input('student_id');
        $academicYear = $this->input('academic_year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);
        
        $activities = $this->transcriptRepo->getStudentActivities($studentId, $academicYear, $term);
        
        $this->json(['activities' => $activities]);
    }

    /**
     * Add activity
     */
    public function addActivity(): void
    {
        try {
            $data = [
                'student_id' => (int)$this->input('student_id'),
                'activity_name' => $this->input('activity_name'),
                'activity_type' => $this->input('activity_type'),
                'academic_year' => $this->input('academic_year') ?? date('Y'),
                'term' => (int)($this->input('term') ?? 1),
                'description' => $this->input('description'),
                'performance_rating' => $this->input('performance_rating'),
                'certificate_earned' => $this->input('certificate_earned') === 'true',
            ];

            $id = $this->transcriptRepo->addActivity($data);
            
            $this->json(['id' => $id, 'status' => 'success']);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Record behavioral data
     */
    public function recordBehavior(): void
    {
        try {
            $data = [
                'student_id' => (int)$this->input('student_id'),
                'academic_year' => $this->input('academic_year') ?? date('Y'),
                'term' => (int)($this->input('term') ?? 1),
                'conduct_grade' => $this->input('conduct_grade'),
                'punctuality' => $this->input('punctuality'),
                'cooperation' => $this->input('cooperation'),
                'neatness' => $this->input('neatness'),
                'honesty' => $this->input('honesty'),
                'general_comments' => $this->input('general_comments'),
            ];

            $id = $this->transcriptRepo->recordBehavior($data);
            
            $this->json(['id' => $id, 'status' => 'success']);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Add achievement
     */
    public function addAchievement(): void
    {
        try {
            $data = [
                'student_id' => (int)$this->input('student_id'),
                'achievement_type' => $this->input('achievement_type'),
                'achievement_title' => $this->input('achievement_title'),
                'description' => $this->input('description'),
                'academic_year' => $this->input('academic_year') ?? date('Y'),
                'term' => (int)($this->input('term') ?? 1),
                'award_date' => $this->input('award_date') ?? date('Y-m-d'),
            ];

            $id = $this->transcriptRepo->addAchievement($data);
            
            $this->json(['id' => $id, 'status' => 'success']);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }
}
