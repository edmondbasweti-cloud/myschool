<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Repositories\{ClassRepository, TeacherRepository, SubjectRepository, StudentRepository};
use E2060\Services\AuthService;

class ClassController extends Controller
{
    private const CBC_GRADE_LEVELS = [
        'Play Group' => 1,
        'PP1' => 2,
        'PP2' => 3,
        'Grade 1' => 4,
        'Grade 2' => 5,
        'Grade 3' => 6,
        'Grade 4' => 7,
        'Grade 5' => 8,
        'Grade 6' => 9,
        'Grade 7' => 10,
        'Grade 8' => 11,
        'Grade 9' => 12,
    ];

    public function __construct(
        private ClassRepository $classRepo,
        private TeacherRepository $teacherRepo,
        private SubjectRepository $subjectRepo,
        private StudentRepository $studentRepo,
        private AuthService $auth
    ) {
    }

    /**
     * Display list of classes
     */
    public function index(): string
    {
        $classDirectory = $this->classRepo->getClassDirectory();
        return $this->renderPage('classes/directory', [
            'classDirectory' => $classDirectory,
            'title' => 'Grades, Streams and Class Teachers',
        ]);
    }

    /** View each teacher's class and subject assignments for an academic year. */
    public function teachersAndClasses(): string
    {
        $yearInput = trim((string)$this->input('year', date('Y')));
        $academicYear = preg_match('/^\d{4}$/', $yearInput) ? $yearInput : date('Y');
        $assignments = $this->classRepo->teacherClassAssignments($academicYear);
        $teachers = [];
        foreach ($assignments as $assignment) {
            $teacherId = (int)$assignment['teacher_id'];
            if (!isset($teachers[$teacherId])) {
                $teachers[$teacherId] = [
                    'id' => $teacherId,
                    'name' => trim($assignment['first_name'] . ' ' . $assignment['last_name']),
                    'email' => $assignment['email'],
                    'classes' => [],
                    'class_keys' => [],
                ];
            }
            $classKey = (string)$assignment['grade_name'] . '|' . (string)$assignment['stream_name'];
            if (!isset($teachers[$teacherId]['class_keys'][$classKey])) {
                $teachers[$teacherId]['class_keys'][$classKey] = [
                    'grade_name' => $assignment['grade_name'],
                    'stream_name' => $assignment['stream_name'],
                    'subjects' => [],
                ];
            }
            $teachers[$teacherId]['class_keys'][$classKey]['subjects'][] = [
                'name' => $assignment['subject_name'],
                'code' => $assignment['subject_code'],
            ];
        }
        foreach ($teachers as &$teacher) {
            $teacher['classes'] = array_values($teacher['class_keys']);
            unset($teacher['class_keys']);
        }
        unset($teacher);
        return $this->renderPage('classes/teachers', [
            'teachers' => array_values($teachers),
            'academicYear' => $academicYear,
            'title' => 'Teachers and Classes',
        ]);
    }

    /** Show a printable roster for one grade stream. */
    public function streamStudents(): string
    {
        $stream = $this->classRepo->findActiveStream((int)$this->input('id', 0));
        if (!$stream) {
            return $this->renderPage('errors/404', ['title' => 'Stream Not Found']);
        }

        $students = $this->studentRepo->getActiveStudentsInStream((int)$stream['grade_id'], (int)$stream['stream_id']);
        return $this->renderPage('classes/stream-students', [
            'stream' => $stream,
            'students' => $students,
            'title' => $stream['grade_name'] . ' ' . $stream['stream_name'] . ' Student List',
        ]);
    }

    /**
     * Show create class form
     */
    public function create(): string
    {
        $teachers = $this->teacherRepo->all();
        $subjects = $this->subjectRepo->all();
        $grades   = $this->classRepo->getGrades();
        $streams  = $this->classRepo->getStreams();
        $existingGradeNames = array_fill_keys(array_map(
            static fn(array $grade): string => strtolower(trim((string)$grade['name'])),
            $grades
        ), true);
        $gradeOptions = [];
        foreach (self::CBC_GRADE_LEVELS as $name => $level) {
            if (!isset($existingGradeNames[strtolower($name)])) {
                $gradeOptions[] = ['name' => $name, 'level' => $level];
            }
        }

        return $this->renderPage('classes/create', [
            'teachers' => $teachers,
            'subjects' => $subjects,
            'grades'   => $grades,
            'streams'  => $streams,
            'gradeOptions' => $gradeOptions,
            'selectedGradeId' => max(0, (int)$this->input('grade_id', 0)),
            'title'    => 'Create Class',
        ]);
    }

    /** Create a grade and its first stream without leaving class setup. */
    public function storeGrade(): void
    {
        $name = trim((string)$this->input('name', ''));
        $level = filter_var($this->input('level'), FILTER_VALIDATE_INT);
        $streamName = trim((string)$this->input('stream_name', ''));
        $capacity = filter_var($this->input('capacity', 50), FILTER_VALIDATE_INT);
        $expectedLevel = self::CBC_GRADE_LEVELS[$name] ?? null;
        if ($expectedLevel === null || $level === false || $level !== $expectedLevel
            || $streamName === '' || strlen($streamName) > 50 || $capacity === false || $capacity < 1 || $capacity > 200) {
            $_SESSION['error'] = 'Choose a CBC grade with its matching level, first stream name, and capacity from 1 to 200.';
            $this->redirect('/classes/create');
        }

        try {
            $gradeId = $this->classRepo->createGradeWithFirstStream($name, $level, $streamName, $capacity);
        } catch (\PDOException $e) {
            if ((string)$e->getCode() !== '23000') throw $e;
            $_SESSION['error'] = 'A grade with that name already exists. Choose it from the Grade list instead.';
            $this->redirect('/classes/create');
        }
        $_SESSION['success'] = $name . ' and its ' . $streamName . ' stream are ready. Complete the class details below.';
        $this->redirect('/classes/create?grade_id=' . $gradeId);
    }

    /**
     * Manage grade streams
     */
    public function streams(): string
    {
        return $this->renderPage('classes/streams', [
            'grades' => $this->classRepo->getGrades(),
            'streams' => $this->classRepo->getStreams(),
            'title' => 'Manage Streams',
        ]);
    }

    /**
     * Create a stream under a grade
     */
    public function storeStream(): void
    {
        $gradeId = (int)$this->input('grade_id');
        $name = trim((string)$this->input('name', ''));
        $capacity = (int)$this->input('capacity', 50);
        $gradeIds = array_map('intval', array_column($this->classRepo->getGrades(), 'id'));

        if (!in_array($gradeId, $gradeIds, true) || $name === '' || $capacity < 1) {
            $_SESSION['error'] = 'Choose a grade, enter a stream name, and provide a capacity greater than zero.';
            $this->redirect('/classes/streams');
        }

        try {
            $this->classRepo->createStream($gradeId, $name, $capacity);
            $_SESSION['success'] = 'Stream added successfully.';
        } catch (\PDOException $e) {
            if ((string)$e->getCode() !== '23000') {
                throw $e;
            }

            $_SESSION['error'] = 'A stream with this name already exists under the selected grade.';
        }

        $this->redirect('/classes/streams');
    }

    /**
     * Store new class
     */
    public function store(): void
    {
        try {
            $subjectId  = (int)$this->input('subject_id');
            $teacherId  = (int)$this->input('teacher_id');
            $gradeId    = (int)$this->input('grade_id');
            $streamId   = (int)$this->input('stream_id');

            if (!$subjectId || !$teacherId || !$gradeId || !$streamId) {
                $_SESSION['error'] = 'Subject, Teacher, Grade and Stream are all required.';
                $this->redirect('/classes/create');
                return;
            }

            $data = [
                'subject_id'    => $subjectId,
                'teacher_id'    => $teacherId,
                'grade_id'      => $gradeId,
                'stream_id'     => $streamId,
                'academic_year' => $this->input('academic_year') ?? date('Y'),
                'class_code'    => $this->input('class_code'),
                'room_number'   => $this->input('room_number'),
                'capacity'      => (int)($this->input('capacity') ?? 50),
            ];

            $id = $this->classRepo->create($data);
            $this->redirect("/classes/{$id}");
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Show class details
     */
    public function show(): string
    {
        $id = (int)$this->input('id');
        $class = $this->classRepo->find($id);
        
        if (!$class) {
            return $this->renderPage('errors/404', ['title' => 'Class Not Found']);
        }

        $enrollments = $this->classRepo->getEnrollments($id);

        return $this->renderPage('classes/show', [
            'class' => $class,
            'enrollments' => $enrollments,
            'title' => $class['class_code'] ?? 'Class Details',
        ]);
    }

    /**
     * Show edit class form
     */
    public function edit(): string
    {
        $id = (int)$this->input('id');
        $class = $this->classRepo->find($id);
        
        if (!$class) {
            return $this->renderPage('errors/404', ['title' => 'Class Not Found']);
        }

        $teachers = $this->teacherRepo->all();
        $subjects = $this->subjectRepo->all();

        return $this->renderPage('classes/edit', [
            'class' => $class,
            'teachers' => $teachers,
            'subjects' => $subjects,
            'title' => 'Edit Class',
        ]);
    }

    /**
     * Update class
     */
    public function update(): void
    {
        try {
            $id = (int)$this->input('id');
            $class = $this->classRepo->find($id);
            
            if (!$class) {
                $this->json(['error' => 'Class not found'], 404);
                return;
            }

            $data = [
                'room_number' => $this->input('room_number'),
                'capacity' => (int)($this->input('capacity') ?? 50),
            ];

            $this->classRepo->update($id, $data);
            
            $this->redirect("/classes/{$id}");
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Delete class
     */
    public function delete(): void
    {
        try {
            $id = (int)$this->input('id');
            
            $this->classRepo->delete($id);
            
            $this->redirect('/classes');
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Enroll students in class
     */
    public function enrollStudents(): void
    {
        try {
            $classId = (int)$this->input('class_id');
            $studentIds = $this->input('student_ids');
            
            if (!is_array($studentIds)) {
                $studentIds = [$studentIds];
            }

            $results = [];
            foreach ($studentIds as $studentId) {
                try {
                    $this->classRepo->enrollStudent($classId, (int)$studentId);
                    $results[] = ['student_id' => $studentId, 'status' => 'enrolled'];
                } catch (\Exception $e) {
                    $results[] = ['student_id' => $studentId, 'status' => 'failed', 'error' => $e->getMessage()];
                }
            }
            
            $this->json(['results' => $results]);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Remove student from class
     */
    public function dropStudent(): void
    {
        try {
            $classId = (int)$this->input('class_id');
            $studentId = (int)$this->input('student_id');
            
            $this->classRepo->dropStudent($classId, $studentId);
            
            $this->json(['status' => 'success']);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Get class enrollments
     */
    public function getEnrollments(): void
    {
        $classId = (int)$this->input('class_id');
        
        $enrollments = $this->classRepo->getEnrollments($classId);
        
        $this->json(['enrollments' => $enrollments]);
    }

    /**
     * Show enrollment form
     */
    public function showEnrollForm(): string
    {
        $classId = (int)$this->input('id');
        $class = $this->classRepo->find($classId);
        
        if (!$class) {
            return $this->renderPage('errors/404', ['title' => 'Class Not Found']);
        }

        // Only offer active, unenrolled students from this class's grade and stream.
        $availableStudents = $this->studentRepo->getEligibleForClass($classId);

        return $this->renderPage('classes/enroll', [
            'class' => $class,
            'available_students' => $availableStudents,
            'title' => 'Enroll Students',
        ]);
    }

    private function renderPage(string $view, array $data = []): string
    {
        $data['user'] = $this->auth->getCurrentUser();
        return $this->view($view, $data);
    }
}
