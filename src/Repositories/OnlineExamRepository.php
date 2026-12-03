<?php

declare(strict_types=1);

namespace E2060\Repositories;

use DateTimeImmutable;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use RuntimeException;
use Throwable;

final class OnlineExamRepository
{
    public function __construct(private Database $db, private TenantManager $tenantManager)
    {
    }

    public function create(int $courseId, int $userId, array $data): int
    {
        $title = trim((string)($data['title'] ?? ''));
        $instructions = trim((string)($data['instructions'] ?? ''));
        $term = filter_var($data['term'] ?? null, FILTER_VALIDATE_INT);
        $opensAt = $this->dateTime((string)($data['opens_at'] ?? ''));
        $closesAt = $this->dateTime((string)($data['closes_at'] ?? ''));
        $questions = $this->normalizeQuestions($data['questions'] ?? null);

        if ($title === '' || mb_strlen($title) > 180 || mb_strlen($instructions) > 4000
            || $term === false || !in_array($term, [1, 2, 3], true)) {
            throw new RuntimeException('Enter an exam title, instructions of up to 4,000 characters, and a valid term.');
        }
        if ($opensAt !== null && $closesAt !== null && $closesAt <= $opensAt) {
            throw new RuntimeException('The exam closing time must be after its opening time.');
        }
        $maxPoints = array_sum(array_column($questions, 'points'));
        if ($maxPoints > 999) {
            throw new RuntimeException('The exam total cannot exceed 999 points.');
        }

        $course = $this->db->queryOne(
            'SELECT ec.id, ec.teacher_id, c.id AS class_id, c.subject_id, c.academic_year
             FROM elearning_courses ec JOIN classes c ON c.id=ec.class_id
             JOIN teachers t ON t.id=ec.teacher_id AND t.tenant_id=c.tenant_id
             JOIN users u ON u.id=? AND u.tenant_id=c.tenant_id
             WHERE ec.id=? AND c.tenant_id=? LIMIT 1',
            [$userId, $courseId, $this->tenantManager->tenantId()]
        );
        if (!$course) {
            throw new RuntimeException('The selected course is no longer available.');
        }
        $this->db->beginTransaction();
        try {
            $this->db->execute(
                'INSERT INTO elearning_online_exams (course_id,term,max_points,title,instructions,opens_at,closes_at,status,created_by)
                 VALUES (?,?,?,?,?,?,?,\'Published\',?)',
                [$courseId, $term, $maxPoints, $title, $instructions === '' ? null : $instructions, $opensAt, $closesAt, $userId]
            );
            $examId = (int)$this->db->lastInsertId();
            foreach ($questions as $position => $question) {
                $this->db->execute(
                    'INSERT INTO elearning_online_questions (exam_id,question_type,prompt,points,position) VALUES (?,?,?,?,?)',
                    [$examId, $question['type'], $question['prompt'], $question['points'], $position + 1]
                );
                $questionId = (int)$this->db->lastInsertId();
                foreach ($question['options'] as $optionPosition => $option) {
                    $this->db->execute(
                        'INSERT INTO elearning_online_options (question_id,option_text,is_correct,position) VALUES (?,?,?,?)',
                        [$questionId, $option, $optionPosition === $question['correct_index'] ? 1 : 0, $optionPosition + 1]
                    );
                }
            }
            $this->db->commit();
            return $examId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $exception;
        }
    }

    public function listForCourse(int $courseId, ?int $studentId = null): array
    {
        $tenantId = $this->tenantManager->tenantId();
        if ($studentId !== null && !$this->db->queryOne(
            'SELECT id FROM students WHERE id=? AND tenant_id=?',
            [$studentId, $tenantId]
        )) {
            return [];
        }
        $statusFilter = $studentId === null ? '' : " AND e.status='Published'";
        $attemptJoin = $studentId === null ? '' : ' LEFT JOIN elearning_online_attempts a ON a.exam_id=e.id AND a.student_id=?';
        $attemptSelect = $studentId === null
            ? 'NULL AS attempt_status,NULL AS score_points,NULL AS max_points,NULL AS percentage'
            : 'MAX(a.status) AS attempt_status,MAX(a.score_points) AS score_points,MAX(a.max_points) AS max_points,MAX(a.percentage) AS percentage';
        $params = $studentId === null ? [$courseId, $tenantId] : [$studentId, $courseId, $tenantId];
        return $this->db->query(
            'SELECT e.id,e.title,e.instructions,e.opens_at,e.closes_at,e.status,e.created_at,
                    COUNT(q.id) AS question_count,' . $attemptSelect . '
             FROM elearning_online_exams e
             JOIN elearning_courses ec ON ec.id=e.course_id
             JOIN classes c ON c.id=ec.class_id
             LEFT JOIN elearning_online_questions q ON q.exam_id=e.id
             ' . $attemptJoin . '
             WHERE e.course_id=? AND c.tenant_id=?' . $statusFilter . '
             GROUP BY e.id ORDER BY e.created_at DESC,e.id DESC',
            $params
        );
    }

    public function find(int $examId): ?array
    {
        return $this->db->queryOne(
            'SELECT e.*,ec.class_id,ec.teacher_id,ec.is_published AS course_published,
                    c.academic_year,c.subject_id,g.name AS grade_name,st.name AS stream_name,
                    s.name AS subject_name,e.max_points AS exam_max_points
             FROM elearning_online_exams e
             JOIN elearning_courses ec ON ec.id=e.course_id
             JOIN classes c ON c.id=ec.class_id
             JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
             JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
             JOIN subjects s ON s.id=c.subject_id AND s.tenant_id=c.tenant_id
             WHERE e.id=? AND c.tenant_id=? LIMIT 1',
            [$examId, $this->tenantManager->tenantId()]
        );
    }

    public function isOpen(int $examId): bool
    {
        return (bool)($this->db->queryOne(
            "SELECT (e.status='Published' AND (e.opens_at IS NULL OR e.opens_at<=NOW())
                    AND (e.closes_at IS NULL OR e.closes_at>=NOW())) AS is_open
             FROM elearning_online_exams e JOIN elearning_courses ec ON ec.id=e.course_id
             JOIN classes c ON c.id=ec.class_id
             WHERE e.id=? AND c.tenant_id=?",
            [$examId, $this->tenantManager->tenantId()]
        )['is_open'] ?? false);
    }

    public function questions(int $examId, bool $includeCorrect): array
    {
        $correctColumn = $includeCorrect ? ',o.is_correct' : '';
        $rows = $this->db->query(
            'SELECT q.id AS question_id,q.question_type,q.prompt,q.points,q.position,
                    o.id AS option_id,o.option_text,o.position AS option_position' . $correctColumn . '
             FROM elearning_online_questions q
             JOIN elearning_online_options o ON o.question_id=q.id
             JOIN elearning_online_exams e ON e.id=q.exam_id
             JOIN elearning_courses ec ON ec.id=e.course_id JOIN classes c ON c.id=ec.class_id
             WHERE q.exam_id=? AND c.tenant_id=? ORDER BY q.position,o.position',
            [$examId, $this->tenantManager->tenantId()]
        );
        $questions = [];
        foreach ($rows as $row) {
            $questionId = (int)$row['question_id'];
            if (!isset($questions[$questionId])) {
                $questions[$questionId] = [
                    'id' => $questionId,
                    'type' => $row['question_type'],
                    'prompt' => $row['prompt'],
                    'points' => (int)$row['points'],
                    'options' => [],
                ];
            }
            $option = ['id' => (int)$row['option_id'], 'text' => $row['option_text']];
            if ($includeCorrect) {
                $option['is_correct'] = (bool)$row['is_correct'];
            }
            $questions[$questionId]['options'][] = $option;
        }
        return array_values($questions);
    }

    public function attemptForStudent(int $examId, int $studentId): ?array
    {
        return $this->db->queryOne(
            'SELECT a.id,a.exam_id,a.student_id,a.status,a.started_at,a.submitted_at,a.score_points,a.max_points,a.percentage
             FROM elearning_online_attempts a
             JOIN elearning_online_exams e ON e.id=a.exam_id
             JOIN elearning_courses ec ON ec.id=e.course_id
             JOIN classes c ON c.id=ec.class_id
             JOIN students s ON s.id=a.student_id AND s.tenant_id=c.tenant_id
             WHERE a.exam_id=? AND a.student_id=? AND c.tenant_id=? LIMIT 1',
            [$examId, $studentId, $this->tenantManager->tenantId()]
        );
    }

    public function startAttempt(int $examId, int $studentId, int $userId): array
    {
        $this->db->beginTransaction();
        try {
            $exam = $this->db->queryOne(
                "SELECT e.id,e.course_id,e.status,e.opens_at,e.closes_at
                 FROM elearning_online_exams e
                 JOIN elearning_courses ec ON ec.id=e.course_id AND ec.is_published=1
                 JOIN classes c ON c.id=ec.class_id AND c.tenant_id=?
                 JOIN class_enrollments ce ON ce.class_id=ec.class_id AND ce.student_id=? AND ce.status='Enrolled'
                 JOIN students s ON s.id=ce.student_id AND s.tenant_id=c.tenant_id
                   AND s.portal_user_id=? AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
                 JOIN users u ON u.id=s.portal_user_id AND u.tenant_id=c.tenant_id
                 WHERE e.id=? AND e.status='Published'
                   AND (e.opens_at IS NULL OR e.opens_at<=NOW())
                   AND (e.closes_at IS NULL OR e.closes_at>=NOW())
                 FOR UPDATE",
                [$this->tenantManager->tenantId(), $studentId, $userId, $examId]
            );
            if (!$exam) {
                throw new RuntimeException('This exam is not open for your account or class.');
            }
            $attempt = $this->db->queryOne(
                'SELECT a.id,a.status,a.started_at,a.submitted_at,a.score_points,a.max_points,a.percentage
                 FROM elearning_online_attempts a JOIN elearning_online_exams e ON e.id=a.exam_id
                 JOIN elearning_courses ec ON ec.id=e.course_id JOIN classes c ON c.id=ec.class_id
                 WHERE a.exam_id=? AND a.student_id=? AND c.tenant_id=? FOR UPDATE',
                [$examId, $studentId, $this->tenantManager->tenantId()]
            );
            if (!$attempt) {
                $this->db->execute(
                    "INSERT INTO elearning_online_attempts (exam_id,student_id,status) VALUES (?,?,'InProgress')",
                    [$examId, $studentId]
                );
                $attempt = $this->attemptForStudent($examId, $studentId);
            }
            $this->db->commit();
            return $attempt ?? throw new RuntimeException('Unable to start the exam attempt.');
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $exception;
        }
    }

    public function submit(int $examId, int $attemptId, int $studentId, int $userId, array $answers): array
    {
        $this->db->beginTransaction();
        try {
            $exam = $this->db->queryOne(
                "SELECT e.closes_at,ec.class_id
                 FROM elearning_online_exams e
                 JOIN elearning_courses ec ON ec.id=e.course_id AND ec.is_published=1
                 JOIN classes c ON c.id=ec.class_id AND c.tenant_id=?
                 JOIN class_enrollments ce ON ce.class_id=ec.class_id AND ce.student_id=? AND ce.status='Enrolled'
                 JOIN students s ON s.id=ce.student_id AND s.tenant_id=c.tenant_id
                   AND s.portal_user_id=? AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
                 JOIN users u ON u.id=s.portal_user_id AND u.tenant_id=c.tenant_id
                 WHERE e.id=? AND e.status='Published' LIMIT 1",
                [$this->tenantManager->tenantId(), $studentId, $userId, $examId]
            );
            $attempt = $this->db->queryOne(
                "SELECT a.id,a.status FROM elearning_online_attempts a
                 WHERE a.id=? AND a.exam_id=? AND a.student_id=? FOR UPDATE",
                [$attemptId, $examId, $studentId]
            );
            if (!$exam || !$attempt || $attempt['status'] !== 'InProgress') {
                throw new RuntimeException('This attempt is no longer available for submission.');
            }
            $questions = $this->db->query(
                'SELECT q.id,q.points,o.id AS option_id,o.is_correct
                 FROM elearning_online_questions q
                 JOIN elearning_online_options o ON o.question_id=q.id
                 JOIN elearning_online_exams e ON e.id=q.exam_id
                 JOIN elearning_courses ec ON ec.id=e.course_id JOIN classes c ON c.id=ec.class_id
                 WHERE q.exam_id=? AND c.tenant_id=? ORDER BY q.position,o.position',
                [$examId, $this->tenantManager->tenantId()]
            );
            if (!$questions) {
                throw new RuntimeException('The exam has no questions to mark.');
            }
            $byQuestion = [];
            foreach ($questions as $row) {
                $questionId = (int)$row['id'];
                $byQuestion[$questionId]['points'] = (int)$row['points'];
                $byQuestion[$questionId]['options'][(int)$row['option_id']] = (bool)$row['is_correct'];
            }
            $score = 0;
            $maximum = 0;
            foreach ($byQuestion as $questionId => $question) {
                $maximum += $question['points'];
                $rawOption = $answers[$questionId] ?? '';
                $optionId = $rawOption === '' ? null : filter_var($rawOption, FILTER_VALIDATE_INT);
                if ($rawOption !== '' && ($optionId === false || !array_key_exists((int)$optionId, $question['options']))) {
                    throw new RuntimeException('An answer did not match one of this exam’s questions.');
                }
                $correct = $optionId !== null && $question['options'][(int)$optionId];
                $awarded = $correct ? $question['points'] : 0;
                $score += $awarded;
                $this->db->execute(
                    'INSERT INTO elearning_online_answers (attempt_id,question_id,option_id,is_correct,points_awarded) VALUES (?,?,?,?,?)',
                    [$attemptId, $questionId, $optionId === null ? null : (int)$optionId, $correct ? 1 : 0, $awarded]
                );
            }
            $percentage = $maximum > 0 ? round(($score / $maximum) * 100, 2) : 0.0;
            $this->db->execute(
                "UPDATE elearning_online_attempts
                 SET status='Submitted',submitted_at=NOW(),score_points=?,max_points=?,percentage=?
                 WHERE id=? AND status='InProgress'",
                [$score, $maximum, $percentage, $attemptId]
            );
            $this->db->commit();
            return ['score' => $score, 'max_score' => $maximum, 'percentage' => $percentage];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $exception;
        }
    }

    public function results(int $examId): array
    {
        return $this->db->query(
            'SELECT a.id AS attempt_id,a.status,a.started_at,a.submitted_at,a.score_points,a.max_points,a.percentage,
                    s.first_name,s.last_name,s.admission_number
             FROM elearning_online_attempts a JOIN students s ON s.id=a.student_id
             JOIN elearning_online_exams e ON e.id=a.exam_id
             JOIN elearning_courses ec ON ec.id=e.course_id JOIN classes c ON c.id=ec.class_id
             WHERE a.exam_id=? AND c.tenant_id=? AND s.tenant_id=c.tenant_id
             ORDER BY s.last_name,s.first_name,s.id',
            [$examId, $this->tenantManager->tenantId()]
        );
    }

    private function normalizeQuestions(mixed $rawQuestions): array
    {
        if (!is_array($rawQuestions) || count($rawQuestions) < 1 || count($rawQuestions) > 50) {
            throw new RuntimeException('Add between 1 and 50 questions to the exam.');
        }
        $questions = [];
        foreach (array_values($rawQuestions) as $question) {
            if (!is_array($question)) {
                throw new RuntimeException('A question is invalid.');
            }
            $type = (string)($question['type'] ?? 'multiple_choice');
            $prompt = trim((string)($question['prompt'] ?? ''));
            $points = filter_var($question['points'] ?? null, FILTER_VALIDATE_INT);
            if (!in_array($type, ['multiple_choice', 'true_false'], true)
                || $prompt === '' || mb_strlen($prompt) > 2000
                || $points === false || $points < 1 || $points > 1000) {
                throw new RuntimeException('Each question needs valid text and a score from 1 to 1,000 points.');
            }
            if ($type === 'true_false') {
                $options = ['True', 'False'];
            } else {
                $options = array_values(array_filter(
                    array_map(static fn(mixed $option): string => trim((string)$option), (array)($question['options'] ?? [])),
                    static fn(string $option): bool => $option !== ''
                ));
                if (count($options) < 2 || count($options) > 6 || count(array_unique(array_map('mb_strtolower', $options))) !== count($options)
                    || array_filter($options, static fn(string $option): bool => mb_strlen($option) > 500)) {
                    throw new RuntimeException('Multiple-choice questions need 2–6 unique options of up to 500 characters.');
                }
            }
            $correctIndex = filter_var($question['correct_index'] ?? null, FILTER_VALIDATE_INT);
            if ($correctIndex === false || $correctIndex < 0 || !isset($options[$correctIndex])) {
                throw new RuntimeException('Choose the correct answer for every question.');
            }
            $questions[] = [
                'type' => $type,
                'prompt' => $prompt,
                'points' => $points,
                'options' => $options,
                'correct_index' => $correctIndex,
            ];
        }
        return $questions;
    }

    private function dateTime(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d\TH:i') !== $value) {
            throw new RuntimeException('Enter a valid exam opening or closing date and time.');
        }
        return $date->format('Y-m-d H:i:s');
    }
}
