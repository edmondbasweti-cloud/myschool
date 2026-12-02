<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Repositories\{SubjectRepository, TeacherRepository, ClassRepository, AssessmentRepository, GradingRepository, TranscriptRepository};

class AcademicService
{
    public function __construct(
        private SubjectRepository $subjectRepo,
        private TeacherRepository $teacherRepo,
        private ClassRepository $classRepo,
        private AssessmentRepository $assessmentRepo,
        private GradingRepository $gradingRepo,
        private TranscriptRepository $transcriptRepo,
    ) {
    }

    /**
     * Create a new subject
     */
    public function createSubject(array $data): int
    {
        if (empty($data['code']) || empty($data['name'])) {
            throw new \InvalidArgumentException('Subject code and name are required');
        }

        // Check for duplicate code
        if ($this->subjectRepo->findByCode($data['code'])) {
            throw new \InvalidArgumentException('Subject code already exists');
        }

        return $this->subjectRepo->create($data);
    }

    /**
     * Assign teacher to subject for a grade/stream
     */
    public function assignTeacherToSubject(int $teacherId, int $subjectId, int $gradeId, ?int $streamId, string $academicYear): array
    {
        $teacher = $this->teacherRepo->find($teacherId);
        if (!$teacher) {
            throw new \InvalidArgumentException('Teacher not found');
        }

        $subject = $this->subjectRepo->find($subjectId);
        if (!$subject) {
            throw new \InvalidArgumentException('Subject not found');
        }

        // Create the assignment
        $classId = $this->classRepo->create([
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
            'grade_id' => $gradeId,
            'stream_id' => $streamId,
            'academic_year' => $academicYear,
            'class_code' => "{$subject['code']}-{$gradeId}-{$streamId}",
        ]);

        return [
            'class_id' => $classId,
            'teacher' => $teacher,
            'subject' => $subject,
            'academic_year' => $academicYear,
        ];
    }

    /**
     * Enroll students in a class
     */
    public function enrollStudentsInClass(int $classId, array $studentIds): array
    {
        $results = [];
        
        foreach ($studentIds as $studentId) {
            try {
                $this->classRepo->enrollStudent($classId, $studentId);
                $results[$studentId] = ['status' => 'enrolled'];
            } catch (\Exception $e) {
                $results[$studentId] = ['status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    /**
     * Create an assessment
     */
    public function createAssessment(array $data): int
    {
        if (empty($data['class_id']) || empty($data['title']) || empty($data['assessment_type_id'])) {
            throw new \InvalidArgumentException('Class, title, and assessment type are required');
        }

        return $this->assessmentRepo->create($data);
    }

    /**
     * Record student marks
     */
    public function recordMarks(int $assessmentId, array $marks, int $markedByTeacherId): array
    {
        $results = [];
        
        foreach ($marks as $studentId => $score) {
            try {
                $this->gradingRepo->recordMark($assessmentId, $studentId, $score, $markedByTeacherId);
                $results[$studentId] = ['status' => 'recorded', 'score' => $score];
            } catch (\Exception $e) {
                $results[$studentId] = ['status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    /**
     * Calculate and save term grades for a class
     */
    public function calculateTermGrades(int $classId, string $academicYear, int $term): array
    {
        $class = $this->classRepo->find($classId);
        if (!$class) {
            throw new \InvalidArgumentException('Class not found');
        }

        $enrollments = $this->classRepo->getEnrollments($classId);
        $results = [];

        foreach ($enrollments as $enrollment) {
            $studentId = $enrollment['student_id'];
            $gradeData = $this->gradingRepo->calculateTermGrade(
                $studentId,
                $class['subject_id'],
                $classId,
                $academicYear,
                $term
            );

            // Get grade info
            $gradeInfo = $this->gradingRepo->getGradeForScore($class['grading_scale_id'] ?? 1, $gradeData['total_score']);

            $saveData = [
                'student_id' => $studentId,
                'subject_id' => $class['subject_id'],
                'class_id' => $classId,
                'academic_year' => $academicYear,
                'term' => $term,
                'total_score' => $gradeData['total_score'],
                'weighted_score' => $gradeData['weighted_score'],
                'grade_code' => $gradeInfo['grade_code'] ?? null,
                'grade_name' => $gradeInfo['grade_name'] ?? null,
                'grading_scale_id' => $class['grading_scale_id'] ?? null,
            ];

            $this->gradingRepo->saveTermGrade($saveData);
            $results[$studentId] = $saveData;
        }

        return $results;
    }

    /**
     * Generate student transcript
     */
    public function generateTranscript(int $studentId, string $academicYear, int $term): int
    {
        // Get all term grades for student in this term
        $termGrades = $this->getStudentTermGrades($studentId, $academicYear, $term);

        if (empty($termGrades)) {
            throw new \InvalidArgumentException('No grades found for student in this term');
        }

        $totalScore = 0;
        $totalSubjects = count($termGrades);
        $passedSubjects = 0;
        $failedSubjects = 0;

        foreach ($termGrades as $grade) {
            $totalScore += $grade['total_score'];
            if ($grade['total_score'] >= 50) {
                $passedSubjects++;
            } else {
                $failedSubjects++;
            }
        }

        $avgScore = $totalScore / $totalSubjects;
        $gpa = $this->calculateGPA($avgScore);

        $transcriptId = $this->transcriptRepo->create([
            'student_id' => $studentId,
            'academic_year' => $academicYear,
            'term' => $term,
            'overall_score' => $avgScore,
            'gpa' => $gpa,
            'total_subjects' => $totalSubjects,
            'passed_subjects' => $passedSubjects,
            'failed_subjects' => $failedSubjects,
            'status' => 'DRAFT',
        ]);

        // Add details
        foreach ($termGrades as $grade) {
            $this->transcriptRepo->addDetail([
                'transcript_id' => $transcriptId,
                'subject_id' => $grade['subject_id'],
                'subject_name' => $grade['subject_name'] ?? null,
                'total_score' => $grade['total_score'],
                'grade_code' => $grade['grade_code'],
                'grade_name' => $grade['grade_name'],
            ]);
        }

        return $transcriptId;
    }

    /**
     * Get student term grades
     */
    public function getStudentTermGrades(int $studentId, string $academicYear, int $term): array
    {
        return [];
    }

    /**
     * Calculate GPA from average score
     */
    private function calculateGPA(float $averageScore): float
    {
        // Simple 4-point GPA scale
        if ($averageScore >= 80) return 4.0;
        if ($averageScore >= 70) return 3.5;
        if ($averageScore >= 60) return 3.0;
        if ($averageScore >= 50) return 2.0;
        return 1.0;
    }
}
