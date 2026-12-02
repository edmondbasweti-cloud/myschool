<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use Throwable;

final class ElearningRepository
{
    public function __construct(private Database $db)
    {
    }

    public function classesForManager(?int $teacherId): array
    {
        $sql = 'SELECT c.id,c.academic_year,g.name AS grade_name,st.name AS stream_name,s.name AS subject_name,
                       CONCAT(u.first_name," ",u.last_name) AS teacher_name
                FROM classes c JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id
                JOIN subjects s ON s.id=c.subject_id JOIN teachers t ON t.id=c.teacher_id
                JOIN users u ON u.id=t.user_id';
        $params = [];
        if ($teacherId !== null) {
            $sql .= ' WHERE c.teacher_id=? OR EXISTS (
                SELECT 1 FROM subject_teachers assigned
                WHERE assigned.teacher_id=? AND assigned.subject_id=c.subject_id
                  AND assigned.grade_id=c.grade_id AND assigned.academic_year=c.academic_year
                  AND (assigned.stream_id IS NULL OR assigned.stream_id=c.stream_id)
            )';
            $params[] = $teacherId;
            $params[] = $teacherId;
        }
        $sql .= ' ORDER BY c.academic_year DESC,g.level,st.name,s.name';
        return $this->db->query($sql, $params);
    }

    public function coursesForUser(array $user, ?int $teacherId, bool $manageAll, bool $includeUnpublished = true, string $search = '', int $limit = 100): array
    {
        [$scope, $params] = $this->scope($user, $teacherId, $manageAll, 'c');
        if (!$includeUnpublished) $scope .= ' AND ec.is_published=1';
        if ($search !== '') {
            $scope .= ' AND (ec.title LIKE ? OR s.name LIKE ? OR g.name LIKE ? OR st.name LIKE ?)';
            array_push($params, "%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%");
        }
        $limit = max(1, min(250, $limit));
        return $this->db->query(
            'SELECT ec.id,ec.title,ec.curriculum,ec.description,ec.is_published,ec.created_at,ec.class_id,ec.teacher_id,
                    ec.created_by,c.academic_year,g.name AS grade_name,st.name AS stream_name,s.name AS subject_name,
                    CONCAT(u.first_name," ",u.last_name) AS teacher_name,
                   (SELECT el.id FROM elearning_lessons el JOIN elearning_sections es_first ON es_first.id=el.section_id
                    WHERE es_first.course_id=ec.id ORDER BY es_first.position,el.position,el.id LIMIT 1) AS first_lesson_id,
                    (SELECT COUNT(*) FROM elearning_sections es WHERE es.course_id=ec.id) AS section_count,
                    (SELECT COUNT(*) FROM elearning_lessons el JOIN elearning_sections es2 ON es2.id=el.section_id WHERE es2.course_id=ec.id) AS lesson_count,
                    (SELECT COUNT(DISTINCT ce.student_id) FROM class_enrollments ce WHERE ce.class_id=ec.class_id AND ce.status="Enrolled") AS learner_count
             FROM elearning_courses ec JOIN classes c ON c.id=ec.class_id
             JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id
             JOIN subjects s ON s.id=c.subject_id JOIN teachers t ON t.id=ec.teacher_id JOIN users u ON u.id=t.user_id
             WHERE ' . $scope . ' ORDER BY ec.updated_at DESC,ec.id DESC LIMIT ' . $limit,
            $params
        );
    }

    public function courseForUser(int $id, array $user, ?int $teacherId, bool $manageAll, bool $includeUnpublished = true): ?array
    {
        [$scope, $params] = $this->scope($user, $teacherId, $manageAll, 'c');
        if (!$includeUnpublished) $scope .= ' AND ec.is_published=1';
        return $this->db->queryOne(
            'SELECT ec.*,c.academic_year,g.name AS grade_name,st.name AS stream_name,s.name AS subject_name,
                    CONCAT(u.first_name," ",u.last_name) AS teacher_name
             FROM elearning_courses ec JOIN classes c ON c.id=ec.class_id
             JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id
             JOIN subjects s ON s.id=c.subject_id JOIN teachers t ON t.id=ec.teacher_id JOIN users u ON u.id=t.user_id
             WHERE ec.id=? AND ' . $scope . ' LIMIT 1',
            array_merge([$id], $params)
        );
    }

    public function sections(int $courseId, bool $includeUnpublished): array
    {
        $sql = 'SELECT id,course_id,title,strand,substrand,topic,description,position FROM elearning_sections WHERE course_id=? ORDER BY position,id';
        $sections = $this->db->query($sql, [$courseId]);
        foreach ($sections as &$section) {
            $lessonSql = 'SELECT id,section_id,title,lesson_type,content,resource_url,position,is_published,created_at
                          FROM elearning_lessons WHERE section_id=?';
            if (!$includeUnpublished) $lessonSql .= ' AND is_published=1';
            $lessonSql .= ' ORDER BY position,id';
            $section['lessons'] = $this->db->query($lessonSql, [(int)$section['id']]);
            foreach ($section['lessons'] as &$lesson) {
                $lesson['materials'] = $this->db->query(
                    'SELECT id,lesson_id,display_name,file_extension,mime_type,media_type,file_size,created_at
                     FROM elearning_materials WHERE lesson_id=? AND is_active=1 ORDER BY created_at,id',
                    [(int)$lesson['id']]
                );
            }
            unset($lesson);
        }
        unset($section);
        return $sections;
    }

    public function createCourse(array $data): int
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $this->db->execute(
                'INSERT INTO elearning_courses (class_id,teacher_id,title,curriculum,description,created_by) VALUES (?,?,?,?,?,?)',
                [$data['class_id'],$data['teacher_id'],$data['title'],$data['curriculum'],$data['description'],$data['created_by']]
            );
            $id = (int)$this->db->lastInsertId();
            $this->audit((int)$data['created_by'], 'elearning.course_created', 'Created course ' . $data['title'], ['course_id'=>$id,'class_id'=>$data['class_id']]);
            $pdo->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function updateCourse(int $courseId, array $data, int $actorId): void
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $this->db->execute(
                'UPDATE elearning_courses SET title=?,curriculum=?,description=? WHERE id=?',
                [$data['title'],$data['curriculum'],$data['description'],$courseId]
            );
            $this->audit($actorId, 'elearning.course_updated', 'Updated course ' . $data['title'], ['course_id'=>$courseId]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function addSection(int $courseId, array $data, int $actorId): int
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $next = (int)($this->db->queryOne('SELECT COALESCE(MAX(position),0)+1 AS next_position FROM elearning_sections WHERE course_id=? FOR UPDATE', [$courseId])['next_position'] ?? 1);
            $this->db->execute(
                'INSERT INTO elearning_sections (course_id,title,strand,substrand,topic,description,position) VALUES (?,?,?,?,?,?,?)',
                [$courseId,$data['title'],$data['strand'],$data['substrand'],$data['topic'],$data['description'],$next]
            );
            $id = (int)$this->db->lastInsertId();
            $this->audit($actorId, 'elearning.section_created', 'Added course section ' . $data['title'], ['course_id'=>$courseId,'section_id'=>$id]);
            $pdo->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function addLesson(int $sectionId, array $data, int $actorId): int
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $next = (int)($this->db->queryOne('SELECT COALESCE(MAX(position),0)+1 AS next_position FROM elearning_lessons WHERE section_id=? FOR UPDATE', [$sectionId])['next_position'] ?? 1);
            $this->db->execute(
                'INSERT INTO elearning_lessons (section_id,title,lesson_type,content,resource_url,position,is_published) VALUES (?,?,?,?,?,?,?)',
                [$sectionId,$data['title'],$data['lesson_type'],$data['content'],$data['resource_url'],$next,$data['is_published']]
            );
            $id = (int)$this->db->lastInsertId();
            $this->audit($actorId, 'elearning.lesson_created', 'Added lesson ' . $data['title'], ['section_id'=>$sectionId,'lesson_id'=>$id]);
            $pdo->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function addSampleLessons(int $courseId, string $subject, int $actorId): int
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $existing = (int)($this->db->queryOne(
                'SELECT COUNT(*) AS total FROM elearning_lessons el JOIN elearning_sections es ON es.id=el.section_id WHERE es.course_id=?',
                [$courseId]
            )['total'] ?? 0);
            if ($existing > 0) {
                throw new \RuntimeException('Sample lessons can only be added to an empty course.');
            }
            $this->db->execute(
                'INSERT INTO elearning_sections (course_id,title,strand,substrand,topic,description,position) VALUES (?,?,?,?,?,?,1)',
                [$courseId,'Getting started',$subject,'Introduction and core ideas','Learning goals',null]
            );
            $sectionId = (int)$this->db->lastInsertId();
            $samples = [
                ['Introduction to ' . $subject, 'Welcome to this ' . $subject . ' course. Start by writing down what you already know, one question you want answered, and one goal for your learning.'],
                ['Explore the key ideas', 'Read or watch the learning materials your teacher adds here. Note the main ideas in your own words and list any new terms or questions.'],
                ['Practice and reflect', 'Complete the activity or questions provided by your teacher. Check your work, identify one thing you understand well, and one thing you would like to practise more.'],
            ];
            foreach ($samples as $index => [$title, $content]) {
                $position = $index + 1;
                $this->db->execute(
                    'INSERT INTO elearning_lessons (section_id,title,lesson_type,content,resource_url,position,is_published) VALUES (?,?,?,?,?,?,1)',
                    [$sectionId,'Sample: ' . $title,'text',$content,null,$position]
                );
                $this->audit($actorId,'elearning.sample_lesson_created','Added a sample lesson.',[
                    'course_id'=>$courseId,'section_id'=>$sectionId,'lesson_title'=>'Sample: ' . $title,
                ]);
            }
            $this->audit($actorId,'elearning.sample_lessons_created','Added starter lessons to a course.',['course_id'=>$courseId,'section_id'=>$sectionId,'lesson_count'=>count($samples)]);
            $pdo->commit();
            return count($samples);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function updateLesson(int $lessonId, array $data, int $actorId): void
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $this->db->execute(
                'UPDATE elearning_lessons SET title=?,lesson_type=?,content=?,resource_url=?,is_published=? WHERE id=?',
                [$data['title'],$data['lesson_type'],$data['content'],$data['resource_url'],$data['is_published'],$lessonId]
            );
            $this->audit($actorId, 'elearning.lesson_updated', 'Updated lesson ' . $data['title'], ['lesson_id'=>$lessonId]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function setPublished(int $courseId, bool $published, int $actorId): void
    {
        $this->db->execute('UPDATE elearning_courses SET is_published=? WHERE id=?', [$published ? 1 : 0, $courseId]);
        $this->audit($actorId, $published ? 'elearning.course_published' : 'elearning.course_unpublished', $published ? 'Published a course.' : 'Unpublished a course.', ['course_id'=>$courseId]);
    }

    public function lessonContext(int $lessonId): ?array
    {
        return $this->db->queryOne(
            'SELECT el.id AS lesson_id,el.title AS lesson_title,el.is_published AS lesson_published,
                    es.course_id,ec.teacher_id,ec.is_published AS course_published
             FROM elearning_lessons el JOIN elearning_sections es ON es.id=el.section_id
             JOIN elearning_courses ec ON ec.id=es.course_id WHERE el.id=? LIMIT 1',
            [$lessonId]
        );
    }

    public function teacherAssignedToClass(int $classId, int $teacherId): bool
    {
        return (bool)$this->db->queryOne(
            'SELECT 1 AS assigned FROM classes c
             WHERE c.id=? AND (c.teacher_id=? OR EXISTS (
                 SELECT 1 FROM subject_teachers st
                 WHERE st.teacher_id=? AND st.subject_id=c.subject_id AND st.grade_id=c.grade_id
                   AND st.academic_year=c.academic_year AND (st.stream_id IS NULL OR st.stream_id=c.stream_id)
             )) LIMIT 1',
            [$classId,$teacherId,$teacherId]
        );
    }

    public function teacherCanManageCourse(int $courseId, int $teacherId): bool
    {
        return (bool)$this->db->queryOne(
            'SELECT 1 AS assigned FROM elearning_courses ec JOIN classes c ON c.id=ec.class_id
             WHERE ec.id=? AND (c.teacher_id=? OR EXISTS (
                 SELECT 1 FROM subject_teachers st
                 WHERE st.teacher_id=? AND st.subject_id=c.subject_id AND st.grade_id=c.grade_id
                   AND st.academic_year=c.academic_year AND (st.stream_id IS NULL OR st.stream_id=c.stream_id)
             )) LIMIT 1',
            [$courseId,$teacherId,$teacherId]
        );
    }

    public function createMaterial(array $data): int
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $this->db->execute(
                'INSERT INTO elearning_materials
                 (lesson_id,display_name,storage_name,file_extension,mime_type,media_type,file_size,uploaded_by)
                 VALUES (?,?,?,?,?,?,?,?)',
                [$data['lesson_id'],$data['display_name'],$data['storage_name'],$data['file_extension'],
                 $data['mime_type'],$data['media_type'],$data['file_size'],$data['uploaded_by']]
            );
            $id = (int)$this->db->lastInsertId();
            $this->audit((int)$data['uploaded_by'], 'elearning.material_uploaded', 'Uploaded lesson material ' . $data['display_name'], [
                'material_id'=>$id,'lesson_id'=>$data['lesson_id'],'media_type'=>$data['media_type'],'file_size'=>$data['file_size'],
            ]);
            $pdo->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function material(int $id): ?array
    {
        return $this->db->queryOne(
            'SELECT m.id,m.lesson_id,m.display_name,m.storage_name,m.file_extension,m.mime_type,
                    m.media_type,m.file_size,m.is_active,
                    el.is_published AS lesson_published,es.course_id,ec.is_published AS course_published,ec.teacher_id
             FROM elearning_materials m JOIN elearning_lessons el ON el.id=m.lesson_id
             JOIN elearning_sections es ON es.id=el.section_id JOIN elearning_courses ec ON ec.id=es.course_id
             WHERE m.id=? AND m.is_active=1 LIMIT 1',
            [$id]
        );
    }

    public function removeMaterial(int $id, int $actorId): void
    {
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $this->db->execute('UPDATE elearning_materials SET is_active=0,removed_at=NOW(),removed_by=? WHERE id=? AND is_active=1', [$actorId,$id]);
            $this->audit($actorId, 'elearning.material_removed', 'Removed a lesson material from learner access.', ['material_id'=>$id]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public function dashboardStats(array $user, ?int $teacherId, bool $manageAll): array
    {
        [$scope, $params] = $this->scope($user, $teacherId, $manageAll, 'c');
        return $this->db->queryOne(
            'SELECT COUNT(DISTINCT ec.id) AS courses,
                    COUNT(DISTINCT CASE WHEN ec.is_published=1 THEN ec.id END) AS published_courses,
                    COUNT(DISTINCT el.id) AS lessons,
                    COUNT(DISTINCT ce.student_id) AS learners,
                    COUNT(DISTINCT CASE WHEN t.is_active=1 THEN t.id END) AS active_teachers
             FROM elearning_courses ec JOIN classes c ON c.id=ec.class_id
             LEFT JOIN teachers t ON t.id=ec.teacher_id
             LEFT JOIN elearning_sections es ON es.course_id=ec.id
             LEFT JOIN elearning_lessons el ON el.section_id=es.id
             LEFT JOIN class_enrollments ce ON ce.class_id=ec.class_id AND ce.status="Enrolled"
             WHERE ' . $scope,
            $params
        ) ?? ['courses'=>0,'published_courses'=>0,'lessons'=>0,'learners'=>0,'active_teachers'=>0];
    }

    public function recentLessons(array $user, ?int $teacherId, bool $manageAll, int $limit = 8): array
    {
        [$scope, $params] = $this->scope($user, $teacherId, $manageAll, 'c');
        $role = strtolower((string)($user['role_name'] ?? ''));
        if (str_contains($role, 'student') || str_contains($role, 'parent')) $scope .= ' AND ec.is_published=1 AND el.is_published=1';
        $limit = max(1, min(25, $limit));
        return $this->db->query(
            'SELECT el.id,el.title,el.lesson_type,el.created_at,ec.id AS course_id,ec.title AS course_title,
                    s.name AS subject_name,g.name AS grade_name,st.name AS stream_name
             FROM elearning_lessons el JOIN elearning_sections es ON es.id=el.section_id
             JOIN elearning_courses ec ON ec.id=es.course_id JOIN classes c ON c.id=ec.class_id
             JOIN subjects s ON s.id=c.subject_id JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id
             WHERE ' . $scope . ' ORDER BY el.created_at DESC,el.id DESC LIMIT ' . $limit,
            $params
        );
    }

    public function recentMaterials(array $user, ?int $teacherId, bool $manageAll, int $limit = 8): array
    {
        [$scope, $params] = $this->scope($user, $teacherId, $manageAll, 'c');
        $role = strtolower((string)($user['role_name'] ?? ''));
        if (str_contains($role, 'student') || str_contains($role, 'parent')) {
            $scope .= ' AND ec.is_published=1 AND el.is_published=1';
        }
        $limit = max(1, min(25, $limit));
        return $this->db->query(
            'SELECT m.id,m.display_name,m.media_type,m.file_size,m.created_at,
                    el.id AS lesson_id,el.title AS lesson_title,ec.id AS course_id,ec.title AS course_title,
                    s.name AS subject_name,g.name AS grade_name,st.name AS stream_name
             FROM elearning_materials m
             JOIN elearning_lessons el ON el.id=m.lesson_id
             JOIN elearning_sections es ON es.id=el.section_id
             JOIN elearning_courses ec ON ec.id=es.course_id
             JOIN classes c ON c.id=ec.class_id
             JOIN subjects s ON s.id=c.subject_id
             JOIN grades g ON g.id=c.grade_id
             JOIN streams st ON st.id=c.stream_id
             WHERE m.is_active=1 AND ' . $scope . '
             ORDER BY m.created_at DESC,m.id DESC LIMIT ' . $limit,
            $params
        );
    }

    private function scope(array $user, ?int $teacherId, bool $manageAll, string $classAlias): array
    {
        if ($manageAll) return ['1=1', []];
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        if (str_contains($role, 'teacher')) return $teacherId ? ["({$classAlias}.teacher_id=? OR EXISTS (
            SELECT 1 FROM subject_teachers assigned
            WHERE assigned.teacher_id=? AND assigned.subject_id={$classAlias}.subject_id
              AND assigned.grade_id={$classAlias}.grade_id AND assigned.academic_year={$classAlias}.academic_year
              AND (assigned.stream_id IS NULL OR assigned.stream_id={$classAlias}.stream_id)
        ))", [$teacherId,$teacherId]] : ['1=0', []];
        if (str_contains($role, 'student')) {
            return ["EXISTS (SELECT 1 FROM class_enrollments ce_scope JOIN students s_scope ON s_scope.id=ce_scope.student_id
                             WHERE ce_scope.class_id={$classAlias}.id AND ce_scope.status='Enrolled' AND s_scope.portal_user_id=? AND s_scope.deleted_at IS NULL)", [(int)$user['id']]];
        }
        if (str_contains($role, 'parent')) {
            return ["EXISTS (SELECT 1 FROM class_enrollments ce_scope JOIN students s_scope ON s_scope.id=ce_scope.student_id
                             WHERE ce_scope.class_id={$classAlias}.id AND ce_scope.status='Enrolled' AND s_scope.deleted_at IS NULL
                               AND (LOWER(TRIM(s_scope.father_email))=LOWER(TRIM(?)) OR LOWER(TRIM(s_scope.mother_email))=LOWER(TRIM(?)) OR LOWER(TRIM(s_scope.guardian_email))=LOWER(TRIM(?))))",
                [(string)$user['email'],(string)$user['email'],(string)$user['email']]];
        }
        return ['1=0', []];
    }

    private function audit(int $actorId, string $action, string $description, array $metadata): void
    {
        $this->db->execute(
            'INSERT INTO audit_logs (user_id,action,description,metadata,ip_address,user_agent) VALUES (?,?,?,?,?,?)',
            [$actorId,$action,$description,json_encode($metadata),$_SERVER['REMOTE_ADDR'] ?? null,substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''),0,255)]
        );
    }
}
