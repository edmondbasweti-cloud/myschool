<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Repositories\GradingRepository;
use E2060\Repositories\ClassRepository;
use E2060\Repositories\StudentRepository;
use E2060\Services\AuthService;
use E2060\Services\PermissionService;

class GradingController extends Controller
{
    public function __construct(
        private GradingRepository $gradingRepo,
        private ClassRepository $classRepo,
        private StudentRepository $studentRepo,
        private AuthService $auth,
        private PermissionService $permissions
    ) {
    }

    public function index(): string
    {
        $user   = $this->auth->getCurrentUser();
        $academicYear = $this->input('year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);
        $scales = $this->gradingRepo->allScales();
        
        return $this->view('grading/index', [
            'user'   => $user,
            'scales' => $scales,
            'academic_year' => $academicYear,
            'term' => $term,
            'canManageScales' => $this->permissions->can('grading.manage'),
            'title'  => 'Grading & Marks',
        ]);
    }

    /**
     * Main grading interface
     */
    public function gradeClass(): string
    {
        $academicYear = $this->input('academic_year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);
        $gradeLevel = (int)($this->input('grade') ?? 0);
        $stream = (int)($this->input('stream') ?? 0);
        $learningArea = (int)($this->input('learning_area') ?? 0);
        $assessmentId = (int)($this->input('assessment_id') ?? 0);

        // Get available filters
        $classes = $this->classRepo->all($academicYear);
        $assessmentTypes = $this->gradingRepo->allScales();

        $enrollments = [];
        $assessment = null;
        $marksData = [];
        $submission = null;

        if ($assessmentId) {
            $assessment = $this->classRepo->find($assessmentId);
            if ($assessment) {
                $enrollments = $this->classRepo->getEnrollments($assessment['class_id']);
                $marksAnalysis = $this->gradingRepo->getAssessmentMarksWithAnalysis($assessmentId);
                $marksData = $marksAnalysis['marks'];
                $submission = $this->gradingRepo->getSubmissionStatus($assessmentId, $assessment['class_id']);
            }
        }

        return $this->view('grading/grade-class', [
            'academic_year' => $academicYear,
            'term' => $term,
            'grade' => $gradeLevel,
            'stream' => $stream,
            'learning_area' => $learningArea,
            'assessment_id' => $assessmentId,
            'classes' => $classes,
            'assessment' => $assessment,
            'enrollments' => $enrollments,
            'marks' => $marksData,
            'submission' => $submission,
            'title' => 'Grade Students',
        ]);
    }

    /**
     * Save marks with draft support
     */
    public function saveDraft(): void
    {
        try {
            $assessmentId = (int)$this->input('assessment_id');
            $classId = (int)$this->input('class_id');
            $marks = $this->input('marks') ?? [];
            $teacherId = $this->auth->getCurrentUser()['id'] ?? 1;

            $results = [];
            $stats = ['marked' => 0, 'total' => count($marks)];

            foreach ($marks as $studentId => $score) {
                if ($score !== '' && $score !== null) {
                    try {
                        $this->gradingRepo->recordMarkWithAudit(
                            $assessmentId,
                            (int)$studentId,
                            (float)$score,
                            $teacherId
                        );
                        $stats['marked']++;
                        $results[] = ['student_id' => $studentId, 'status' => 'saved'];
                    } catch (\Exception $e) {
                        $results[] = ['student_id' => $studentId, 'status' => 'failed', 'error' => $e->getMessage()];
                    }
                }
            }

            // Save as draft submission
            $this->gradingRepo->saveSubmission($assessmentId, $classId, $teacherId, 'Draft', $stats);

            $this->json(['status' => 'success', 'message' => 'Marks saved as draft', 'results' => $results, 'stats' => $stats]);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Submit marks for approval
     */
    public function submitMarks(): void
    {
        try {
            $assessmentId = (int)$this->input('assessment_id');
            $classId = (int)$this->input('class_id');
            $teacherId = $this->auth->getCurrentUser()['id'] ?? 1;

            $marksAnalysis = $this->gradingRepo->getAssessmentMarksWithAnalysis($assessmentId);
            $stats = $marksAnalysis['stats'];

            $this->gradingRepo->saveSubmission($assessmentId, $classId, $teacherId, 'Submitted', $stats);

            $this->json(['status' => 'success', 'message' => 'Marks submitted successfully']);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Lock assessment results
     */
    public function lockResults(): void
    {
        try {
            $assessmentId = (int)$this->input('id');
            $teacherId = $this->auth->getCurrentUser()['id'] ?? 1;

            $this->gradingRepo->lockAssessment($assessmentId, $teacherId);

            $this->json(['status' => 'success', 'message' => 'Assessment locked']);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get bulk import form
     */
    public function bulkImportForm(): string
    {
        $assessmentId = (int)$this->input('assessment_id', 0);
        $assessment = $assessmentId ? $this->classRepo->find($assessmentId) : null;

        return $this->view('grading/bulk-import', [
            'assessment_id' => $assessmentId,
            'assessment' => $assessment,
            'title' => 'Bulk Import Marks',
        ]);
    }

    /**
     * Process bulk import
     */
    public function processBulkImport(): void
    {
        try {
            $assessmentId = (int)$this->input('assessment_id');
            $teacherId = $this->auth->getCurrentUser()['id'] ?? 1;

            if (!isset($_FILES['marks_file'])) {
                $this->json(['error' => 'No file uploaded'], 400);
                return;
            }

            $file = $_FILES['marks_file'];
            $marksData = $this->parseExcelFile($file['tmp_name']);

            if (empty($marksData)) {
                $this->json(['error' => 'File is empty or invalid'], 400);
                return;
            }

            $results = $this->gradingRepo->bulkImportMarks($assessmentId, $marksData, $teacherId);

            $this->json([
                'status' => 'success',
                'message' => 'Bulk import completed',
                'results' => $results
            ]);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Export marks as Excel
     */
    public function exportMarks(): void
    {
        try {
            $assessmentId = (int)$this->input('id');
            $marksData = $this->gradingRepo->exportMarksForExcel($assessmentId);

            // Generate Excel file (simplified - use PhpSpreadsheet in production)
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename="marks-' . $assessmentId . '.csv"');

            $output = fopen('php://output', 'w');
            fputcsv($output, array_keys($marksData[0] ?? []));
            foreach ($marksData as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get class performance analysis
     */
    public function classPerformance(): string
    {
        $classId = (int)$this->input('class_id', 0);
        $academicYear = $this->input('academic_year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);

        $classes = $this->classRepo->all($academicYear);
        $performance = [];

        if ($classId) {
            $performance = $this->gradingRepo->getClassPerformanceSummary($classId, $academicYear, $term);
        }

        return $this->view('grading/class-performance', [
            'class_id' => $classId,
            'classes' => $classes,
            'academic_year' => $academicYear,
            'term' => $term,
            'performance' => $performance,
            'title' => 'Class Performance Analysis',
        ]);
    }

    /**
     * View audit logs
     */
    public function auditLogs(): string
    {
        $assessmentId = (int)$this->input('assessment_id', 0);
        $logs = [];

        if ($assessmentId) {
            $logs = $this->gradingRepo->getAuditLogs($assessmentId);
        }

        return $this->view('grading/audit-logs', [
            'assessment_id' => $assessmentId,
            'logs' => $logs,
            'title' => 'Grading Audit Logs',
        ]);
    }

    /**
     * Show grading scale details
     */
    public function showScale(): string
    {
        $id = (int)$this->input('id');
        $scale = $this->gradingRepo->findScale($id);
        
        if (!$scale) {
            return $this->view('errors/404', ['title' => 'Grading Scale Not Found']);
        }

        $ranges = $this->gradingRepo->getScaleRanges($id);

        return $this->view('grading/scale', [
            'scale' => $scale,
            'ranges' => $ranges,
            'title' => $scale['name'],
        ]);
    }

    public function editScale(): string
    {
        if (!$this->permissions->can('grading.manage')) {
            http_response_code(403);
            return 'You are not authorized to edit grading scales.';
        }
        $id = max(0, (int)$this->input('id', 0));
        $scale = $this->gradingRepo->findScale($id);
        if (!$scale) return $this->view('errors/404', ['title' => 'Grading Scale Not Found']);
        return $this->view('grading/edit-scale', ['scale' => $scale, 'title' => 'Edit Grading Scale']);
    }

    public function updateScale(): void
    {
        if (!$this->permissions->can('grading.manage')) {
            http_response_code(403);
            exit('You are not authorized to edit grading scales.');
        }
        $id = max(0, (int)$this->input('id', 0));
        $scale = $this->gradingRepo->findScale($id);
        $name = trim((string)$this->input('name', ''));
        $type = trim((string)$this->input('scale_type', ''));
        $description = trim((string)$this->input('description', ''));
        $gradeLevelInput = trim((string)$this->input('grade_level', ''));
        $gradeLevel = $gradeLevelInput === '' ? null : filter_var($gradeLevelInput, FILTER_VALIDATE_INT);
        $assessmentType = trim((string)$this->input('assessment_type', ''));
        $academicYear = trim((string)$this->input('academic_year', ''));
        if (!$scale) {
            $_SESSION['error'] = 'The grading scale was not found.';
        } elseif ($name === '' || mb_strlen($name) > 100 || mb_strlen($type) > 50 || mb_strlen($description) > 5000
            || ($gradeLevelInput !== '' && ($gradeLevel === false || $gradeLevel < 1 || $gradeLevel > 100))
            || mb_strlen($assessmentType) > 100 || mb_strlen($academicYear) > 10) {
            $_SESSION['error'] = 'Check the scale name, type, description, grade level, assessment type, and academic year.';
        } else {
            try {
                $this->gradingRepo->updateScale($id, [
                    'name' => $name,
                    'description' => $description !== '' ? $description : null,
                    'scale_type' => $type !== '' ? $type : null,
                    'grade_level' => $gradeLevel,
                    'assessment_type' => $assessmentType !== '' ? $assessmentType : null,
                    'academic_year' => $academicYear !== '' ? $academicYear : null,
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                ]);
                $_SESSION['flash'] = 'Grading scale updated.';
            } catch (\PDOException $error) {
                $_SESSION['error'] = (string)$error->getCode() === '23000'
                    ? 'Another grading scale already uses that name and configuration.'
                    : 'The grading scale could not be updated.';
            }
        }
        $this->redirect('/grading');
    }

    public function deleteScale(): void
    {
        if (!$this->permissions->can('grading.manage')) {
            http_response_code(403);
            exit('You are not authorized to delete grading scales.');
        }
        $id = max(0, (int)$this->input('id', 0));
        if ($id < 1 || !$this->gradingRepo->deactivateScale($id)) {
            $_SESSION['error'] = 'The grading scale was not found or has already been deleted.';
        } else {
            $_SESSION['flash'] = 'Grading scale deleted from the active list. Historical grade records were preserved.';
        }
        $this->redirect('/grading');
    }

    /**
     * Show term grades for a class
     */
    public function classTermGrades(): string
    {
        $classId = (int)$this->input('class_id');
        $academicYear = $this->input('academic_year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);

        $classes = $this->classRepo->all($academicYear);
        $class = $classId > 0 ? $this->classRepo->find($classId) : null;

        if ($classId > 0 && !$class) {
            return $this->view('errors/404', ['title' => 'Class Not Found']);
        }

        $enrollments = $class ? $this->classRepo->getEnrollments($classId) : [];
        $grades = $class
            ? $this->gradingRepo->getClassTermGrades($classId, $academicYear, $term)
            : [];
        $gradesByStudent = [];
        foreach ($grades as $grade) {
            $gradesByStudent[(int)$grade['student_id']] = $grade;
        }

        return $this->view('grading/term-grades', [
            'class' => $class,
            'classes' => $classes,
            'class_id' => $classId,
            'academic_year' => $academicYear,
            'term' => $term,
            'enrollments' => $enrollments,
            'grades_by_student' => $gradesByStudent,
            'title' => 'Term Grades',
        ]);
    }

    /**
     * Show student performance
     */
    public function studentPerformance(): string
    {
        $studentId = (int)$this->input('student_id');
        $academicYear = $this->input('academic_year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);
        
        return $this->view('grading/performance', [
            'user'         => $this->auth->getCurrentUser(),
            'student_id'   => $studentId,
            'academic_year'=> $academicYear,
            'term'         => $term,
            'title'        => 'Student Performance',
        ]);
    }

    /**
     * Get student performance data API
     */
    public function getPerformance(): void
    {
        $studentId = (int)$this->input('student_id');
        $academicYear = $this->input('academic_year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);
        
        $performance = $this->gradingRepo->getStudentPerformance($studentId, 0, $academicYear, $term);
        
        $this->json(['performance' => $performance]);
    }

    /**
     * Get grade statistics for a class
     */
    public function getClassStatistics(): void
    {
        $classId = (int)$this->input('class_id');
        $academicYear = $this->input('academic_year') ?? date('Y');
        $term = (int)($this->input('term') ?? 1);
        
        $performance = $this->gradingRepo->getClassPerformanceSummary($classId, $academicYear, $term);
        
        $this->json(['statistics' => ['total_students' => count($performance), 'performance' => $performance]]);
    }

    /**
     * Helper: Parse Excel file
     */
    private function parseExcelFile(string $filePath): array
    {
        // Simplified: expects CSV for now
        $data = [];
        if (($file = fopen($filePath, 'r')) !== false) {
            $headers = fgetcsv($file);
            while (($row = fgetcsv($file)) !== false) {
                if (count($row) === count($headers)) {
                    $data[] = array_combine($headers, $row);
                }
            }
            fclose($file);
        }
        return $data;
    }
}
