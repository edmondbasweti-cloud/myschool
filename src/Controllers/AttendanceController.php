<?php
declare(strict_types=1);
namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Services\PermissionService;
use E2060\Core\Database;

class AttendanceController extends Controller
{
    public function __construct(private AuthService $auth, private Database $db, private PermissionService $permissions) {}

    public function index(): string
    {
        $user    = $this->auth->getCurrentUser();
        $date = (string)($_GET['date'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !\DateTimeImmutable::createFromFormat('!Y-m-d', $date)) $date = date('Y-m-d');
        $teacherId = null;
        if (strtolower((string)($user['role_name'] ?? '')) === 'teacher') {
            $teacherId = (int)($this->db->queryOne('SELECT id FROM teachers WHERE user_id=? AND is_active=1 AND deleted_at IS NULL', [(int)$user['id']])['id'] ?? 0);
        }
        // Attendance is homeroom based (grade + stream), not subject based.
        $sql = 'SELECT MIN(c.id) AS id,DATE(MIN(c.created_at)) AS start_date,CONCAT(g.name," ",st.name) AS label FROM classes c
                JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id';
        $params = [];
        if ($teacherId !== null) {
            $sql .= ' WHERE EXISTS (SELECT 1 FROM classes assigned WHERE assigned.grade_id=c.grade_id AND assigned.stream_id=c.stream_id AND assigned.teacher_id=?)';
            $params[] = $teacherId;
        }
        $sql .= ' GROUP BY c.grade_id,c.stream_id,g.name,st.name ORDER BY g.level,st.name';
        $classes = $this->db->query($sql, $params);
        $requestedClassId = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
        $classId = in_array($requestedClassId, array_map(static fn(array $class): int => (int)$class['id'], $classes), true)
            ? $requestedClassId : (int)($classes[0]['id'] ?? 0);
        $classLabel = '';
        $classStartDate = date('Y-m-d');
        foreach ($classes as $class) {
            if ((int)$class['id'] === $classId) {
                $classLabel = (string)$class['label'];
                $classStartDate = (string)($class['start_date'] ?? $classStartDate);
                break;
            }
        }
        $students = $classId ? $this->db->query(
            "SELECT s.id, s.first_name, s.last_name, s.admission_number,
                    a.status AS att_status,a.remarks AS att_remarks
             FROM classes c JOIN students s ON s.grade_id=c.grade_id AND s.stream_id=c.stream_id
             LEFT JOIN attendance a ON a.student_id=s.id AND a.attendance_date=?
                AND a.class_id IN (SELECT ac.id FROM classes ac WHERE ac.grade_id=c.grade_id AND ac.stream_id=c.stream_id)
                AND a.id=(SELECT MAX(a2.id) FROM attendance a2 JOIN classes ac2 ON ac2.id=a2.class_id
                          WHERE a2.student_id=s.id AND a2.attendance_date=? AND ac2.grade_id=c.grade_id AND ac2.stream_id=c.stream_id)
             WHERE c.id=? AND s.deleted_at IS NULL AND s.status='Active' AND s.is_active=1
             ORDER BY s.first_name,s.last_name", [$date, $date, $classId]
        ) : [];
        $summary = $classId ? $this->db->queryOne(
            "SELECT COUNT(a.id) total,
                    SUM(a.status='Present') present,
                    SUM(a.status='Absent') absent,
                    SUM(a.status='Late') late
             FROM attendance a JOIN classes ac ON ac.id=a.class_id
             WHERE a.attendance_date=? AND ac.grade_id=(SELECT grade_id FROM classes WHERE id=?)
               AND ac.stream_id=(SELECT stream_id FROM classes WHERE id=?)
               AND a.id=(SELECT MAX(a2.id) FROM attendance a2 JOIN classes ac2 ON ac2.id=a2.class_id
                         WHERE a2.student_id=a.student_id AND a2.attendance_date=a.attendance_date
                           AND ac2.grade_id=ac.grade_id AND ac2.stream_id=ac.stream_id)", [$date, $classId, $classId]
        ) : null;
        $history = $classId ? $this->db->query(
            "SELECT a.attendance_date, COUNT(a.id) AS recorded,
                    SUM(a.status='Present') AS present, SUM(a.status='Absent') AS absent,
                    SUM(a.status='Late') AS late, SUM(a.status='Excused') AS excused
             FROM attendance a JOIN classes ac ON ac.id=a.class_id
             WHERE ac.grade_id=(SELECT grade_id FROM classes WHERE id=?)
               AND ac.stream_id=(SELECT stream_id FROM classes WHERE id=?)
               AND a.id=(SELECT MAX(a2.id) FROM attendance a2 JOIN classes ac2 ON ac2.id=a2.class_id
                         WHERE a2.student_id=a.student_id AND a2.attendance_date=a.attendance_date
                           AND ac2.grade_id=ac.grade_id AND ac2.stream_id=ac.stream_id)
             GROUP BY a.attendance_date ORDER BY a.attendance_date DESC LIMIT 60", [$classId, $classId]
        ) : [];
        $attendanceDateStatus = null;
        if ($classId) {
            $selectedDay = new \DateTimeImmutable($date);
            $hasRecords = (int)($summary['total'] ?? 0) > 0;
            if ($date < $classStartDate) {
                $attendanceDateStatus = 'Not scheduled';
            } elseif ($hasRecords) {
                $attendanceDateStatus = 'Recorded';
            } elseif ((int)$selectedDay->format('N') > 5) {
                $attendanceDateStatus = 'Weekend';
            } elseif ($date > date('Y-m-d')) {
                $attendanceDateStatus = 'Upcoming';
            } else {
                $attendanceDateStatus = 'Missed';
            }

            $historyByDate = [];
            foreach ($history as $day) {
                $historyByDate[$day['attendance_date']] = $day;
            }
            $weekdayHistory = [];
            $historyDate = new \DateTimeImmutable(date('Y-m-d'));
            while (count($weekdayHistory) < 60 && $historyDate->format('Y-m-d') >= $classStartDate) {
                $historyDateKey = $historyDate->format('Y-m-d');
                if ((int)$historyDate->format('N') <= 5) {
                    $day = $historyByDate[$historyDateKey] ?? [];
                    $weekdayHistory[] = [
                        'attendance_date' => $historyDateKey,
                        'recorded' => (int)($day['recorded'] ?? 0),
                        'present' => (int)($day['present'] ?? 0),
                        'absent' => (int)($day['absent'] ?? 0),
                        'late' => (int)($day['late'] ?? 0),
                        'day_status' => $day ? 'Recorded' : 'Missed',
                    ];
                }
                $historyDate = $historyDate->modify('-1 day');
            }
            $history = $weekdayHistory;
        }
        $printMode = (string)($_GET['print'] ?? '') === '1';
        $printRows = ($printMode && $classId) ? $this->db->query(
            "SELECT s.first_name,s.last_name,s.admission_number,COALESCE(a.status,'Not recorded') AS status,a.remarks
             FROM classes c JOIN students s ON s.grade_id=c.grade_id AND s.stream_id=c.stream_id
             LEFT JOIN attendance a ON a.student_id=s.id AND a.attendance_date=?
                AND a.class_id IN (SELECT ac.id FROM classes ac WHERE ac.grade_id=c.grade_id AND ac.stream_id=c.stream_id)
                AND a.id=(SELECT MAX(a2.id) FROM attendance a2 JOIN classes ac2 ON ac2.id=a2.class_id
                          WHERE a2.student_id=s.id AND a2.attendance_date=? AND ac2.grade_id=c.grade_id AND ac2.stream_id=c.stream_id)
             WHERE c.id=? AND s.deleted_at IS NULL AND s.status='Active' AND s.is_active=1
             ORDER BY s.first_name,s.last_name", [$date, $date, $classId]
        ) : [];
        $studentSearch = trim((string)($_GET['student_search'] ?? ''));
        $studentMatches = [];
        if ($studentSearch !== '') {
            $searchSql = "SELECT DISTINCT s.id,s.first_name,s.last_name,s.admission_number,g.name AS grade_name,st.name AS stream_name
                          FROM students s LEFT JOIN grades g ON g.id=s.grade_id LEFT JOIN streams st ON st.id=s.stream_id
                          WHERE s.deleted_at IS NULL AND s.status='Active' AND s.is_active=1
                          AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ?)";
            $searchParams = ["%{$studentSearch}%", "%{$studentSearch}%", "%{$studentSearch}%"];
            if ($teacherId !== null) {
                $searchSql .= ' AND EXISTS (SELECT 1 FROM classes tc WHERE tc.teacher_id=? AND tc.grade_id=s.grade_id AND tc.stream_id=s.stream_id)';
                $searchParams[] = $teacherId;
            }
            $studentMatches = $this->db->query($searchSql . ' ORDER BY s.first_name,s.last_name LIMIT 25', $searchParams);
        }
        $studentId = max(0, (int)($_GET['student_id'] ?? 0));
        $studentReport = null;
        $studentReportRows = [];
        $reportSummary = ['total'=>0,'Present'=>0,'Absent'=>0,'Late'=>0,'Excused'=>0,'rate'=>0.0];
        $fromDate = $this->validReportDate((string)($_GET['from_date'] ?? date('Y-m-01')));
        $toDate = $this->validReportDate((string)($_GET['to_date'] ?? $date));
        $reportDatesReversed = $fromDate > $toDate;
        if ($reportDatesReversed) [$fromDate, $toDate] = [$toDate, $fromDate];
        if ($studentId > 0 && $fromDate <= $toDate) {
            $studentSql = "SELECT s.id,s.first_name,s.last_name,s.admission_number,g.name AS grade_name,st.name AS stream_name
                           FROM students s LEFT JOIN grades g ON g.id=s.grade_id LEFT JOIN streams st ON st.id=s.stream_id
                           WHERE s.id=? AND s.deleted_at IS NULL";
            $studentParams = [$studentId];
            if ($teacherId !== null) {
                $studentSql .= ' AND EXISTS (SELECT 1 FROM classes tc WHERE tc.teacher_id=? AND tc.grade_id=s.grade_id AND tc.stream_id=s.stream_id)';
                $studentParams[] = $teacherId;
            }
            $studentReport = $this->db->queryOne($studentSql, $studentParams);
            if ($studentReport) {
                $reportSql = "SELECT a.attendance_date,a.status,a.remarks,CONCAT(g.name,' ',st.name) AS class_label
                              FROM attendance a JOIN classes c ON c.id=a.class_id
                              JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id
                              WHERE a.student_id=? AND a.attendance_date BETWEEN ? AND ?
                                AND a.id=(SELECT MAX(a2.id) FROM attendance a2 JOIN classes c2 ON c2.id=a2.class_id
                                          WHERE a2.student_id=a.student_id AND a2.attendance_date=a.attendance_date
                                            AND c2.grade_id=c.grade_id AND c2.stream_id=c.stream_id)";
                $reportParams = [$studentId,$fromDate,$toDate];
                if ($teacherId !== null) { $reportSql .= ' AND EXISTS (SELECT 1 FROM classes tc WHERE tc.teacher_id=? AND tc.grade_id=c.grade_id AND tc.stream_id=c.stream_id)'; $reportParams[] = $teacherId; }
                $studentReportRows = $this->db->query($reportSql . ' ORDER BY a.attendance_date DESC,c.id', $reportParams);
                foreach ($studentReportRows as $reportRow) {
                    $reportSummary['total']++;
                    if (isset($reportSummary[$reportRow['status']])) $reportSummary[$reportRow['status']]++;
                }
                $rateDenominator = $reportSummary['total'] - $reportSummary['Excused'];
                $reportSummary['rate'] = $rateDenominator > 0
                    ? round(($reportSummary['Present'] + $reportSummary['Late']) / $rateDenominator * 100, 1) : 0.0;
            }
        }
        $studentPrintMode = (string)($_GET['print'] ?? '') === 'student' && $studentReport !== null;
        $canManageAttendance = $this->permissions->can('attendance.manage');
        return $this->view('attendance/index', compact('user','date','classId','classes','students','summary','history','attendanceDateStatus','printMode','printRows','classLabel','studentSearch','studentMatches','studentId','studentReport','studentReportRows','reportSummary','fromDate','toDate','reportDatesReversed','studentPrintMode','canManageAttendance'));
    }

    private function validReportDate(string $value): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $parsed && $parsed->format('Y-m-d') === $value ? $value : date('Y-m-d');
    }

    public function save(): void
    {
        $user = $this->auth->getCurrentUser();
        $date = (string)($_POST['date'] ?? date('Y-m-d'));
        $classId = (int)($_POST['class_id'] ?? 0);
        $records = $_POST['attendance'] ?? [];
        $remarks = $_POST['remarks'] ?? [];
        $teacherId = null;
        if (strtolower((string)($user['role_name'] ?? '')) === 'teacher') {
            $teacher = $this->db->queryOne('SELECT id FROM teachers WHERE user_id=? AND is_active=1 AND deleted_at IS NULL', [(int)$user['id']]);
            $teacherId = (int)($teacher['id'] ?? 0);
            $ownsClass = $teacherId > 0 && $this->db->queryOne('SELECT target.id FROM classes target WHERE target.id=? AND EXISTS (SELECT 1 FROM classes assigned WHERE assigned.grade_id=target.grade_id AND assigned.stream_id=target.stream_id AND assigned.teacher_id=?)', [$classId,$teacherId]);
            if (!$ownsClass) { http_response_code(403); exit('You can only record attendance for your assigned classes.'); }
        }
        $validDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$validDate || $validDate->format('Y-m-d') !== $date || !is_array($records)) { http_response_code(422); exit('Invalid attendance submission.'); }
        $class = $this->db->queryOne('SELECT id,grade_id,stream_id FROM classes WHERE id=?', [$classId]);
        if (!$class) { http_response_code(422); exit('Invalid class.'); }
        $classId = (int)($this->db->queryOne('SELECT MIN(id) AS id FROM classes WHERE grade_id=? AND stream_id=?', [(int)$class['grade_id'],(int)$class['stream_id']])['id'] ?? $classId);
        $enrolled = array_map('intval', array_column($this->db->query(
            "SELECT s.id AS student_id FROM students s
             WHERE s.grade_id=? AND s.stream_id=? AND s.deleted_at IS NULL AND s.status='Active' AND s.is_active=1", [(int)$class['grade_id'],(int)$class['stream_id']]
        ), 'student_id'));
        $allowedStatuses = ['Present','Absent','Late','Excused'];
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            foreach ($records as $studentId => $status) {
                $studentId = filter_var($studentId, FILTER_VALIDATE_INT);
                if (!$studentId || !in_array((int)$studentId, $enrolled, true) || !in_array($status, $allowedStatuses, true)) continue;
                $remark = is_array($remarks) ? trim((string)($remarks[$studentId] ?? '')) : '';
                $this->db->execute(
                    'INSERT INTO attendance (student_id,class_id,attendance_date,status,remarks,recorded_by) VALUES (?,?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE status=VALUES(status),remarks=VALUES(remarks),recorded_by=VALUES(recorded_by)',
                    [(int)$studentId,$classId,$date,$status,mb_substr($remark,0,2000),$teacherId]
                );
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Attendance save failed: ' . $error->getMessage());
            http_response_code(500); exit('Attendance could not be saved.');
        }
        $_SESSION['success_message'] = 'Attendance saved.';
        $this->redirect("/attendance?date={$date}&class_id={$classId}");
    }
}
