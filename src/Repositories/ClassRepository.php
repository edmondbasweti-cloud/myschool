<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Support\SubjectCurriculum;
use PDO;

class ClassRepository
{
    public function __construct(private Database $db)
    {
    }

    /**
     * Get all classes for an academic year
     */
    public function all(string $academicYear = ''): array
    {
        $query = 'SELECT c.*, s.name as subject_name, s.code as subject_code, 
                  t.user_id as teacher_user_id, u.first_name, u.last_name,
                  g.name as grade_name, st.name as stream_name
                  FROM classes c
                  INNER JOIN subjects s ON c.subject_id = s.id
                  INNER JOIN teachers t ON c.teacher_id = t.id
                  INNER JOIN users u ON t.user_id = u.id
                  INNER JOIN grades g ON c.grade_id = g.id
                  INNER JOIN streams st ON c.stream_id = st.id';

        $params = [];
        
        if (!empty($academicYear)) {
            $query .= ' WHERE c.academic_year = ?';
            $params[] = $academicYear;
        }
        
        $query .= ' ORDER BY g.level, st.name, s.name';
        
        return $this->db->query($query, $params);
    }

    /** Subject-class allocations grouped by teacher for a school year. */
    public function teacherClassAssignments(string $academicYear): array
    {
        return $this->db->query(
            'SELECT t.id AS teacher_id, u.first_name, u.last_name, u.email,
                    c.id AS class_id, c.academic_year, g.name AS grade_name, st.name AS stream_name,
                    s.name AS subject_name, s.code AS subject_code
             FROM classes c
             JOIN teachers t ON t.id=c.teacher_id
             JOIN users u ON u.id=t.user_id
             JOIN grades g ON g.id=c.grade_id
             JOIN streams st ON st.id=c.stream_id
             JOIN subjects s ON s.id=c.subject_id
             WHERE c.academic_year=? AND t.deleted_at IS NULL AND u.deleted_at IS NULL
             ORDER BY u.first_name,u.last_name,g.level,st.name,s.name',
            [$academicYear]
        );
    }

    /**
     * Get class by ID
     */
    public function find(int $id): ?array
    {
        $result = $this->db->queryOne(
            'SELECT c.*, s.name as subject_name, s.code as subject_code,
             t.user_id as teacher_user_id, u.first_name, u.last_name,
             g.name as grade_name, st.name as stream_name
             FROM classes c
             INNER JOIN subjects s ON c.subject_id = s.id
             INNER JOIN teachers t ON c.teacher_id = t.id
             INNER JOIN users u ON t.user_id = u.id
             INNER JOIN grades g ON c.grade_id = g.id
             INNER JOIN streams st ON c.stream_id = st.id
             WHERE c.id = ?',
            [$id]
        );
        
        return $result ?: null;
    }

    /**
     * Create new class
     */
    public function create(array $data): int
    {
        $this->db->query(
            'INSERT INTO classes (subject_id, teacher_id, grade_id, stream_id, 
             academic_year, class_code, description, room_number, capacity)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['subject_id'],
                $data['teacher_id'],
                $data['grade_id'],
                $data['stream_id'],
                $data['academic_year'] ?? date('Y'),
                $data['class_code']   ?? null,
                $data['description']  ?? null,
                $data['room_number']  ?? null,
                $data['capacity']     ?? 50,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Update class
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];

        foreach ($data as $key => $value) {
            if (in_array($key, ['subject_id', 'teacher_id', 'grade_id', 'stream_id', 
                               'class_code', 'description', 'room_number', 'capacity', 'enrollment_count'])) {
                $fields[] = "{$key} = ?";
                $params[] = $value;
            }
        }

        $params[] = $id;

        if (empty($fields)) {
            return false;
        }

        return $this->db->query(
            'UPDATE classes SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE id = ?',
            $params
        ) !== false;
    }

    /**
     * Get classes for a specific grade/stream
     */
    public function getByGradeStream(int $gradeId, int $streamId, string $academicYear): array
    {
        return $this->db->query(
            'SELECT c.*, s.name as subject_name, s.code as subject_code,
             u.first_name, u.last_name
             FROM classes c
             INNER JOIN subjects s ON c.subject_id = s.id
             INNER JOIN teachers t ON c.teacher_id = t.id
             INNER JOIN users u ON t.user_id = u.id
             WHERE c.grade_id = ? AND c.stream_id = ? AND c.academic_year = ?
             ORDER BY s.name',
            [$gradeId, $streamId, $academicYear]
        );
    }

    /**
     * Get classes for a specific teacher
     */
    public function getByTeacher(int $teacherId, string $academicYear = ''): array
    {
        $query = 'SELECT c.*, s.name as subject_name, s.code as subject_code,
                  g.name as grade_name, st.name as stream_name
                  FROM classes c
                  INNER JOIN subjects s ON c.subject_id = s.id
                  INNER JOIN grades g ON c.grade_id = g.id
                  INNER JOIN streams st ON c.stream_id = st.id
                  WHERE c.teacher_id = ?';
        
        $params = [$teacherId];
        
        if (!empty($academicYear)) {
            $query .= ' AND c.academic_year = ?';
            $params[] = $academicYear;
        }
        
        $query .= ' ORDER BY g.level, st.name, s.name';
        
        return $this->db->query($query, $params);
    }

    /**
     * Get enrollments for a class
     */
    public function getEnrollments(int $classId): array
    {
        return $this->db->query(
            'SELECT ce.*, s.admission_number, s.first_name, s.middle_name, s.last_name, s.status
             FROM class_enrollments ce
             INNER JOIN students s ON ce.student_id = s.id
             WHERE ce.class_id = ? AND ce.status = "Enrolled"
             ORDER BY s.first_name, s.last_name',
            [$classId]
        );
    }

    /** Active students belonging to the grade and stream of a subject class. */
    public function getActiveStudentsForClass(int $classId): array
    {
        return $this->db->query(
            'SELECT s.id AS student_id, s.admission_number, s.first_name, s.middle_name, s.last_name, s.status
             FROM classes c
             JOIN students s ON s.grade_id=c.grade_id AND s.stream_id=c.stream_id
             WHERE c.id=? AND s.status=\'Active\' AND s.is_active=1 AND s.deleted_at IS NULL
             ORDER BY s.first_name, s.last_name',
            [$classId]
        );
    }

    /**
     * Get enrollment count
     */
    public function getEnrollmentCount(int $classId): int
    {
        $result = $this->db->queryOne(
            'SELECT COUNT(*) as count FROM class_enrollments WHERE class_id = ? AND status = "Enrolled"',
            [$classId]
        );
        
        return (int)($result['count'] ?? 0);
    }

    /**
     * Enroll student in class
     */
    public function enrollStudent(int $classId, int $studentId, string $enrollmentDate = ''): int
    {
        if (empty($enrollmentDate)) {
            $enrollmentDate = date('Y-m-d');
        }

        $this->db->query(
            'INSERT INTO class_enrollments (class_id, student_id, enrollment_date, status)
             VALUES (?, ?, ?, "Enrolled")
             ON DUPLICATE KEY UPDATE status = "Enrolled"',
            [$classId, $studentId, $enrollmentDate]
        );

        // Update enrollment count
        $count = $this->getEnrollmentCount($classId);
        $this->update($classId, ['enrollment_count' => $count]);

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Remove student from class
     */
    public function dropStudent(int $classId, int $studentId): bool
    {
        $this->db->query(
            'UPDATE class_enrollments SET status = "Dropped" WHERE class_id = ? AND student_id = ?',
            [$classId, $studentId]
        );

        // Update enrollment count
        $count = $this->getEnrollmentCount($classId);
        return $this->update($classId, ['enrollment_count' => $count]);
    }

    /**
     * Check if student is enrolled in class
     */
    public function isStudentEnrolled(int $classId, int $studentId): bool
    {
        $result = $this->db->queryOne(
            'SELECT id FROM class_enrollments WHERE class_id = ? AND student_id = ? AND status = "Enrolled"',
            [$classId, $studentId]
        );
        
        return $result !== null;
    }

    /**
     * Delete class
     */
    public function delete(int $id): bool
    {
        return $this->db->query(
            'DELETE FROM classes WHERE id = ?',
            [$id]
        ) !== false;
    }

    public function getGrades(): array
    {
        return $this->db->query('SELECT id, name, level FROM grades ORDER BY level');
    }

    /** Create a grade and its first stream together for the quick class setup flow. */
    public function createGradeWithFirstStream(string $name, int $level, string $streamName, int $capacity): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->execute('INSERT INTO grades (name,level,is_active) VALUES (?,?,1)', [$name, $level]);
            $gradeId = (int)$this->db->lastInsertId();
            $this->db->execute('INSERT INTO streams (grade_id,name,capacity) VALUES (?,?,?)', [$gradeId, $streamName, $capacity]);
            $this->db->commit();
            return $gradeId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }

    public function getStreams(): array
    {
        return $this->db->query(
            'SELECT s.id, s.name, s.grade_id, g.name AS grade_name FROM streams s
             JOIN grades g ON g.id = s.grade_id ORDER BY g.level, s.name'
        );
    }

    /** Grade and stream directory with homeroom teacher and current class size. */
    public function getClassDirectory(): array
    {
        return $this->db->query(
            "SELECT g.id AS grade_id, g.name AS grade_name, g.level,
                    st.id AS stream_id, st.name AS stream_name, st.capacity,
                    st.form_teacher_id AS teacher_user_id,
                    teacher.id AS teacher_profile_id,
                    u.first_name AS teacher_first_name, u.last_name AS teacher_last_name,
                    COUNT(DISTINCT student.id) AS student_count
             FROM grades g
             LEFT JOIN streams st ON st.grade_id=g.id AND st.is_active=1
             LEFT JOIN users u ON u.id=st.form_teacher_id
             LEFT JOIN teachers teacher ON teacher.user_id=st.form_teacher_id
             LEFT JOIN students student ON student.stream_id=st.id
                  AND student.grade_id=g.id AND student.deleted_at IS NULL AND student.status='Active'
             WHERE g.is_active=1
               AND (LOWER(REPLACE(TRIM(g.name), ' ', '')) IN ('playgroup','pp1','pp2')
                    OR LOWER(TRIM(g.name)) REGEXP '^grade[[:space:]]*[1-8]$')
             GROUP BY g.id, g.name, g.level, st.id, st.name, st.capacity, st.form_teacher_id, u.first_name, u.last_name, teacher.id
             ORDER BY g.level, st.name"
        );
    }

    public function findActiveStream(int $streamId): ?array
    {
        return $this->db->queryOne(
            "SELECT st.id AS stream_id, st.name AS stream_name, st.grade_id, st.capacity,
                    g.name AS grade_name, g.level,
                    st.form_teacher_id, teacher.id AS teacher_profile_id,
                    u.first_name AS teacher_first_name, u.last_name AS teacher_last_name
             FROM streams st
             JOIN grades g ON g.id=st.grade_id
             LEFT JOIN users u ON u.id=st.form_teacher_id
             LEFT JOIN teachers teacher ON teacher.user_id=st.form_teacher_id
             WHERE st.id=? AND st.is_active=1 AND g.is_active=1",
            [$streamId]
        );
    }

    public function getActiveStreams(): array
    {
        return $this->db->query(
            'SELECT s.id, s.name, s.grade_id, g.name AS grade_name FROM streams s
             JOIN grades g ON s.grade_id=g.id WHERE s.is_active=1 ORDER BY g.level, s.name'
        );
    }

    public function createStream(int $gradeId, string $name, int $capacity): int
    {
        $this->db->execute(
            'INSERT INTO streams (grade_id, name, capacity) VALUES (?, ?, ?)',
            [$gradeId, $name, $capacity]
        );

        return (int)$this->db->lastInsertId();
    }

    /** Assign selected subjects to a teacher for one grade and stream. */
    public function assignSubjectsToTeacher(
        int $teacherId,
        int $gradeId,
        int $streamId,
        string $academicYear,
        array $subjectIds,
        bool $allowReassign = false
    ): array {
        $subjectIds = array_values(array_unique(array_filter(array_map('intval', $subjectIds), static fn($id) => $id > 0)));
        if (!$subjectIds) {
            throw new \InvalidArgumentException('Select at least one subject to assign.');
        }
        if (!preg_match('/^\d{4}$/', $academicYear)) {
            throw new \InvalidArgumentException('Enter a valid academic year.');
        }
        $grade = $this->db->queryOne('SELECT id, name, level FROM grades WHERE id=? AND is_active=1', [$gradeId]);
        $stream = $this->db->queryOne('SELECT id FROM streams WHERE id=? AND grade_id=? AND is_active=1', [$streamId, $gradeId]);
        if (!$grade || !$stream) {
            throw new \InvalidArgumentException('The selected stream does not belong to that grade or is inactive.');
        }
        $gradeGroup = SubjectCurriculum::groupForGrade((string)$grade['name'], (int)$grade['level']);
        if ($gradeGroup === null) {
            throw new \InvalidArgumentException('The selected grade is not mapped to a curriculum level.');
        }

        $this->db->beginTransaction();
        try {
            $counts = ['assigned'=>0, 'reassigned'=>0, 'already_assigned'=>0];
            foreach ($subjectIds as $subjectId) {
                $subject = $this->db->queryOne('SELECT id, name, department FROM subjects WHERE id=? AND is_active=1', [$subjectId]);
                if (!$subject) throw new \InvalidArgumentException('One selected subject is unavailable. Refresh the page and try again.');
                if (SubjectCurriculum::groupForDepartment($subject['department'] ?? null) !== $gradeGroup) {
                    throw new \InvalidArgumentException(
                        sprintf('"%s" is not classified for the selected grade. Update its department on the Subjects page.', $subject['name'])
                    );
                }

                $existing = $this->db->queryOne(
                    'SELECT id, teacher_id FROM classes WHERE subject_id=? AND grade_id=? AND stream_id=? AND academic_year=?',
                    [$subjectId, $gradeId, $streamId, $academicYear]
                );
                if ($existing) {
                    if ((int)$existing['teacher_id'] === $teacherId) {
                        $counts['already_assigned']++;
                    } elseif (!$allowReassign) {
                        throw new \RuntimeException('At least one selected subject is already assigned to another teacher. Check “Reassign existing classes” to transfer it. No assignments were changed.');
                    } else {
                        $this->db->execute('UPDATE classes SET teacher_id=?, updated_at=NOW() WHERE id=?', [$teacherId, $existing['id']]);
                        $this->db->execute(
                            'DELETE FROM subject_teachers WHERE subject_id=? AND academic_year=? AND grade_id=? AND stream_id=? AND teacher_id<>?',
                            [$subjectId, $academicYear, $gradeId, $streamId, $teacherId]
                        );
                        $counts['reassigned']++;
                    }
                } else {
                    $this->db->execute(
                        'INSERT INTO classes (subject_id, teacher_id, grade_id, stream_id, academic_year, capacity) VALUES (?, ?, ?, ?, ?, 50)',
                        [$subjectId, $teacherId, $gradeId, $streamId, $academicYear]
                    );
                    $counts['assigned']++;
                }

                $this->db->execute(
                    'INSERT INTO subject_teachers (subject_id, teacher_id, academic_year, grade_id, stream_id, is_primary) VALUES (?, ?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE is_primary=VALUES(is_primary)',
                    [$subjectId, $teacherId, $academicYear, $gradeId, $streamId]
                );
            }
            $this->db->commit();
            return $counts;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }

    /** Transfer a subject class to another active teacher without replacing its class record. */
    public function transferTeacherAssignment(int $classId, int $fromTeacherId, int $toTeacherId): void
    {
        if ($classId < 1 || $fromTeacherId < 1 || $toTeacherId < 1 || $fromTeacherId === $toTeacherId) {
            throw new \InvalidArgumentException('Choose a different active teacher for this class.');
        }

        $this->db->beginTransaction();
        try {
            $targetTeacher = $this->db->queryOne(
                'SELECT id FROM teachers WHERE id=? AND is_active=1 AND deleted_at IS NULL FOR UPDATE',
                [$toTeacherId]
            );
            if (!$targetTeacher) {
                throw new \InvalidArgumentException('Choose an active teacher to receive this class.');
            }

            $class = $this->db->queryOne(
                'SELECT id, subject_id, grade_id, stream_id, academic_year, teacher_id
                 FROM classes WHERE id=? FOR UPDATE',
                [$classId]
            );
            if (!$class || (int)$class['teacher_id'] !== $fromTeacherId) {
                throw new \InvalidArgumentException('This class is no longer assigned to this teacher.');
            }

            $this->db->execute(
                'UPDATE classes SET teacher_id=?, updated_at=NOW() WHERE id=? AND teacher_id=?',
                [$toTeacherId, $classId, $fromTeacherId]
            );
            $this->db->execute(
                'DELETE FROM subject_teachers
                 WHERE subject_id=? AND teacher_id=? AND academic_year=? AND grade_id=? AND stream_id=?',
                [(int)$class['subject_id'], $fromTeacherId, $class['academic_year'], (int)$class['grade_id'], (int)$class['stream_id']]
            );
            $this->db->execute(
                'INSERT INTO subject_teachers (subject_id, teacher_id, academic_year, grade_id, stream_id, is_primary)
                 VALUES (?, ?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE is_primary=VALUES(is_primary)',
                [(int)$class['subject_id'], $toTeacherId, $class['academic_year'], (int)$class['grade_id'], (int)$class['stream_id']]
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }
}
