<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Database;
use E2060\Core\TenantManager;

/** Permission-aware search across the school's core records and modules. */
class GlobalSearchService
{
    public function __construct(private Database $db, private PermissionService $permissions, private TenantManager $tenantManager) {}

    public function search(string $query, int $limit = 12): array
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query) ?? '');
        if (mb_strlen($query) < 2) return [];
        $like = '%' . $query . '%';
        $queryTokens = preg_split('/[^\p{L}\p{N}]+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [$query];
        $sound = (string)($queryTokens[0] ?? $query);
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $items = [];
        $add = function (string $sql, array $params, string $type, string $url, string $label, string $detail = '') use (&$items, $query): void {
            foreach ($this->db->query($sql, $params) as $row) {
                $name = trim((string)($row['label'] ?? ''));
                if ($name === '') continue;
                $haystack = $name . ' ' . (string)($row['detail'] ?? '');
                $score = $this->score($query, $haystack);
                if ($score < 0.48) continue;
                $target = str_contains($url, '%d') ? sprintf($url, (int)($row['id'] ?? 0)) : $url;
                $items[] = ['type'=>$type, 'label'=>$name, 'detail'=>(string)($row['detail'] ?? $detail), 'url'=>$target, '_score'=>$score];
            }
        };

        $currentRole = strtolower((string)($this->db->queryOne('SELECT r.name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$userId])['name'] ?? ''));
        if (!in_array($currentRole, ['parent','student'], true) && $this->permissions->can('students.view')) {
            $teacherId = 0;
            if ($currentRole === 'teacher') $teacherId = (int)($this->db->queryOne('SELECT id FROM teachers WHERE user_id=? AND deleted_at IS NULL', [$userId])['id'] ?? 0);
            if ($currentRole !== 'teacher' || $teacherId > 0) {
            [$studentMatch, $studentMatchParams] = $this->matchTokens(['s.first_name','s.middle_name','s.last_name','s.admission_number'], $queryTokens);
            $scopeSql = $teacherId > 0 ? ' AND (st.form_teacher_id=? OR EXISTS (SELECT 1 FROM classes c WHERE c.stream_id=s.stream_id AND c.teacher_id=?))' : '';
            $add("SELECT s.id, CONCAT_WS(' ',s.first_name,s.middle_name,s.last_name) label, CONCAT(s.admission_number,' · ',g.name,' ',st.name,' · ',s.status) detail
                  FROM students s JOIN grades g ON g.id=s.grade_id JOIN streams st ON st.id=s.stream_id
                  WHERE s.deleted_at IS NULL AND s.is_active=1 AND {$studentMatch}{$scopeSql} LIMIT 100", $teacherId > 0 ? [...$studentMatchParams,$userId,$teacherId] : $studentMatchParams, 'Student', '/students/%d', '');
            }
        }
        if (!in_array($currentRole, ['parent','student'], true) && $this->permissions->canAny(['attendance.view','attendance.manage'])) {
            $teacherId = $currentRole === 'teacher' ? (int)($this->db->queryOne('SELECT id FROM teachers WHERE user_id=? AND deleted_at IS NULL', [$userId])['id'] ?? 0) : 0;
            if ($currentRole !== 'teacher' || $teacherId > 0) {
                $attendanceScope = $teacherId > 0 ? ' AND c.teacher_id=?' : '';
                $add("SELECT at.id, CONCAT_WS(' ',s.first_name,s.middle_name,s.last_name) label, CONCAT(at.status,' · ',DATE_FORMAT(at.attendance_date,'%Y-%m-%d'),' · ',g.name,' ',st.name) detail
                      FROM attendance at JOIN students s ON s.id=at.student_id JOIN classes c ON c.id=at.class_id JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id
                      WHERE (CONCAT_WS(' ',s.first_name,s.middle_name,s.last_name) LIKE ? OR at.status LIKE ? OR at.remarks LIKE ? OR SOUNDEX(s.first_name)=SOUNDEX(?)){$attendanceScope} ORDER BY at.attendance_date DESC LIMIT 60", $teacherId > 0 ? [$like,$like,$like,$sound,$teacherId] : [$like,$like,$like,$sound], 'Attendance', '/attendance', '');
            }
        }
        if ($this->permissions->can('teachers.view')) {
            [$teacherMatch, $teacherMatchParams] = $this->matchTokens(['u.first_name','u.last_name','t.employee_number','u.email'], $queryTokens);
            $add("SELECT t.id, CONCAT_WS(' ',u.first_name,u.last_name) label, CONCAT(t.employee_number,' · ',COALESCE(t.department,'Teacher'),' · ',u.email) detail
                  FROM teachers t JOIN users u ON u.id=t.user_id WHERE t.deleted_at IS NULL AND {$teacherMatch} LIMIT 80", $teacherMatchParams, 'Staff', '/teachers/%d', '');
        }
        if ($this->permissions->canAny(['academics.view','assessments.view'])) {
            $add("SELECT id, name label, CONCAT('Grade ',level,' · school grade') detail FROM grades WHERE name LIKE ? OR SOUNDEX(name)=SOUNDEX(?) LIMIT 30", [$like,$sound], 'Grade', '/classes', '');
            $add("SELECT id, name label, CONCAT(code,' · ',COALESCE(category,'Subject')) detail FROM subjects WHERE name LIKE ? OR code LIKE ? OR SOUNDEX(name)=SOUNDEX(?) LIMIT 50", [$like,$like,$sound], 'Subject', '/subjects', '');
            if ($this->permissions->can('assessments.view')) {
                [$assessmentMatch, $assessmentParams] = $this->matchTokens(['a.title','a.academic_year'], $queryTokens);
                $add("SELECT a.id, a.title label, CONCAT(COALESCE(a.academic_year,''),' · ',COALESCE(a.term,''),' · assessment') detail FROM assessments a WHERE {$assessmentMatch} ORDER BY a.id DESC LIMIT 60", $assessmentParams, 'Assessment', '/assessments/%d', '');
            }
        }
        if ($this->permissions->can('discipline.view')) {
            [$disciplineMatch, $disciplineParams] = $this->matchTokens(['d.case_type','d.description','s.first_name','s.last_name'], $queryTokens);
            $add("SELECT d.id, CONCAT_WS(' · ',d.case_type,CONCAT_WS(' ',s.first_name,s.last_name)) label, CONCAT(d.severity,' · ',d.status,' · ',DATE_FORMAT(d.case_date,'%Y-%m-%d')) detail
                  FROM discipline_cases d JOIN students s ON s.id=d.student_id WHERE {$disciplineMatch} ORDER BY d.case_date DESC LIMIT 80", $disciplineParams, 'Discipline', '/discipline/%d', '');
        }
        if ($this->permissions->canAny(['library.view','library.books.view'])) {
            [$bookMatch, $bookParams] = $this->matchTokens(['title','author','isbn','publisher'], $queryTokens);
            $add("SELECT b.id, b.title label, CONCAT(b.author,' · ',COALESCE(b.isbn,'Library book')) detail
                  FROM library_books b
                  WHERE b.tenant_id=? AND b.is_active=1
                    AND {$bookMatch} LIMIT 80",
                [$this->tenantManager->tenantId(), ...$bookParams], 'Library book', '/library/books', '');
        }
        if ($this->permissions->can('transport.view')) {
            [$routeMatch, $routeParams] = $this->matchTokens(['name','description'], $queryTokens);
            $tenantId = $this->tenantManager->tenantId();
            $add("SELECT r.id, r.name label, CONCAT(r.status,' · transport route') detail
                  FROM transport_routes r
                  WHERE r.tenant_id=? AND {$routeMatch} LIMIT 60",
                [$tenantId, ...$routeParams], 'Transport', '/transport', '');
            [$vehicleMatch, $vehicleParams] = $this->matchTokens(['registration_number','make_model','vehicle_type'], $queryTokens);
            $add("SELECT v.id, CONCAT(v.registration_number,' · ',v.make_model) label, CONCAT(v.vehicle_type,' · ',v.status) detail
                  FROM transport_vehicles v
                  WHERE v.tenant_id=? AND {$vehicleMatch} LIMIT 60",
                [$tenantId, ...$vehicleParams], 'Vehicle', '/transport', '');
            [$transportStaffMatch, $transportStaffParams] = $this->matchTokens(['first_name','last_name','phone','licence_number'], $queryTokens);
            $add("SELECT ts.id, CONCAT(ts.first_name,' ',ts.last_name) label, CONCAT(ts.staff_type,' · ',ts.status) detail
                  FROM transport_staff ts
                  WHERE ts.tenant_id=? AND {$transportStaffMatch} LIMIT 60",
                [$tenantId, ...$transportStaffMatchParams], 'Transport staff', '/transport', '');
        }
        if ($this->permissions->can('elearning.view')) {
            [$courseMatch, $courseParams] = $this->matchTokens(['ec.title','ec.description'], $queryTokens);
            $tenantId = $this->tenantManager->tenantId();
            $add("SELECT ec.id, ec.title label, CONCAT(ec.curriculum,' · eLearning course') detail
                  FROM elearning_courses ec JOIN classes c ON c.id=ec.class_id
                  WHERE c.tenant_id=? AND ({$courseMatch})
                    AND (ec.is_published=1 OR ec.teacher_id IN (
                        SELECT id FROM teachers WHERE user_id=? AND tenant_id=?
                    )) LIMIT 60", [$tenantId,...$courseParams,$userId,$tenantId], 'Course', '/elearning/courses/%d', '');
            [$lessonMatch, $lessonParams] = $this->matchTokens(['l.title','l.content','s.topic','ec.title'], $queryTokens);
            $add("SELECT ec.id, l.title label, CONCAT(ec.title,' · lesson') detail
                  FROM elearning_lessons l JOIN elearning_sections s ON s.id=l.section_id
                  JOIN elearning_courses ec ON ec.id=s.course_id JOIN classes cl ON cl.id=ec.class_id
                  WHERE cl.tenant_id=? AND ({$lessonMatch})
                    AND (l.is_published=1 OR ec.teacher_id IN (
                        SELECT id FROM teachers WHERE user_id=? AND tenant_id=?
                    )) LIMIT 80", [$tenantId,...$lessonParams,$userId,$tenantId], 'Lesson', '/elearning/courses/%d', '');
        }
        if ($this->permissions->can('hr.view')) {
            [$leaveMatch, $leaveParams] = $this->matchTokens(['u.first_name','u.last_name','l.leave_type','l.reason'], $queryTokens);
            $add("SELECT l.id, CONCAT_WS(' ',u.first_name,u.last_name) label, CONCAT(l.leave_type,' · ',l.status,' · ',DATE_FORMAT(l.start_date,'%Y-%m-%d')) detail FROM hr_leave_requests l JOIN users u ON u.id=l.staff_user_id WHERE {$leaveMatch} ORDER BY l.created_at DESC LIMIT 80", $leaveParams, 'Leave request', '/hr/leave', '');
        }
        if ($this->permissions->can('finance.manage')) {
            $add("SELECT i.id, i.invoice_number label, CONCAT_WS(' · ',CONCAT_WS(' ',s.first_name,s.last_name),i.status,FORMAT(i.balance,2)) detail FROM invoices i JOIN students s ON s.id=i.student_id WHERE i.invoice_number LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR SOUNDEX(i.invoice_number)=SOUNDEX(?) ORDER BY i.id DESC LIMIT 60", [$like,$like,$like,$sound], 'Invoice', '/finance/invoices/%d', '');
            $add("SELECT id, title label, CONCAT(category,' · ',DATE_FORMAT(expense_date,'%Y-%m-%d')) detail FROM expenses WHERE title LIKE ? OR category LIKE ? OR description LIKE ? ORDER BY id DESC LIMIT 40", [$like,$like,$like], 'Expense', '/finance/expenses', '');
        }

        foreach ($this->moduleSuggestions($query) as $module) {
            $items[] = $module + ['_score' => $this->score($query, $module['label'] . ' ' . $module['detail'])];
        }
        $items = $this->deduplicate($items);
        usort($items, static fn(array $a, array $b): int => ($b['_score'] <=> $a['_score']) ?: strcasecmp($a['label'], $b['label']));
        $items = array_slice($items, 0, max(1, min(50, $limit)));
        foreach ($items as &$item) unset($item['_score']);
        unset($item);
        return $items;
    }

    public function moduleSuggestions(string $query): array
    {
        $modules = [
            ['label'=>'Students','detail'=>'Student records, admissions and class lists','url'=>'/students','words'=>'student pupil learner admission roster','permission'=>['students.view']],
            ['label'=>'Attendance','detail'=>'Daily class attendance and absence records','url'=>'/attendance','words'=>'attendance absent absence present late register','permission'=>['attendance.view','attendance.manage']],
            ['label'=>'Assessments','detail'=>'Exams, assessment marks and results','url'=>'/assessments','words'=>'assessment exam test marks score results grade','permission'=>['assessments.view']],
            ['label'=>'Finance','detail'=>'Fees, invoices, receipts and expenses','url'=>'/finance','words'=>'finance fee fees money payment invoice receipt balance expense','permission'=>['finance.payments.view']],
            ['label'=>'Discipline','detail'=>'Student conduct and incident cases','url'=>'/discipline','words'=>'discipline behavior behaviour misconduct incident case','permission'=>['discipline.view','discipline.manage']],
            ['label'=>'Library','detail'=>'Books, borrowing and library loans','url'=>'/library','words'=>'library book books borrow loan','permission'=>['library.view','library.books.view','library.manage']],
            ['label'=>'Transport','detail'=>'Routes, vehicles and student transport','url'=>'/transport','words'=>'transport bus vehicle route trip driver','permission'=>['transport.view','transport.manage','transport.routes.view']],
            ['label'=>'HR & Payroll','detail'=>'Staff records, leave and payroll','url'=>'/hr/staff','words'=>'hr staff employee payroll salary pay leave','permission'=>['hr.view','hr.manage','hr.payroll']],
            ['label'=>'Reports & analytics','detail'=>'School performance and module analytics','url'=>'/reports/analytics','words'=>'report analytics statistics dashboard data','permission'=>['reports.academic']],
            ['label'=>'eLearning','detail'=>'Courses, lessons and online learning','url'=>'/elearning','words'=>'elearning e-learning course lesson online learning','permission'=>['elearning.view']],
        ];
        $out=[];
        foreach ($modules as $module) {
            if (!$this->permissions->canAny($module['permission'])) continue;
            if ($this->score($query, $module['label'].' '.$module['detail'].' '.$module['words']) >= 0.48) {
                $out[]=['type'=>'Module','label'=>$module['label'],'detail'=>$module['detail'],'url'=>$module['url'],'_score'=>$this->score($query,$module['label'].' '.$module['words'])];
            }
        }
        usort($out, static fn($a,$b)=>$b['_score'] <=> $a['_score']);
        foreach($out as &$row) unset($row['_score']); unset($row);
        return $out;
    }

    private function score(string $query, string $text): float
    {
        $q = mb_strtolower(trim($query)); $t = mb_strtolower(trim($text));
        if ($q === '' || $t === '') return 0.0;
        if (str_contains($t, $q)) return 1.0;
        $qWords = preg_split('/[^\p{L}\p{N}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = preg_split('/[^\p{L}\p{N}]+/u', $t, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $scores = [];
        foreach ($qWords as $qw) {
            $best = 0.0;
            foreach ($words as $word) {
                if (mb_strlen($qw) < 2) continue;
                $a = mb_substr($qw, 0, 50); $b = mb_substr($word, 0, 50);
                $distance = levenshtein($a, $b);
                $similarity = 1 - ($distance / max(mb_strlen($a), mb_strlen($b), 1));
                if (str_starts_with($b, $a)) $similarity = max($similarity, 0.94);
                elseif (str_contains($b, $a)) $similarity = max($similarity, 0.88);
                if (mb_strlen($a) >= 3 && soundex($a) === soundex($b)) $similarity = max($similarity, 0.84);
                $best = max($best, $similarity);
            }
            $scores[] = $best;
        }
        if (!$scores) return 0.0;
        $coverage = count(array_filter($scores, static fn(float $score): bool => $score >= 0.5)) / count($scores);
        return (array_sum($scores) / count($scores)) * 0.75 + $coverage * 0.25;
    }

    /** Build a bounded typo-tolerant AND-of-words filter across trusted column names. */
    private function matchTokens(array $columns, array $tokens): array
    {
        $groups = [];
        $params = [];
        foreach (array_slice(array_values(array_unique($tokens)), 0, 5) as $token) {
            $token = trim((string)$token);
            if (mb_strlen($token) < 2 || in_array(mb_strtolower($token), ['the','and','for','with','from'], true)) continue;
            $alternatives = [];
            foreach ($columns as $column) {
                $alternatives[] = "{$column} LIKE ?";
                $params[] = '%' . $token . '%';
                if (mb_strlen($token) >= 3) {
                    $alternatives[] = "SOUNDEX({$column})=SOUNDEX(?)";
                    $params[] = $token;
                    $prefixLength = max(3, mb_strlen($token) - 1);
                    if ($prefixLength < mb_strlen($token)) {
                        $alternatives[] = "{$column} LIKE ?";
                        $params[] = '%' . mb_substr($token, 0, $prefixLength) . '%';
                    }
                }
            }
            if ($alternatives) $groups[] = '(' . implode(' OR ', $alternatives) . ')';
        }
        return [$groups ? '(' . implode(' AND ', $groups) . ')' : '1=1', $params];
    }

    private function deduplicate(array $items): array
    {
        $seen=[]; $out=[];
        foreach($items as $item){$key=$item['type'].'|'.mb_strtolower($item['label']); if(isset($seen[$key])) continue; $seen[$key]=true; $out[]=$item;}
        return $out;
    }
}
