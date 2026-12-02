<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Database;
use E2060\Services\AuthService;
use E2060\Services\PermissionService;

class TimetableController extends Controller
{
    public function __construct(
        private AuthService $auth,
        private Database $db,
        private PermissionService $permissions
    ) {}

    public function index(): string
    {
        $user = $this->auth->getCurrentUser();
        $teacherId = null;
        if (strtolower((string)($user['role_name'] ?? '')) === 'teacher') {
            $teacherId = (int)($this->db->queryOne(
                'SELECT id FROM teachers WHERE user_id=? AND is_active=1 AND deleted_at IS NULL',
                [(int)$user['id']]
            )['id'] ?? 0);
        }

        $classScopeSql = '';
        $scopeParams = [];
        if ($teacherId !== null) {
            $classScopeSql = ' AND c.teacher_id=?';
            $scopeParams[] = $teacherId;
        }
        $groups = $this->db->query(
            'SELECT DISTINCT st.id AS stream_id,g.id AS grade_id,g.name AS grade_name,st.name AS stream_name,g.level
             FROM classes c JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id
             WHERE 1=1' . $classScopeSql . ' ORDER BY g.level,g.name,st.name',
            $scopeParams
        );
        $years = $this->db->query(
            'SELECT DISTINCT c.academic_year FROM classes c WHERE c.academic_year<>?' . $classScopeSql . ' ORDER BY c.academic_year DESC',
            ['',...$scopeParams]
        );
        $yearValues = array_map(static fn(array $row): string => (string)$row['academic_year'], $years);
        $academicYear = trim((string)($_GET['academic_year'] ?? ''));
        if (!in_array($academicYear, $yearValues, true)) {
            $academicYear = in_array(date('Y'), $yearValues, true) ? date('Y') : (string)($yearValues[0] ?? date('Y'));
        }
        $requestedStreamId = (int)($_GET['stream_id'] ?? ($groups[0]['stream_id'] ?? 0));
        $stream = null;
        foreach ($groups as $group) {
            if ((int)$group['stream_id'] === $requestedStreamId) { $stream = $group; break; }
        }

        $classes = [];
        $days = $this->db->query('SELECT * FROM school_days WHERE is_school_day=1 ORDER BY day_of_week');
        $periods = $this->db->query('SELECT * FROM timetable_periods WHERE is_active=1 ORDER BY period_number');
        $entries = [];
        if ($stream && $academicYear !== '') {
            $classes = $this->db->query(
                'SELECT c.id,c.grade_id,c.stream_id,c.teacher_id,c.room_number,sub.name AS subject_name,
                        CONCAT_WS(" ",u.first_name,u.last_name) AS teacher_name
                 FROM classes c JOIN subjects sub ON sub.id=c.subject_id
                 LEFT JOIN teachers t ON t.id=c.teacher_id LEFT JOIN users u ON u.id=t.user_id
                 WHERE c.stream_id=? AND c.academic_year=?' . $classScopeSql . ' ORDER BY sub.name',
                [(int)$stream['stream_id'],$academicYear,...$scopeParams]
            );
            $classIds = array_map(static fn(array $row): int => (int)$row['id'], $classes);
            if ($classIds) {
                $entries = $this->db->query(
                    'SELECT ct.*,tp.start_time,tp.end_time,tp.break_type,sd.day_name,sub.name AS subject_name
                     FROM class_timetables ct JOIN timetable_periods tp ON tp.id=ct.period_id
                     JOIN school_days sd ON sd.day_of_week=ct.day_of_week
                     JOIN classes c ON c.id=ct.class_id JOIN subjects sub ON sub.id=c.subject_id
                     WHERE ct.academic_year=? AND ct.class_id IN (' . implode(',', array_fill(0,count($classIds),'?')) . ')
                     ORDER BY sd.day_of_week,tp.start_time',
                    [$academicYear,...$classIds]
                );
            }
        }

        $grid = [];
        foreach ($entries as $entry) $grid[(int)$entry['day_of_week']][(int)$entry['period_id']] = $entry;
        $canManage = $this->permissions->can('timetable.manage') && $teacherId === null;
        $flash = $_SESSION['timetable_flash'] ?? null;
        unset($_SESSION['timetable_flash']);
        return $this->view('timetable/index', compact(
            'user','groups','years','yearValues','academicYear','stream','classes','days','periods','entries','grid','canManage','flash'
        ));
    }

    public function generate(): void
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->permissions->can('timetable.manage') || strtolower((string)($user['role_name'] ?? '')) === 'teacher') {
            $this->json(['error'=>'You are not allowed to generate timetables.'],403);
        }
        $streamId = filter_var($_POST['stream_id'] ?? null,FILTER_VALIDATE_INT) ?: 0;
        $academicYear = trim((string)($_POST['academic_year'] ?? ''));
        if ($streamId < 1 || strlen($academicYear) < 4 || strlen($academicYear) > 10) {
            $this->json(['error'=>'Choose a valid stream and academic year first.'],422);
        }

        $classes = $this->db->query(
            'SELECT c.id,c.teacher_id,c.room_number,sub.name AS subject_name
             FROM classes c JOIN subjects sub ON sub.id=c.subject_id
             WHERE c.stream_id=? AND c.academic_year=? ORDER BY sub.name',[$streamId,$academicYear]
        );
        if (!$classes) $this->json(['error'=>'There are no subject classes for this stream and year.'],422);

        $days = $this->db->query('SELECT day_of_week,day_name FROM school_days WHERE is_school_day=1 ORDER BY day_of_week');
        $periods = $this->db->query('SELECT id,period_number FROM timetable_periods WHERE is_active=1 AND (break_type IS NULL OR break_type="") ORDER BY period_number');
        if (!$days || !$periods) $this->json(['error'=>'Set up school days and lesson periods before generating a timetable.'],422);

        $teacherIds = array_values(array_unique(array_map(static fn(array $class):int=>(int)$class['teacher_id'],$classes)));
        $classIds = array_map(static fn(array $class):int=>(int)$class['id'],$classes);
        $teacherParams = [$academicYear,$streamId,...$teacherIds];
        $externalTeacherSlots = $this->db->query(
            'SELECT DISTINCT other_class.teacher_id,ct.day_of_week,ct.period_id
             FROM class_timetables ct JOIN classes other_class ON other_class.id=ct.class_id
             WHERE ct.academic_year=? AND other_class.stream_id<>?
               AND other_class.teacher_id IN (' . implode(',',array_fill(0,count($teacherIds),'?')) . ')',
            $teacherParams
        );
        $teacherBlocked = [];
        foreach ($externalTeacherSlots as $slot) $teacherBlocked[(int)$slot['teacher_id']][(int)$slot['day_of_week'].':'.(int)$slot['period_id']] = true;
        $unavailable = $this->db->query(
            'SELECT teacher_id,day_of_week,period_id FROM teacher_availability
             WHERE academic_year=? AND status IN ("Unavailable","Blocked")
               AND teacher_id IN (' . implode(',',array_fill(0,count($teacherIds),'?')) . ')',
            [$academicYear,...$teacherIds]
        );
        foreach ($unavailable as $slot) $teacherBlocked[(int)$slot['teacher_id']][(int)$slot['day_of_week'].':'.(int)$slot['period_id']] = true;

        $roomNames = array_values(array_unique(array_filter(array_map(static fn(array $class):string=>trim((string)($class['room_number'] ?? '')),$classes))));
        $roomBlocked = [];
        if ($roomNames) {
            $roomPlaceholders = implode(',',array_fill(0,count($roomNames),'?'));
            $scheduledRooms = $this->db->query(
                'SELECT LOWER(ct.room_number) AS room_key,ct.day_of_week,ct.period_id FROM class_timetables ct
                 WHERE ct.academic_year=? AND TRIM(COALESCE(ct.room_number,""))<>""
                   AND ct.class_id NOT IN (' . implode(',',array_fill(0,count($classIds),'?')) . ')
                   AND LOWER(ct.room_number) IN (' . $roomPlaceholders . ')',
                [$academicYear,...$classIds,...array_map('strtolower',$roomNames)]
            );
            foreach ($scheduledRooms as $slot) $roomBlocked[(string)$slot['room_key']][(int)$slot['day_of_week'].':'.(int)$slot['period_id']] = true;
            $bookedRooms = $this->db->query(
                'SELECT LOWER(room_number) AS room_key,day_of_week,period_id FROM room_bookings
                 WHERE academic_year=? AND LOWER(room_number) IN (' . $roomPlaceholders . ')',
                [$academicYear,...array_map('strtolower',$roomNames)]
            );
            foreach ($bookedRooms as $slot) $roomBlocked[(string)$slot['room_key']][(int)$slot['day_of_week'].':'.(int)$slot['period_id']] = true;
        }

        $weeklyCounts = array_fill_keys($classIds,0);
        $dailyCounts = [];
        $slots = [];
        $rooms = [];
        $unfilled = 0;
        $lastClassByDay = [];
        foreach ($days as $dayIndex => $day) {
            $dayNumber = (int)$day['day_of_week'];
            foreach ($periods as $periodIndex => $period) {
                $periodId = (int)$period['id'];
                $slotKey = $dayNumber . ':' . $periodId;
                $candidates = array_values(array_filter($classes,static function(array $class) use($slotKey,$teacherBlocked,$roomBlocked):bool {
                    $teacherId=(int)$class['teacher_id'];
                    $room=mb_strtolower(trim((string)($class['room_number'] ?? '')));
                    return empty($teacherBlocked[$teacherId][$slotKey]) && ($room==='' || empty($roomBlocked[$room][$slotKey]));
                }));
                if (!$candidates) { $unfilled++; continue; }
                $rotation = ($dayIndex * count($periods) + $periodIndex) % count($classes);
                $classOrder=array_map('intval',array_column($classes,'id'));
                usort($candidates,static function(array $left,array $right) use($weeklyCounts,$dailyCounts,$dayNumber,$lastClassByDay,$rotation,$classOrder):int {
                    $leftId=(int)$left['id']; $rightId=(int)$right['id'];
                    $leftKey=[$weeklyCounts[$leftId],$dailyCounts[$dayNumber][$leftId] ?? 0,($lastClassByDay[$dayNumber] ?? 0) === $leftId ? 1 : 0];
                    $rightKey=[$weeklyCounts[$rightId],$dailyCounts[$dayNumber][$rightId] ?? 0,($lastClassByDay[$dayNumber] ?? 0) === $rightId ? 1 : 0];
                    $cmp=$leftKey <=> $rightKey;
                    if ($cmp !== 0) return $cmp;
                    $leftPosition=array_search($leftId,$classOrder,true); $rightPosition=array_search($rightId,$classOrder,true);
                    return (($leftPosition-$rotation+count($classOrder))%count($classOrder)) <=> (($rightPosition-$rotation+count($classOrder))%count($classOrder));
                });
                $chosen=$candidates[0];
                $chosenId=(int)$chosen['id'];
                $slots[$dayNumber][$periodId]=$chosenId;
                $rooms[$dayNumber][$periodId]=(string)($chosen['room_number'] ?? '');
                $weeklyCounts[$chosenId]++;
                $dailyCounts[$dayNumber][$chosenId]=($dailyCounts[$dayNumber][$chosenId] ?? 0)+1;
                $lastClassByDay[$dayNumber]=$chosenId;
            }
        }

        $scheduled=array_sum($weeklyCounts);
        $this->json([
            'slots'=>$slots,'rooms'=>$rooms,'scheduled'=>$scheduled,'unfilled'=>$unfilled,
            'message'=>$unfilled>0
                ? "Generated {$scheduled} lesson slots. {$unfilled} slots were left free because all subjects conflicted with a teacher or room constraint. Review the grid before saving."
                : "Generated {$scheduled} lesson slots across the week. Review the grid before saving.",
        ]);
    }

    public function save(): never
    {
        $user = $this->auth->getCurrentUser();
        if (!$this->permissions->can('timetable.manage') || strtolower((string)($user['role_name'] ?? '')) === 'teacher') {
            http_response_code(403);
            exit('You are not allowed to manage timetables.');
        }
        $streamId = filter_var($_POST['stream_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $academicYear = trim((string)($_POST['academic_year'] ?? ''));
        $slots = $_POST['slots'] ?? [];
        $roomInputs = $_POST['rooms'] ?? [];
        if (!is_array($roomInputs)) $roomInputs = [];
        $back = '/timetable?stream_id=' . $streamId . '&academic_year=' . rawurlencode($academicYear);
        if ($streamId < 1 || strlen($academicYear) < 4 || strlen($academicYear) > 10 || !is_array($slots)) {
            $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'Select a valid stream and academic year, then try again.'];
            $this->redirect('/timetable');
        }

        $classes = $this->db->query(
            'SELECT c.id,c.teacher_id,c.room_number,sub.name AS subject_name
             FROM classes c JOIN subjects sub ON sub.id=c.subject_id
             WHERE c.stream_id=? AND c.academic_year=?', [$streamId,$academicYear]
        );
        $classMap = [];
        foreach ($classes as $class) $classMap[(int)$class['id']] = $class;
        $days = $this->db->query('SELECT day_of_week FROM school_days WHERE is_school_day=1');
        $allowedDays = array_fill_keys(array_map(static fn(array $row): int => (int)$row['day_of_week'], $days), true);
        $periods = $this->db->query('SELECT id FROM timetable_periods WHERE is_active=1 AND (break_type IS NULL OR break_type="")');
        $allowedPeriods = array_fill_keys(array_map(static fn(array $row): int => (int)$row['id'], $periods), true);
        $assignments = [];
        $teacherSlots = [];
        $roomSlots = [];
        foreach ($slots as $dayKey => $periodRows) {
            $day = filter_var($dayKey, FILTER_VALIDATE_INT);
            if (!$day || !isset($allowedDays[$day]) || !is_array($periodRows)) continue;
            foreach ($periodRows as $periodKey => $classValue) {
                $period = filter_var($periodKey, FILTER_VALIDATE_INT);
                $classId = filter_var($classValue, FILTER_VALIDATE_INT);
                if (!$period || !$classId || !isset($allowedPeriods[$period])) continue;
                if (!isset($classMap[$classId])) {
                    $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'A selected subject does not belong to this stream and year. No changes were saved.'];
                    $this->redirect($back);
                }
                $class = $classMap[$classId];
                $slotKey = $day . ':' . $period;
                $teacherId = (int)$class['teacher_id'];
                if (isset($teacherSlots[$teacherId][$slotKey])) {
                    $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'The same teacher is assigned to more than one class in a period. No changes were saved.'];
                    $this->redirect($back);
                }
                $teacherSlots[$teacherId][$slotKey] = true;
                $room = trim((string)($roomInputs[$day][$period] ?? $class['room_number'] ?? ''));
                if (mb_strlen($room) > 20) {
                    $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'Room names must be 20 characters or fewer. No changes were saved.'];
                    $this->redirect($back);
                }
                if ($room !== '' && isset($roomSlots[mb_strtolower($room)][$slotKey])) {
                    $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'A room is assigned to more than one subject in a period. No changes were saved.'];
                    $this->redirect($back);
                }
                if ($room !== '') $roomSlots[mb_strtolower($room)][$slotKey] = true;
                $assignments[] = ['class_id'=>$classId,'period_id'=>$period,'day'=>$day,'room'=>$room];
            }
        }

        foreach ($assignments as $assignment) {
            $class = $classMap[$assignment['class_id']];
            $unavailable = $this->db->queryOne(
                'SELECT status,reason FROM teacher_availability
                 WHERE teacher_id=? AND day_of_week=? AND period_id=? AND academic_year=?
                   AND status IN ("Unavailable","Blocked") LIMIT 1',
                [(int)$class['teacher_id'],$assignment['day'],$assignment['period'],$academicYear]
            );
            if ($unavailable) {
                $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'A selected teacher is marked ' . strtolower((string)$unavailable['status']) . ' for one of the chosen periods. No changes were saved.'];
                $this->redirect($back);
            }
            $teacherConflict = $this->db->queryOne(
                'SELECT ct.id FROM class_timetables ct JOIN classes other_class ON other_class.id=ct.class_id
                 WHERE other_class.teacher_id=? AND ct.day_of_week=? AND ct.period_id=? AND ct.academic_year=?
                   AND other_class.stream_id<>? LIMIT 1',
                [(int)$class['teacher_id'],$assignment['day'],$assignment['period'],$academicYear,$streamId]
            );
            if ($teacherConflict) {
                $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'A teacher in this timetable is already scheduled in another stream at the same time. No changes were saved.'];
                $this->redirect($back);
            }
            if ($assignment['room'] !== '') {
                $bookingConflict = $this->db->queryOne(
                    'SELECT id FROM room_bookings WHERE LOWER(room_number)=LOWER(?) AND day_of_week=? AND period_id=? AND academic_year=? LIMIT 1',
                    [$assignment['room'],$assignment['day'],$assignment['period'],$academicYear]
                );
                if ($bookingConflict) {
                    $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'A room in this timetable is already reserved for another booking at the same time. No changes were saved.'];
                    $this->redirect($back);
                }
                $roomConflict = $this->db->queryOne(
                    'SELECT ct.id FROM class_timetables ct
                     WHERE LOWER(ct.room_number)=LOWER(?) AND ct.day_of_week=? AND ct.period_id=? AND ct.academic_year=?
                       AND ct.class_id NOT IN (' . implode(',',array_fill(0,count($classMap),'?')) . ') LIMIT 1',
                    [$assignment['room'],$assignment['day'],$assignment['period'],$academicYear,...array_keys($classMap)]
                );
                if ($roomConflict) {
                    $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'A room in this timetable is already booked in another stream at the same time. No changes were saved.'];
                    $this->redirect($back);
                }
            }
        }

        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            if ($classMap) {
                $this->db->execute(
                    'DELETE FROM class_timetables WHERE academic_year=? AND class_id IN (' . implode(',',array_fill(0,count($classMap),'?')) . ')',
                    [$academicYear,...array_keys($classMap)]
                );
            }
            foreach ($assignments as $assignment) {
                $this->db->execute(
                    'INSERT INTO class_timetables (class_id,period_id,day_of_week,room_number,academic_year) VALUES (?,?,?,?,?)',
                    [$assignment['class_id'],$assignment['period_id'],$assignment['day'],$assignment['room'] ?: null,$academicYear]
                );
            }
            $pdo->commit();
            $_SESSION['timetable_flash'] = ['type'=>'success','message'=>'Timetable saved. ' . count($assignments) . ' lesson slots are now scheduled.'];
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Timetable save failed: ' . $error->getMessage());
            $_SESSION['timetable_flash'] = ['type'=>'error','message'=>'The timetable could not be saved. Review the selected periods and try again.'];
        }
        $this->redirect($back);
    }
}
