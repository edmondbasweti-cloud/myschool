<?php
declare(strict_types=1);
namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Services\PermissionService;
use E2060\Core\Database;

class DisciplineController extends Controller
{
    public function __construct(private AuthService $auth, private Database $db, private PermissionService $permissions) {}

    public function index(): string
    {
        $user   = $this->auth->getCurrentUser();
        $search = trim($_GET['search'] ?? '');
        $status = $_GET['status'] ?? '';
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $where = ['1=1'];
        $params = [];
        $teacher = $this->assignedTeacherId($user);
        $summaryWhere = '1=1';
        $summaryParams = [];
        if ($teacher !== null) {
            $summaryWhere .= " AND EXISTS (SELECT 1 FROM classes scoped_class
                             WHERE scoped_class.teacher_id=? AND scoped_class.grade_id=s.grade_id AND scoped_class.stream_id=s.stream_id)";
            $summaryParams[] = $teacher;
        }
        $summary = $this->db->queryOne(
            "SELECT COUNT(*) AS total_cases,COUNT(DISTINCT dc.student_id) AS students,
                    SUM(dc.status='Reported') AS reported,SUM(dc.status='Under Review') AS under_review,
                    SUM(dc.status='Resolved') AS resolved,SUM(dc.status='Closed') AS closed
             FROM discipline_cases dc JOIN students s ON s.id=dc.student_id WHERE $summaryWhere",
            $summaryParams
        ) ?? ['total_cases'=>0,'students'=>0,'reported'=>0,'under_review'=>0,'resolved'=>0,'closed'=>0];
        if ($teacher !== null) {
            $where[] = "EXISTS (SELECT 1 FROM classes c
                         WHERE c.teacher_id=? AND c.grade_id=s.grade_id AND c.stream_id=s.stream_id)";
            $params[] = $teacher;
        }
        if ($search) { $where[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
        if ($status) { $where[] = "dc.status=?"; $params[] = $status; }
        $w = implode(' AND ', $where);

        $total = (int)($this->db->queryOne("SELECT COUNT(*) c FROM discipline_cases dc JOIN students s ON s.id=dc.student_id WHERE $w", $params)['c'] ?? 0);
        $cases = $this->db->query(
            "SELECT dc.*, s.first_name, s.last_name, s.admission_number,
                    CONCAT(g.name,' ',st.name) AS class_name
             FROM discipline_cases dc
             JOIN students s ON s.id=dc.student_id
             LEFT JOIN streams st ON st.id=s.stream_id
             LEFT JOIN grades g ON g.id=s.grade_id
             WHERE $w ORDER BY dc.case_date DESC LIMIT $limit OFFSET $offset", $params
        );
        $totalPages = (int)ceil($total / $limit);
        $printMode = (string)($_GET['print'] ?? '') === '1';
        $printCases = $printMode ? $this->db->query(
            "SELECT dc.*,s.first_name,s.last_name,s.admission_number,CONCAT(g.name,' ',st.name) AS class_name
             FROM discipline_cases dc JOIN students s ON s.id=dc.student_id
             LEFT JOIN streams st ON st.id=s.stream_id LEFT JOIN grades g ON g.id=s.grade_id
             WHERE $w ORDER BY dc.case_date DESC,dc.id DESC LIMIT 2000", $params
        ) : [];
        $canManage = $this->permissions->can('discipline.manage');
        return $this->view('discipline/index', compact('user','cases','search','status','page','total','totalPages','printMode','printCases','canManage','summary'));
    }

    public function studentReport(): string
    {
        $user = $this->auth->getCurrentUser();
        $studentId = max(0, (int)$this->input('id', 0));
        $teacherId = $this->assignedTeacherId($user);
        $studentSql = "SELECT s.id,s.first_name,s.last_name,s.admission_number,s.gender,s.date_of_birth,
                              CONCAT(g.name,' ',st.name) AS class_name
                       FROM students s LEFT JOIN grades g ON g.id=s.grade_id LEFT JOIN streams st ON st.id=s.stream_id
                       WHERE s.id=? AND s.deleted_at IS NULL";
        $studentParams = [$studentId];
        if ($teacherId !== null) {
            $studentSql .= ' AND EXISTS (SELECT 1 FROM classes c WHERE c.teacher_id=? AND c.grade_id=s.grade_id AND c.stream_id=s.stream_id)';
            $studentParams[] = $teacherId;
        }
        $student = $this->db->queryOne($studentSql, $studentParams);
        if (!$student) { http_response_code(404); return $this->view('errors/404', ['title'=>'Student Not Found']); }
        $cases = $this->db->query('SELECT * FROM discipline_cases WHERE student_id=? ORDER BY case_date DESC,id DESC', [$studentId]);
        $summary = ['total'=>count($cases),'Reported'=>0,'Under Review'=>0,'Resolved'=>0,'Closed'=>0];
        foreach ($cases as $case) if (isset($summary[$case['status']])) $summary[$case['status']]++;
        $canManage = $this->permissions->can('discipline.manage');
        return $this->view('discipline/student-report', compact('user','student','cases','summary','canManage'));
    }

    public function showCase(): string
    {
        $user = $this->auth->getCurrentUser();
        $case = $this->accessibleCase((int)$this->input('id', 0));
        if (!$case) { http_response_code(404); return $this->view('errors/404', ['title'=>'Discipline Case Not Found']); }
        return $this->view('discipline/show', ['user'=>$user,'case'=>$case,'canManage'=>$this->permissions->can('discipline.manage'),'title'=>'Discipline Case']);
    }

    public function edit(): string
    {
        if (!$this->permissions->can('discipline.manage')) { http_response_code(403); return 'You are not authorized to edit discipline cases.'; }
        $user = $this->auth->getCurrentUser();
        $case = $this->accessibleCase((int)$this->input('id', 0));
        if (!$case) { http_response_code(404); return $this->view('errors/404', ['title'=>'Discipline Case Not Found']); }
        return $this->view('discipline/edit', ['user'=>$user,'case'=>$case,'title'=>'Edit Discipline Case']);
    }

    public function update(): void
    {
        if (!$this->permissions->can('discipline.manage')) { http_response_code(403); exit('You are not authorized to edit discipline cases.'); }
        $id = max(0, (int)$this->input('id', 0));
        $case = $this->accessibleCase($id);
        if (!$case) { http_response_code(404); exit('Discipline case not found or not accessible.'); }
        $caseDate = trim((string)($_POST['case_date'] ?? ''));
        $caseType = trim((string)($_POST['case_type'] ?? ''));
        $severity = (string)($_POST['severity'] ?? '');
        $description = trim((string)($_POST['description'] ?? ''));
        $actionTaken = trim((string)($_POST['action_taken'] ?? ''));
        $status = (string)($_POST['status'] ?? '');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $caseDate);
        if (!$date || $date->format('Y-m-d') !== $caseDate || $caseType === '' || mb_strlen($caseType) > 100
            || $description === '' || mb_strlen($description) > 10000 || mb_strlen($actionTaken) > 100
            || !in_array($severity, ['Low','Moderate','High','Critical'], true)
            || !in_array($status, ['Reported','Under Review','Resolved','Closed'], true)) {
            $_SESSION['error'] = 'Check the incident date, type, severity, description, action, and status.';
            $this->redirect('/discipline/' . $id . '/edit');
        }
        $this->db->execute('UPDATE discipline_cases SET case_date=?,case_type=?,severity=?,description=?,action_taken=?,status=? WHERE id=?',
            [$caseDate,$caseType,$severity,$description,$actionTaken !== '' ? $actionTaken : null,$status,$id]);
        $_SESSION['success_message'] = 'Discipline case updated.';
        $this->redirect('/discipline/' . $id);
    }

    public function create(): string
    {
        if (!$this->permissions->can('discipline.manage')) { http_response_code(403); return 'You are not authorized to create discipline cases.'; }
        $user     = $this->auth->getCurrentUser();
        $teacher = $this->assignedTeacherId($user);
        $scope = '';
        $params = [];
        if ($teacher !== null) {
            if ($teacher < 1) {
                $students = [];
                return $this->view('discipline/create', compact('user','students'));
            }
            // Class rosters come from students' current grade and stream; class_enrollments
            // is optional in this application and cannot be used as the sole roster source.
            $scope = ' AND EXISTS (SELECT 1 FROM classes c
                WHERE c.teacher_id=? AND c.grade_id=s.grade_id AND c.stream_id=s.stream_id)';
            $params[] = $teacher;
        }
        $students = $this->db->query(
            "SELECT DISTINCT s.id,CONCAT(s.first_name,' ',s.last_name,' (',s.admission_number,')') AS label
             FROM students s WHERE s.deleted_at IS NULL AND s.status='Active'
             $scope ORDER BY s.first_name,s.last_name,s.admission_number",
            $params
        );
        return $this->view('discipline/create', compact('user','students'));
    }

    public function store(): void
    {
        $user = $this->auth->getCurrentUser();
        $studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
        $teacherId = $this->assignedTeacherId($user);
        if (!$studentId || ($teacherId !== null && ($teacherId < 1 || !$this->db->queryOne(
            "SELECT s.id FROM students s JOIN classes c ON c.grade_id=s.grade_id AND c.stream_id=s.stream_id
             WHERE s.id=? AND c.teacher_id=? AND s.status='Active' AND s.deleted_at IS NULL LIMIT 1", [$studentId,$teacherId]
        )))) { http_response_code(403); exit('You can only record discipline for students in your assigned classes.'); }
        $caseDate = (string)($_POST['case_date'] ?? '');
        $caseType = trim((string)($_POST['case_type'] ?? ''));
        $severity = (string)($_POST['severity'] ?? '');
        $description = trim((string)($_POST['description'] ?? ''));
        $status = (string)($_POST['status'] ?? 'Reported');
        $parsedCaseDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $caseDate);
        $actionTaken = trim((string)($_POST['action_taken'] ?? ''));
        if (!$parsedCaseDate || $parsedCaseDate->format('Y-m-d') !== $caseDate || $caseType === '' || mb_strlen($caseType)>100
            || $description === '' || mb_strlen($description)>10000 || mb_strlen($actionTaken)>100
            || !in_array($severity, ['Low','Moderate','High','Critical'], true)
            || !in_array($status, ['Reported','Under Review','Resolved','Closed'], true)) {
            http_response_code(422); exit('Complete the discipline details with a valid date and status.');
        }
        $this->db->execute(
            "INSERT INTO discipline_cases (student_id,case_date,case_type,severity,description,action_taken,status,reported_by)
             VALUES (?,?,?,?,?,?,?,?)",
            [$studentId,$caseDate,$caseType,$severity,$description,$actionTaken !== '' ? $actionTaken : null,$status,$user['id'] ?? null]
        );
        $_SESSION['success_message'] = 'Discipline case recorded.';
        $this->redirect('/discipline');
    }

    private function accessibleCase(int $id): ?array
    {
        if ($id < 1) return null;
        $user = $this->auth->getCurrentUser();
        $teacherId = $this->assignedTeacherId($user);
        $sql = "SELECT dc.*,s.first_name,s.last_name,s.admission_number,CONCAT(g.name,' ',st.name) AS class_name,
                       CONCAT(u.first_name,' ',u.last_name) AS reporter_name
                FROM discipline_cases dc JOIN students s ON s.id=dc.student_id
                LEFT JOIN grades g ON g.id=s.grade_id LEFT JOIN streams st ON st.id=s.stream_id
                LEFT JOIN users u ON u.id=dc.reported_by WHERE dc.id=? AND s.deleted_at IS NULL";
        $params = [$id];
        if ($teacherId !== null) {
            if ($teacherId < 1) return null;
            $sql .= ' AND EXISTS (SELECT 1 FROM classes c WHERE c.teacher_id=? AND c.grade_id=s.grade_id AND c.stream_id=s.stream_id)';
            $params[] = $teacherId;
        }
        return $this->db->queryOne($sql, $params);
    }

    private function assignedTeacherId(?array $user): ?int
    {
        if (strtolower((string)($user['role_name'] ?? '')) !== 'teacher') return null;
        $row = $this->db->queryOne('SELECT id FROM teachers WHERE user_id=? AND is_active=1 AND deleted_at IS NULL', [(int)$user['id']]);
        return $row ? (int)$row['id'] : 0;
    }
}
