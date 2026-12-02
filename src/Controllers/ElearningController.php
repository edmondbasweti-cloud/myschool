<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Repositories\ElearningRepository;
use E2060\Repositories\OnlineExamRepository;
use E2060\Core\Database;
use E2060\Services\AuthService;
use E2060\Services\PermissionService;
use Throwable;

final class ElearningController extends Controller
{
    public function __construct(
        private AuthService $auth,
        private PermissionService $permissions,
        private ElearningRepository $elearning,
        private OnlineExamRepository $onlineExams,
        private Database $db
    ) {
    }

    public function index(): string
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->permissions->can('elearning.view')) return $this->denied();
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $stats = $this->elearning->dashboardStats($user, $teacherId, $manageAll);
        if ($manageAll) {
            $stats['active_teachers'] = (int)($this->db->queryOne('SELECT COUNT(*) AS total FROM teachers WHERE is_active=1 AND deleted_at IS NULL')['total'] ?? 0);
        } elseif ($teacherId !== null && str_contains(strtolower((string)$user['role_name']), 'teacher')) {
            $stats['active_teachers'] = 1;
        }
        $recentLessons = $this->elearning->recentLessons($user, $teacherId, $manageAll);
        $recentMaterials = $this->elearning->recentMaterials($user, $teacherId, $manageAll);
        $canManage = $this->isManager($user);
        $courses = $this->elearning->coursesForUser($user, $teacherId, $manageAll, $canManage, '', 6);
        $actionCourses = $canManage
            ? $this->elearning->coursesForUser($user, $teacherId, $manageAll, true, '', 250)
            : [];
        $studentId = $this->isStudent($user) ? $this->studentIdForUser($user) : null;
        $onlineExams = [];
        if ($canManage || $studentId !== null) {
            foreach ($courses as $course) {
                foreach ($this->onlineExams->listForCourse((int)$course['id'], $studentId) as $exam) {
                    $exam['course_title'] = $course['title'];
                    $exam['course_id'] = (int)$course['id'];
                    $onlineExams[] = $exam;
                }
            }
            usort($onlineExams, static fn(array $a, array $b): int => strcmp((string)$b['created_at'], (string)$a['created_at']));
            $onlineExams = array_slice($onlineExams, 0, 8);
        }
        return $this->view('elearning/dashboard', [
            'user'=>$user,'title'=>'eLearning','stats'=>$stats,'recentLessons'=>$recentLessons,'recentMaterials'=>$recentMaterials,
            'courses'=>$courses,'actionCourses'=>$actionCourses,'canManage'=>$canManage,'canTakeExams'=>$studentId !== null,'onlineExams'=>$onlineExams,
        ]);
    }

    public function courses(): string
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->permissions->can('elearning.view')) return $this->denied();
        $search = trim((string)$this->input('search', ''));
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        return $this->view('elearning/courses', [
            'user'=>$user,'title'=>'Courses','courses'=>$this->elearning->coursesForUser(
                $user,$teacherId,$manageAll,$this->isManager($user),$search,150
            ),'search'=>$search,'canManage'=>$this->isManager($user),
        ]);
    }

    public function createCourse(): string
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->isManager($user)) return $this->denied();
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $classes = (!$manageAll && !$teacherId) ? [] : $this->elearning->classesForManager($manageAll ? null : $teacherId);
        return $this->view('elearning/create-course', [
            'user'=>$user,'title'=>'Create course','classes'=>$classes,
            'flash'=>$this->takeFlash(),
        ]);
    }

    public function storeCourse(): void
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->isManager($user)) { http_response_code(403); exit('Access denied'); }
        $classId = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);
        $title = trim((string)($_POST['title'] ?? ''));
        $curriculum = trim((string)($_POST['curriculum'] ?? 'CBE'));
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $class = $classId ? $this->db->queryOne('SELECT id,teacher_id FROM classes WHERE id=?', [$classId]) : null;
        if (!$class || (!$manageAll && (!$teacherId || !$this->elearning->teacherAssignedToClass((int)$class['id'],$teacherId)))) {
            $this->flash('error','Choose a class and subject assigned to you.');
            $this->redirect('/elearning/courses/create');
        }
        if ($title === '' || mb_strlen($title)>180
            || !in_array($curriculum,['CBE','CBC','8-4-4','Other'],true)) {
            $this->flash('error','Enter a course title and choose a valid curriculum.');
            $this->redirect('/elearning/courses/create');
        }
        try {
            $id = $this->elearning->createCourse([
                'class_id'=>(int)$class['id'],'teacher_id'=>$manageAll?(int)$class['teacher_id']:(int)$teacherId,'title'=>$title,
                'curriculum'=>$curriculum,'description'=>null,'created_by'=>(int)$user['id'],
            ]);
            $this->flash('success','Course created. Add sections and lessons, then publish it for learners.');
            $this->redirect('/elearning/courses/' . $id);
        } catch (Throwable $exception) {
            error_log('eLearning course creation failed: ' . $exception->getMessage());
            $this->flash('error','The course could not be saved. Please try again.');
            $this->redirect('/elearning/courses/create');
        }
    }

    public function showCourse(): string
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->permissions->can('elearning.view')) return $this->denied();
        $id = (int)$this->input('id',0);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $canManage = $this->isManager($user);
        $course = $this->elearning->courseForUser($id,$user,$teacherId,$manageAll,$canManage);
        if (!$course) return $this->notFound();
        $manageCourse = $this->mayManageCourse($course,$teacherId,$manageAll);
        $studentId = $this->isStudent($user) ? $this->studentIdForUser($user) : null;
        $onlineExams = ($manageCourse || $studentId !== null)
            ? $this->onlineExams->listForCourse($id, $studentId)
            : [];
        $flash = $this->takeFlash();
        return $this->view('elearning/course', [
            'user'=>$user,'title'=>$course['title'],'course'=>$course,
            'sections'=>$this->elearning->sections($id,$canManage),
            'canManage'=>$manageCourse,'onlineExams'=>$onlineExams,
            'canTakeOnlineExams'=>$studentId !== null,
            'flash'=>$flash,
        ]);
    }

    public function createOnlineExam(): string
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->permissions->can('elearning.view')) return $this->denied();
        $courseId = (int)$this->input('id', 0);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $this->elearning->courseForUser($courseId, $user, $teacherId, $manageAll, true);
        if (!$course) return $this->notFound();
        if (!$this->mayManageCourse($course, $teacherId, $manageAll)) return $this->denied();
        return $this->view('elearning/online-exam-create', [
            'user'=>$user,'title'=>'Create online exam','course'=>$course,'flash'=>$this->takeFlash(),
        ]);
    }

    public function storeOnlineExam(): void
    {
        $user = $this->auth->getCurrentUser();
        $courseId = (int)$this->input('id', 0);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $this->elearning->courseForUser($courseId, $user, $teacherId, $manageAll, true);
        if (!$course || !$this->mayManageCourse($course, $teacherId, $manageAll)) {
            http_response_code(403);
            exit('Access denied');
        }
        try {
            $examId = $this->onlineExams->create($courseId, (int)$user['id'], $_POST);
            $this->flash('success', 'Online exam created. Students in this course can take it when it opens.');
            $this->redirect('/elearning/exams/' . $examId);
        } catch (\RuntimeException $exception) {
            $this->flash('error', $exception->getMessage());
            $this->redirect('/elearning/courses/' . $courseId . '/exams/create');
        } catch (Throwable $exception) {
            error_log('eLearning online exam creation failed: ' . $exception->getMessage());
            $this->flash('error', 'The online exam could not be saved. Please try again.');
            $this->redirect('/elearning/courses/' . $courseId . '/exams/create');
        }
    }

    public function showOnlineExam(): string
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->permissions->can('elearning.view')) return $this->denied();
        $exam = $this->onlineExams->find((int)$this->input('id', 0));
        if (!$exam) return $this->notFound();
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $manager = false;
        if ($this->isManager($user)) {
            $course = $this->elearning->courseForUser((int)$exam['course_id'], $user, $teacherId, $manageAll, true);
            $manager = $course !== null && $this->mayManageCourse($course, $teacherId, $manageAll);
        }
        $studentId = $this->isStudent($user) ? $this->studentIdForUser($user) : null;
        if ($manager) {
            $attempt = null;
        } elseif ($studentId !== null) {
            $course = $this->elearning->courseForUser((int)$exam['course_id'], $user, $teacherId, $manageAll, false);
            if (!$course || $exam['status'] !== 'Published') return $this->notFound();
            $attempt = $this->onlineExams->attemptForStudent((int)$exam['id'], $studentId);
        } else {
            return $this->notFound();
        }
        return $this->view('elearning/online-exam', [
            'user'=>$user,'title'=>$exam['title'],'exam'=>$exam,'manager'=>$manager,
            'attempt'=>$attempt,'questions'=>$manager || ($attempt && $attempt['status'] === 'InProgress')
                ? $this->onlineExams->questions((int)$exam['id'], $manager) : [],
            'results'=>$manager ? $this->onlineExams->results((int)$exam['id']) : [],
            'isOpen'=>$this->onlineExams->isOpen((int)$exam['id']),
            'flash'=>$this->takeFlash(),
        ]);
    }

    public function startOnlineExam(): void
    {
        $user = $this->auth->getCurrentUser();
        $examId = (int)$this->input('id', 0);
        $exam = $this->onlineExams->find($examId);
        $studentId = $this->isStudent($user) ? $this->studentIdForUser($user) : null;
        if (!$exam || $studentId === null
            || !$this->elearning->courseForUser((int)$exam['course_id'], $user, $this->teacherId($user), false, false)) {
            $this->denyExamTake();
        }
        try {
            $this->onlineExams->startAttempt($examId, $studentId, (int)$user['id']);
            $this->redirect('/elearning/exams/' . $examId);
        } catch (\RuntimeException $exception) {
            $this->flash('error', $exception->getMessage());
            $this->redirect('/elearning/exams/' . $examId);
        }
    }

    public function submitOnlineExam(): void
    {
        $user = $this->auth->getCurrentUser();
        $examId = (int)$this->input('id', 0);
        $exam = $this->onlineExams->find($examId);
        $studentId = $this->isStudent($user) ? $this->studentIdForUser($user) : null;
        $course = $exam && $studentId !== null
            ? $this->elearning->courseForUser((int)$exam['course_id'], $user, $this->teacherId($user), false, false)
            : null;
        if (!$exam || $studentId === null || !$course) $this->denyExamTake();
        $attemptId = filter_var($this->input('attempt_id', 0), FILTER_VALIDATE_INT);
        if ($attemptId === false || $attemptId < 1) {
            $this->flash('error', 'The exam attempt is invalid. Please open the exam and try again.');
            $this->redirect('/elearning/exams/' . $examId);
        }
        try {
            $result = $this->onlineExams->submit($examId, $attemptId, $studentId, (int)$user['id'], (array)$this->input('answers', []));
            $this->flash('success', sprintf(
                'Exam submitted and auto-marked: %d of %d points (%.2f%%).',
                $result['score'], $result['max_score'], $result['percentage']
            ));
        } catch (\RuntimeException $exception) {
            $this->flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('eLearning online exam submission failed: ' . $exception->getMessage());
            $this->flash('error', 'The exam could not be submitted. Please try again.');
        }
        $this->redirect('/elearning/exams/' . $examId);
    }

    public function addSection(): void
    {
        $user = $this->auth->getCurrentUser();
        $courseId = (int)($_POST['course_id'] ?? 0);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $this->elearning->courseForUser($courseId,$user,$teacherId,$manageAll,true);
        if (!$course || !$this->mayManageCourse($course,$teacherId,$manageAll)) {
            http_response_code(403); exit('Access denied');
        }
        $title = trim((string)($_POST['title'] ?? ''));
        $strand = trim((string)($_POST['strand'] ?? ''));
        $substrand = trim((string)($_POST['substrand'] ?? ''));
        $topic = trim((string)($_POST['topic'] ?? ''));
        if ($title==='' || mb_strlen($title)>180 || mb_strlen($strand)>180 || mb_strlen($substrand)>180 || mb_strlen($topic)>180) {
            $this->flash('error','Enter a section title and keep each field within its length limit.');
            $this->redirect('/elearning/courses/' . $courseId);
        }
        try {
            $this->elearning->addSection($courseId,['title'=>$title,'strand'=>$strand?:null,'substrand'=>$substrand?:null,'topic'=>$topic?:null,'description'=>null],(int)$user['id']);
            $this->flash('success','Course section added.');
        } catch (Throwable $exception) {
            error_log('eLearning section creation failed: ' . $exception->getMessage());
            $this->flash('error','The section could not be saved. Please try again.');
        }
        $this->redirect('/elearning/courses/' . $courseId);
    }

    public function addSampleLessons(): void
    {
        $user = $this->auth->getCurrentUser();
        $courseId = (int)$this->input('id',0);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $this->elearning->courseForUser($courseId,$user,$teacherId,$manageAll,true);
        if (!$course || !$this->mayManageCourse($course,$teacherId,$manageAll)) {
            http_response_code(403); exit('Access denied');
        }
        try {
            $count = $this->elearning->addSampleLessons($courseId,(string)$course['subject_name'],(int)$user['id']);
            $this->flash('success',$count . ' sample lessons added. Edit them to match your scheme of work and attach materials.');
        } catch (Throwable $exception) {
            $this->flash('error',$exception instanceof \RuntimeException ? $exception->getMessage() : 'Sample lessons could not be created.');
        }
        $this->redirect('/elearning/courses/' . $courseId);
    }

    public function updateCourse(): void
    {
        $user = $this->auth->getCurrentUser();
        $id = (int)$this->input('id',0);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $this->elearning->courseForUser($id,$user,$teacherId,$manageAll,true);
        if (!$course || !$this->mayManageCourse($course,$teacherId,$manageAll)) {
            http_response_code(403); exit('Access denied');
        }
        $title = trim((string)($_POST['title'] ?? ''));
        $curriculum = trim((string)($_POST['curriculum'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($title==='' || mb_strlen($title)>180 || mb_strlen($description)>4000
            || !in_array($curriculum,['CBE','CBC','8-4-4','Other'],true)) {
            $this->flash('error','Enter a valid course title, curriculum, and description.');
            $this->redirect('/elearning/courses/' . $id);
        }
        try {
            $this->elearning->updateCourse($id,['title'=>$title,'curriculum'=>$curriculum,'description'=>$description?:null],(int)$user['id']);
            $this->flash('success','Course details updated.');
        } catch (Throwable $exception) {
            error_log('eLearning course update failed: ' . $exception->getMessage());
            $this->flash('error','Course details could not be updated.');
        }
        $this->redirect('/elearning/courses/' . $id);
    }

    public function addLesson(): void
    {
        $user = $this->auth->getCurrentUser();
        $sectionId = (int)($_POST['section_id'] ?? 0);
        $section = $this->db->queryOne('SELECT s.id,s.course_id FROM elearning_sections s WHERE s.id=?',[$sectionId]);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $section ? $this->elearning->courseForUser((int)$section['course_id'],$user,$teacherId,$manageAll,true) : null;
        if (!$section || !$course || !$this->mayManageCourse($course,$teacherId,$manageAll)) {
            http_response_code(403); exit('Access denied');
        }
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $url = trim((string)($_POST['resource_url'] ?? ''));
        if ($url === '' && filter_var($content,FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($content,PHP_URL_SCHEME)),['http','https'],true)) {
            $url = $content;
            $content = '';
        }
        $type = $url !== '' ? 'link' : 'text';
        $published = 1;
        $validUrl = $url === '' || (filter_var($url,FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true));
        if ($title==='' || mb_strlen($title)>180 || !in_array($type,['text','link'],true)
            || mb_strlen($content)>50000 || mb_strlen($url)>1000 || !$validUrl
            || ($type==='text' && $content==='') || ($type==='link' && $url==='')) {
            $this->flash('error','Enter a lesson title and lesson text or a valid http(s) link.');
            $this->redirect('/elearning/courses/' . (int)$course['id']);
        }
        try {
            $this->elearning->addLesson($sectionId,[
                'title'=>$title,'lesson_type'=>$type,'content'=>$type==='text'?$content:null,
                'resource_url'=>$type==='link'?$url:null,'is_published'=>$published,
            ],(int)$user['id']);
            $this->flash('success','Lesson added.');
        } catch (Throwable $exception) {
            error_log('eLearning lesson creation failed: ' . $exception->getMessage());
            $this->flash('error','The lesson could not be saved. Please try again.');
        }
        $this->redirect('/elearning/courses/' . (int)$course['id']);
    }

    public function updateLesson(): void
    {
        $user = $this->auth->getCurrentUser();
        $lessonId = (int)$this->input('id',0);
        $context = $this->elearning->lessonContext($lessonId);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $context ? $this->elearning->courseForUser((int)$context['course_id'],$user,$teacherId,$manageAll,true) : null;
        if (!$context || !$course || !$this->mayManageCourse($course,$teacherId,$manageAll)) {
            http_response_code(403); exit('Access denied');
        }
        $title = trim((string)($_POST['title'] ?? ''));
        $type = (string)($_POST['lesson_type'] ?? 'text');
        $content = trim((string)($_POST['content'] ?? ''));
        $url = trim((string)($_POST['resource_url'] ?? ''));
        $validUrl = $url === '' || (filter_var($url,FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true));
        if ($title==='' || mb_strlen($title)>180 || !in_array($type,['text','link'],true)
            || mb_strlen($content)>50000 || mb_strlen($url)>1000 || !$validUrl
            || ($type==='text' && $content==='') || ($type==='link' && $url==='')) {
            $this->flash('error','Check the lesson title, format, text, and external URL.');
            $this->redirect('/elearning/courses/' . (int)$context['course_id']);
        }
        try {
            $this->elearning->updateLesson($lessonId,[
                'title'=>$title,'lesson_type'=>$type,'content'=>$type==='text'?$content:null,
                'resource_url'=>$type==='link'?$url:null,'is_published'=>isset($_POST['is_published'])?1:0,
            ],(int)$user['id']);
            $this->flash('success','Lesson updated.');
        } catch (Throwable $exception) {
            error_log('eLearning lesson update failed: ' . $exception->getMessage());
            $this->flash('error','The lesson could not be updated.');
        }
        $this->redirect('/elearning/courses/' . (int)$context['course_id']);
    }

    public function publishCourse(): void
    {
        $user = $this->auth->getCurrentUser();
        $id = (int)$this->input('id',0);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $this->elearning->courseForUser($id,$user,$teacherId,$manageAll,true);
        if (!$course || !$this->mayManageCourse($course,$teacherId,$manageAll)) {
            http_response_code(403); exit('Access denied');
        }
        $published = (string)($_POST['is_published'] ?? '') === '1';
        $this->elearning->setPublished($id,$published,(int)$user['id']);
        $this->flash('success',$published?'Course published to assigned learners.':'Course hidden from learners.');
        $this->redirect('/elearning/courses/' . $id);
    }

    public function uploadMaterial(): void
    {
        $user = $this->auth->getCurrentUser();
        $lessonId = (int)$this->input('id', 0);
        $context = $this->elearning->lessonContext($lessonId);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $context
            ? $this->elearning->courseForUser((int)$context['course_id'],$user,$teacherId,$manageAll,true)
            : null;
        if (!$context || !$course || !$this->mayManageCourse($course,$teacherId,$manageAll)) {
            http_response_code(403);
            exit('You cannot upload materials to this lesson.');
        }

        $storedPath = null;
        try {
            $file = $_FILES['file'] ?? null;
            if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
                throw new \RuntimeException(match ($uploadError) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The selected file is larger than the server upload limit.',
                    UPLOAD_ERR_PARTIAL => 'The file upload was interrupted. Please try again.',
                    UPLOAD_ERR_NO_FILE => 'Choose a document, image, audio, or video file first.',
                    default => 'The file could not be uploaded. Please try again.',
                });
            }

            $originalName = basename(str_replace('\\', '/', (string)($file['name'] ?? '')));
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $allowed = $this->allowedMaterialTypes();
            if (!isset($allowed[$extension])) throw new \RuntimeException('That file format is not supported. Choose a listed document, image, audio, or video format.');
            $size = (int)($file['size'] ?? 0);
            $limit = match ($allowed[$extension]['type']) {
                'video' => 250 * 1024 * 1024,
                'audio' => 50 * 1024 * 1024,
                'document' => 30 * 1024 * 1024,
                'image' => 15 * 1024 * 1024,
            };
            if ($size < 1 || $size > $limit) {
                throw new \RuntimeException('This ' . $allowed[$extension]['type'] . ' file must be smaller than ' . (int)($limit / 1024 / 1024) . ' MB.');
            }

            $temporaryPath = (string)($file['tmp_name'] ?? '');
            if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) throw new \RuntimeException('The upload could not be verified. Please try again.');
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($temporaryPath);
            if (!in_array($mime, $allowed[$extension]['mimes'], true)) throw new \RuntimeException('The file contents do not match its file extension.');
            $ooxmlEntries = [
                'docx'=>['[Content_Types].xml','word/document.xml'],
                'pptx'=>['[Content_Types].xml','ppt/presentation.xml'],
                'xlsx'=>['[Content_Types].xml','xl/workbook.xml'],
            ];
            if (isset($ooxmlEntries[$extension]) && $mime === 'application/zip') {
                if (!class_exists(\ZipArchive::class)) throw new \RuntimeException('This server cannot verify Office documents. Upload the file as a PDF instead.');
                $archive = new \ZipArchive();
                if ($archive->open($temporaryPath) !== true) throw new \RuntimeException('The Office document package is invalid.');
                $validPackage = $archive->locateName($ooxmlEntries[$extension][0]) !== false
                    && $archive->locateName($ooxmlEntries[$extension][1]) !== false;
                $archive->close();
                if (!$validPackage) throw new \RuntimeException('The Office document package does not match its extension.');
            }
            if ($allowed[$extension]['type'] === 'image' && @getimagesize($temporaryPath) === false) {
                throw new \RuntimeException('The image file is invalid.');
            }

            $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?? '';
            if (function_exists('mb_substr')) $originalName = mb_substr($originalName, 0, 255);
            else $originalName = substr($originalName, 0, 255);
            if ($originalName === '') throw new \RuntimeException('The uploaded file must have a valid filename.');

            $directory = BASE_PATH . '/storage/elearning';
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
                throw new \RuntimeException('Private learning storage is not available.');
            }
            $storageName = bin2hex(random_bytes(32)) . '.' . $extension;
            $storedPath = $directory . '/' . $storageName;
            if (!move_uploaded_file($temporaryPath, $storedPath)) throw new \RuntimeException('The file could not be saved to private learning storage.');

            $this->elearning->createMaterial([
                'lesson_id'=>$lessonId,'display_name'=>$originalName,'storage_name'=>$storageName,
                'file_extension'=>$extension,'mime_type'=>$mime,'media_type'=>$allowed[$extension]['type'],
                'file_size'=>$size,'uploaded_by'=>(int)$user['id'],
            ]);
            $this->flash('success','Learning material uploaded securely. Students can open it when the course and lesson are published.');
        } catch (Throwable $exception) {
            if ($storedPath && is_file($storedPath)) @unlink($storedPath);
            error_log('eLearning material upload failed: ' . $exception->getMessage());
            $this->flash('error',$exception instanceof \RuntimeException ? $exception->getMessage() : 'The material could not be saved. Please try again.');
        }
        $this->redirect('/elearning/courses/' . (int)($context['course_id'] ?? 0));
    }

    public function material(): never
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->permissions->can('elearning.view')) {
            http_response_code(403);
            exit('Access denied');
        }
        $materialId = (int)$this->input('id', 0);
        $material = $this->elearning->material($materialId);
        if (!$material) {
            http_response_code(404);
            exit('Learning material not found.');
        }
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $canManage = $this->isManager($user);
        $course = $this->elearning->courseForUser((int)$material['course_id'],$user,$teacherId,$manageAll,$canManage);
        $mayManageCourse = $course ? $this->mayManageCourse($course,$teacherId,$manageAll) : false;
        if (!$course || ($canManage && !$mayManageCourse) || (!$mayManageCourse && (empty($material['course_published']) || empty($material['lesson_published'])))) {
            http_response_code(404);
            exit('Learning material not found.');
        }

        $storageName = (string)$material['storage_name'];
        if (!preg_match('/^[a-f0-9]{64}\.[a-z0-9]{1,12}$/', $storageName)) {
            http_response_code(404);
            exit('Learning material not found.');
        }
        $root = realpath(BASE_PATH . '/storage/elearning');
        $path = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . $storageName);
        if ($root === false || $path === false || dirname($path) !== $root || !is_file($path) || !is_readable($path)) {
            http_response_code(404);
            exit('Learning material file not found.');
        }

        $size = filesize($path);
        if ($size === false || $size < 1) {
            http_response_code(404);
            exit('Learning material file not found.');
        }
        $start = 0;
        $end = $size - 1;
        $status = 200;
        $rangeHeader = trim((string)($_SERVER['HTTP_RANGE'] ?? ''));
        if ($rangeHeader !== '') {
            if (!preg_match('/^bytes=(\d*)-(\d*)$/', $rangeHeader, $range)) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            if ($range[1] === '') {
                $suffix = (int)$range[2];
                if ($suffix < 1) $suffix = 1;
                $start = max(0, $size - $suffix);
            } else {
                $start = (int)$range[1];
                if ($range[2] !== '') $end = (int)$range[2];
            }
            if ($start >= $size || $end < $start) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            $end = min($end, $size - 1);
            $status = 206;
        }

        $inline = in_array((string)$material['media_type'], ['video','audio','image'], true)
            || (string)$material['mime_type'] === 'application/pdf';
        if ((string)$this->input('download', '') === '1') $inline = false;
        $displayName = (string)$material['display_name'];
        if (!preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#i', (string)$material['mime_type'])) {
            http_response_code(404);
            exit('Learning material not found.');
        }
        $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $displayName) ?: ('learning-material.' . $material['file_extension']);
        while (ob_get_level() > 0) ob_end_clean();
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        ignore_user_abort(true);
        set_time_limit(0);
        http_response_code($status);
        header('Content-Type: ' . $material['mime_type']);
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . addcslashes($fallbackName, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($displayName));
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Length: ' . ($end - $start + 1));
        header('X-Accel-Buffering: no');
        if ($status === 206) header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            http_response_code(404);
            exit;
        }
        fseek($handle, $start);
        $remaining = $end - $start + 1;
        while ($remaining > 0 && !feof($handle)) {
            $chunk = fread($handle, min(65536, $remaining));
            if ($chunk === false || $chunk === '') break;
            echo $chunk;
            $remaining -= strlen($chunk);
            flush();
        }
        fclose($handle);
        exit;
    }

    public function removeMaterial(): void
    {
        $user = $this->auth->getCurrentUser();
        $id = (int)$this->input('id', 0);
        $material = $this->elearning->material($id);
        $teacherId = $this->teacherId($user);
        $manageAll = $this->permissions->can('elearning.manage_all');
        $course = $material ? $this->elearning->courseForUser((int)$material['course_id'],$user,$teacherId,$manageAll,true) : null;
        if (!$material || !$course || !$this->mayManageCourse($course,$teacherId,$manageAll)) {
            http_response_code(403);
            exit('Access denied');
        }
        try {
            $this->elearning->removeMaterial($id,(int)$user['id']);
            $this->flash('success','Material removed from learner access.');
        } catch (Throwable $exception) {
            error_log('eLearning material removal failed: ' . $exception->getMessage());
            $this->flash('error','The material could not be removed. Please try again.');
        }
        $this->redirect('/elearning/courses/' . (int)$material['course_id']);
    }

    private function allowedMaterialTypes(): array
    {
        return [
            'pdf'=>['type'=>'document','mimes'=>['application/pdf']],
            'doc'=>['type'=>'document','mimes'=>['application/msword','application/x-ole-storage']],
            'docx'=>['type'=>'document','mimes'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip']],
            'ppt'=>['type'=>'document','mimes'=>['application/vnd.ms-powerpoint','application/x-ole-storage']],
            'pptx'=>['type'=>'document','mimes'=>['application/vnd.openxmlformats-officedocument.presentationml.presentation','application/zip']],
            'xls'=>['type'=>'document','mimes'=>['application/vnd.ms-excel','application/x-ole-storage']],
            'xlsx'=>['type'=>'document','mimes'=>['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/zip']],
            'txt'=>['type'=>'document','mimes'=>['text/plain']],
            'rtf'=>['type'=>'document','mimes'=>['application/rtf','text/rtf','text/plain']],
            'jpg'=>['type'=>'image','mimes'=>['image/jpeg']],
            'jpeg'=>['type'=>'image','mimes'=>['image/jpeg']],
            'png'=>['type'=>'image','mimes'=>['image/png']],
            'webp'=>['type'=>'image','mimes'=>['image/webp']],
            'gif'=>['type'=>'image','mimes'=>['image/gif']],
            'mp3'=>['type'=>'audio','mimes'=>['audio/mpeg']],
            'm4a'=>['type'=>'audio','mimes'=>['audio/mp4','audio/x-m4a','video/mp4']],
            'wav'=>['type'=>'audio','mimes'=>['audio/wav','audio/x-wav','audio/vnd.wave']],
            'ogg'=>['type'=>'audio','mimes'=>['audio/ogg','application/ogg']],
            'opus'=>['type'=>'audio','mimes'=>['audio/ogg','audio/opus']],
            'aac'=>['type'=>'audio','mimes'=>['audio/aac','audio/x-aac']],
            'mp4'=>['type'=>'video','mimes'=>['video/mp4']],
            'webm'=>['type'=>'video','mimes'=>['video/webm']],
            'mov'=>['type'=>'video','mimes'=>['video/quicktime']],
            'm4v'=>['type'=>'video','mimes'=>['video/x-m4v','video/mp4']],
            'ogv'=>['type'=>'video','mimes'=>['video/ogg','video/ogv']],
            'mkv'=>['type'=>'video','mimes'=>['video/x-matroska']],
            'avi'=>['type'=>'video','mimes'=>['video/x-msvideo','video/avi','video/msvideo']],
        ];
    }

    private function teacherId(array $user): ?int
    {
        $row = $this->db->queryOne('SELECT id FROM teachers WHERE user_id=? AND is_active=1 AND deleted_at IS NULL LIMIT 1',[(int)$user['id']]);
        return $row ? (int)$row['id'] : null;
    }

    private function isManager(array $user): bool
    {
        return $this->permissions->can('elearning.manage') || $this->permissions->can('elearning.manage_all');
    }

    private function isStudent(array $user): bool
    {
        return strtolower(trim((string)($user['role_name'] ?? ''))) === 'student';
    }

    private function studentIdForUser(array $user): ?int
    {
        $row = $this->db->queryOne(
            'SELECT id FROM students WHERE portal_user_id=? AND status=\'Active\' AND is_active=1 AND deleted_at IS NULL LIMIT 1',
            [(int)$user['id']]
        );
        return $row ? (int)$row['id'] : null;
    }

    private function mayManageCourse(array $course, ?int $teacherId, bool $manageAll): bool
    {
        if ($manageAll) return true;
        return $this->permissions->can('elearning.manage') && $teacherId !== null
            && $this->elearning->teacherCanManageCourse((int)$course['id'],$teacherId);
    }

    private function flash(string $type,string $text): void
    {
        $_SESSION['elearning_flash']=['type'=>$type,'text'=>$text];
    }

    private function takeFlash(): ?array
    {
        $flash=$_SESSION['elearning_flash'] ?? null;
        unset($_SESSION['elearning_flash']);
        return is_array($flash)?$flash:null;
    }

    private function denied(): string
    {
        http_response_code(403);
        return 'You do not have permission to access eLearning.';
    }

    private function notFound(): string
    {
        http_response_code(404);
        return 'Course not found.';
    }

    private function denyExamTake(): never
    {
        http_response_code(403);
        exit('Only an enrolled student can take this online exam.');
    }
}
