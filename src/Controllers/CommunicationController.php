<?php
declare(strict_types=1);
namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Services\SmsService;
use E2060\Services\PermissionService;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Repositories\MessageRepository;

class CommunicationController extends Controller
{
    public function __construct(
        private AuthService $auth,
        private SmsService  $sms,
        private Database    $db,
        private MessageRepository $messages,
        private PermissionService $permissions,
        private TenantManager $tenantManager
    ) {}

    public function messages(): string
    {
        $user = $this->auth->getCurrentUser();
        $role = strtolower((string)($user['role_name'] ?? ''));
        if (str_contains($role, 'parent')) $this->redirect('/messages/inbox');
        if (str_contains($role, 'student')) {
            http_response_code(403);
            return 'Messaging is available to parents and school staff.';
        }
        $streams = $this->db->query(
            'SELECT s.id, s.name, g.name AS grade_name, g.level FROM streams s JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             WHERE s.tenant_id=? AND s.is_active=1 AND g.is_active=1 ORDER BY g.level,s.name',
            [$this->tenantManager->tenantId()]
        );
        $grades = $this->db->query('SELECT id, name, level FROM grades WHERE tenant_id=? AND is_active=1 ORDER BY level, name', [$this->tenantManager->tenantId()]);
        $defaultPurpose = (string)$this->input('purpose', 'general');
        if (!in_array($defaultPurpose, ['general', 'results', 'fee_reminder'], true)) $defaultPurpose = 'general';
        $defaultScope = (string)$this->input('scope', 'all');
        if (!in_array($defaultScope, ['all', 'stream', 'grade', 'level'], true)) $defaultScope = 'all';
        $defaultStreamId = max(0, (int)$this->input('stream_id', 0));
        $defaultGradeId = max(0, (int)$this->input('grade_id', 0));
        $canSendSchoolResults = str_contains($role, 'admin') || str_contains($role, 'head')
            || str_contains($role, 'principal') || $role === 'dean of studies';
        $schoolResultAssessments = $canSendSchoolResults ? $this->db->query(
            "SELECT MIN(a.id) AS id, a.title, a.academic_year, a.term, a.assessment_date, at.name AS assessment_type_name
             FROM assessments a JOIN assessment_types at ON at.id=a.assessment_type_id AND at.tenant_id=a.tenant_id
             WHERE a.tenant_id=?
               AND NOT EXISTS (SELECT 1 FROM elearning_online_exams legacy_exam WHERE legacy_exam.assessment_id=a.id)
             GROUP BY a.title, a.academic_year, a.term, a.assessment_type_id, a.assessment_date, at.name
             ORDER BY a.academic_year DESC, a.term DESC, a.assessment_date DESC, a.title",
            [$this->tenantManager->tenantId()]
        ) : [];
        $history = $this->db->query(
            "SELECT sl.*, CONCAT(u.first_name,' ',u.last_name) AS sender_name
             FROM sms_logs sl LEFT JOIN users u ON u.id=sl.sent_by AND u.tenant_id=sl.tenant_id
             WHERE sl.tenant_id=? ORDER BY sl.created_at DESC LIMIT 30",
            [$this->tenantManager->tenantId()]
        );
        $stats = $this->db->queryOne(
            "SELECT SUM(DATE(created_at)=CURDATE()) today,
                    SUM(MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())) this_month,
                    ROUND(SUM(status='sent')/NULLIF(COUNT(*),0)*100,1) delivery_rate,
                    SUM(status='failed') failed FROM sms_logs WHERE tenant_id=?",
            [$this->tenantManager->tenantId()]
        ) ?? [];
        return $this->view('communication/messages-center', compact('user','streams','grades','history','stats','defaultPurpose','defaultScope','defaultStreamId','defaultGradeId','canSendSchoolResults','schoolResultAssessments'));
    }

    public function messagesInbox(): string
    {
        $user = $this->auth->getCurrentUser();
        if (str_contains(strtolower((string)($user['role_name'] ?? '')), 'student')) {
            http_response_code(403);
            return 'Messaging is available to parents and school staff.';
        }
        $conversations = $this->messages->getUserConversations((int)$user['id']);
        $unreadCount = $this->messages->getUnreadCount((int)$user['id']);
        $isLinkedParent = str_contains(strtolower((string)($user['role_name'] ?? '')), 'parent')
            ? $this->messages->isLinkedParentAccount((int)$user['id'])
            : true;
        return $this->view('communication/messages', compact('user', 'conversations', 'unreadCount', 'isLinkedParent'));
    }

    public function sendBulkMessage(): void
    {
        // Campaigns are split into provider-sized batches by SmsService; do not let
        // PHP's short default request limit cut off campaigns of 2,000+ recipients.
        @set_time_limit(0);
        ignore_user_abort(true);
        $user = $this->auth->getCurrentUser();
        $role = strtolower((string)($user['role_name'] ?? ''));
        if (str_contains($role, 'parent') || str_contains($role, 'student')) {
            http_response_code(403);
            $this->redirect('/messages/inbox');
        }
        $purpose = (string)($_POST['purpose'] ?? 'general');
        $audience = (string)($_POST['audience'] ?? 'parents');
        $scope = (string)($_POST['scope'] ?? 'all');
        $scopeId = $scope === 'stream' ? (int)($_POST['stream_id'] ?? 0)
            : ($scope === 'grade' ? (int)($_POST['grade_id'] ?? 0) : (string)($_POST['level'] ?? ''));
        $body = trim((string)($_POST['message'] ?? ''));
        $manualPhones = trim((string)($_POST['phones'] ?? ''));

        if (!in_array($purpose, ['general','results','fee_reminder'], true)) {
            $_SESSION['sms_error'] = 'Choose a valid message purpose.';
            $this->redirect('/messages');
        }
        if ($purpose === 'results' || $purpose === 'fee_reminder') $audience = 'parents';
        if (!in_array($audience, ['parents','teachers','bom','pta','manual'], true)) {
            $_SESSION['sms_error'] = 'Choose a valid recipient group.';
            $this->redirect('/messages');
        }
        if ($audience === 'parents' && !in_array($scope, ['all','stream','grade','level'], true)) {
            $_SESSION['sms_error'] = 'Choose all parents, a stream, or a CBC school level.';
            $this->redirect('/messages');
        }
        if ($audience === 'parents' && $scope === 'stream' && (int)$scopeId < 1) {
            $_SESSION['sms_error'] = 'Choose the stream that should receive the message.';
            $this->redirect('/messages');
        }
        if ($audience === 'parents' && $scope === 'grade' && (int)$scopeId < 1) {
            $_SESSION['sms_error'] = 'Choose the grade that should receive the message.';
            $this->redirect('/messages');
        }
        if ($audience === 'parents' && $scope === 'level' && !in_array((string)$scopeId, ['pre_primary','lower_primary','upper_primary','junior_school'], true)) {
            $_SESSION['sms_error'] = 'Choose a CBC school level.';
            $this->redirect('/messages');
        }
        if ($purpose === 'fee_reminder') $scope = $scope === 'all' ? 'all' : $scope;
        if ($body === '' || mb_strlen($body) > 1000) {
            $_SESSION['sms_error'] = 'Enter a message of 1 to 1,000 characters.';
            $this->redirect('/messages');
        }

        $recipients = $audience === 'manual'
            ? []
            : $this->sms->resolveCampaignRecipients($audience, $scope, is_scalar($scopeId) ? $scopeId : '', $purpose === 'fee_reminder');
        if ($manualPhones !== '') {
            foreach (preg_split('/[,;\r\n]+/', $manualPhones) ?: [] as $phone) {
                $phone = trim($phone);
                if ($phone !== '') $recipients[] = ['phone'=>$phone];
            }
        }
        $phoneList = array_values(array_filter(array_column($recipients, 'phone')));
        if (!$phoneList) {
            $_SESSION['sms_error'] = $audience === 'bom' || $audience === 'pta'
                ? 'No contacts with phone numbers are configured for that group. Add phone numbers below or configure staff contacts.'
                : 'No recipients with phone numbers match this selection.';
            $this->redirect('/messages');
        }

        $result = $this->sms->send($phoneList, $body, (int)$user['id']);
        $_SESSION[$result['success'] ? 'sms_success' : 'sms_error'] = $result['success']
            ? "AdvantaSMS accepted the message for {$result['count']} recipient(s)."
            : $result['message'];
        $this->redirect('/messages');
    }

    /** Send results notifications from the assessments page and return there. */
    public function sendAssessmentResults(): void
    {
        @set_time_limit(0);
        ignore_user_abort(true);
        $user = $this->auth->getCurrentUser();
        $role = strtolower((string)($user['role_name'] ?? ''));
        $canSend = str_contains($role, 'admin') || str_contains($role, 'head')
            || str_contains($role, 'principal') || $role === 'dean of studies';
        if (!$canSend || str_contains($role, 'parent') || str_contains($role, 'student')) {
            http_response_code(403);
            $this->redirect('/assessments');
        }

        $scope = (string)($_POST['scope'] ?? 'all');
        $scopeId = match ($scope) {
            'stream' => (int)($_POST['stream_id'] ?? 0),
            'grade' => (int)($_POST['grade_id'] ?? 0),
            'level' => (string)($_POST['level'] ?? ''),
            default => '',
        };
        $body = trim((string)($_POST['message'] ?? ''));
        if (!in_array($scope, ['all', 'stream', 'grade', 'level'], true)
            || ($scope === 'stream' && (int)$scopeId < 1)
            || ($scope === 'grade' && (int)$scopeId < 1)
            || ($scope === 'level' && !in_array($scopeId, ['pre_primary','lower_primary','upper_primary','junior_school'], true))) {
            $_SESSION['sms_error'] = 'Choose a valid results recipient group.';
            $this->redirect('/assessments');
        }
        if ($body === '' || mb_strlen($body) > 1000) {
            $_SESSION['sms_error'] = 'Enter a results message of 1 to 1,000 characters.';
            $this->redirect('/assessments');
        }

        $recipients = $this->sms->resolveCampaignRecipients('parents', $scope, $scopeId);
        $phones = array_values(array_filter(array_column($recipients, 'phone')));
        if (!$phones) {
            $_SESSION['sms_error'] = 'No parent phone numbers match that recipient group.';
            $this->redirect('/assessments');
        }

        $result = $this->sms->send($phones, $body, (int)$user['id']);
        $_SESSION[$result['success'] ? 'sms_success' : 'sms_error'] = $result['success']
            ? "AdvantaSMS accepted the results message for {$result['count']} recipient(s)."
            : $result['message'];
        $this->redirect('/assessments');
    }

    /** Send a notice for this specific exam to parents of the displayed scope. */
    public function sendExamResultsNotice(): void
    {
        @set_time_limit(0);
        ignore_user_abort(true);
        $user = $this->auth->getCurrentUser();
        $role = strtolower((string)($user['role_name'] ?? ''));
        $canSend = str_contains($role, 'admin') || str_contains($role, 'head')
            || str_contains($role, 'principal') || $role === 'dean of studies';
        $assessmentId = (int)($_POST['assessment_id'] ?? 0);
        $scope = (string)($_POST['scope'] ?? '');
        $scopeId = (int)($_POST['scope_id'] ?? 0);
        $returnTo = (string)($_POST['return_to'] ?? '');
        $returnUrl = match ($returnTo) {
            'messages' => '/messages',
            'sms' => '/sms',
            default => '/assessments/' . max(0, $assessmentId) . '/results?scope=' . rawurlencode($scope . ':' . $scopeId),
        };
        if (!$canSend || str_contains($role, 'parent') || str_contains($role, 'student')) {
            http_response_code(403);
            $this->redirect($returnUrl);
        }
        if ($assessmentId < 1 || !in_array($scope, ['stream', 'grade', 'all', 'student'], true)
            || ($scope !== 'all' && $scopeId < 1)) {
            $_SESSION['sms_error'] = 'Choose an exam and a valid results group.';
            $this->redirect($returnUrl);
        }
        $recipientPhone = trim((string)($_POST['recipient_phone'] ?? ''));
        if ($scope === 'student' && $recipientPhone === '') {
            $_SESSION['sms_error'] = 'Select one of the student’s saved parent or guardian phone numbers.';
            $this->redirect($returnUrl);
        }

        $assessment = $this->db->queryOne(
            'SELECT title, academic_year, term, assessment_type_id, assessment_date, grading_scale_id FROM assessments WHERE id=? AND tenant_id=?',
            [$assessmentId, $this->tenantManager->tenantId()]
        );
        if (!$assessment) {
            $_SESSION['sms_error'] = 'The selected assessment could not be found.';
            $this->redirect($returnUrl);
        }
        $scopeJoinFilter = match ($scope) {
            'stream' => ' AND c.stream_id=?',
            'grade' => ' AND c.grade_id=?',
            default => '',
        };
        $scopeStudentFilter = $scope === 'student' ? ' AND s.id=?' : '';
        $queryParams = in_array($scope, ['stream', 'grade'], true)
            ? [$scopeId, $assessmentId, $this->tenantManager->tenantId()]
            : [$assessmentId, $this->tenantManager->tenantId()];
        if ($scope === 'student') $queryParams[] = $scopeId;
        $rows = $this->db->query(
            "SELECT s.id AS student_id, s.admission_number, s.first_name, s.middle_name, s.last_name,
                    s.father_phone, s.mother_phone, s.guardian_phone,
                    sub.id AS subject_id, sub.code AS subject_code, sub.name AS subject_name,
                    COALESCE(NULLIF(a.max_score,0),NULLIF(at.max_score,0),100) AS max_score,
                    sm.id AS mark_id, sm.score, sm.percentage, sm.grade_code, sm.special_code, sm.is_missing, sm.is_irregular,
                    a.grading_scale_id,
                    COALESCE(fees.balance,0) AS fee_balance
             FROM assessments origin
             JOIN assessments a ON a.title=origin.title AND a.academic_year=origin.academic_year
                  AND a.term=origin.term AND a.assessment_type_id=origin.assessment_type_id
                  AND a.assessment_date <=> origin.assessment_date AND a.tenant_id=origin.tenant_id
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id{$scopeJoinFilter}
             JOIN students s ON s.grade_id=c.grade_id AND s.stream_id=c.stream_id
                  AND s.tenant_id=a.tenant_id AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
             JOIN subjects sub ON sub.id=a.subject_id AND sub.tenant_id=a.tenant_id
             JOIN assessment_types at ON at.id=a.assessment_type_id AND at.tenant_id=a.tenant_id
             LEFT JOIN student_marks sm ON sm.assessment_id=a.id AND sm.student_id=s.id AND sm.tenant_id=a.tenant_id AND sm.is_marked=1
             LEFT JOIN (SELECT tenant_id,student_id,SUM(GREATEST(balance,0)) AS balance FROM invoices WHERE status<>'Cancelled' GROUP BY tenant_id,student_id) fees
                  ON fees.student_id=s.id AND fees.tenant_id=s.tenant_id
             WHERE origin.id=? AND origin.tenant_id=?{$scopeStudentFilter}
               AND NOT EXISTS (SELECT 1 FROM elearning_online_exams legacy_exam WHERE legacy_exam.assessment_id=a.id)
             ORDER BY s.id, sub.name",
            $queryParams
        );

        if ($scope === 'student') {
            if (!$rows) {
                $_SESSION['sms_error'] = 'The selected student is not enrolled in the selected exam.';
                $this->redirect($returnUrl);
            }
            $availablePhones = [];
            foreach ($rows as $row) {
                foreach (['father_phone', 'mother_phone', 'guardian_phone'] as $field) {
                    $phone = trim((string)($row[$field] ?? ''));
                    if ($phone !== '') $availablePhones[] = $phone;
                }
            }
            if (!in_array($recipientPhone, array_unique($availablePhones), true)) {
                $_SESSION['sms_error'] = 'The selected phone number is not saved for this student’s parent or guardian.';
                $this->redirect($returnUrl);
            }
        }

        $students = [];
        $gradingScaleCounts = [];
        foreach ($rows as $row) {
            if (!empty($row['grading_scale_id'])) {
                $scaleId = (int)$row['grading_scale_id'];
                $gradingScaleCounts[$scaleId] = ($gradingScaleCounts[$scaleId] ?? 0) + 1;
            }
            $studentId = (int)$row['student_id'];
            if (!isset($students[$studentId])) {
                $phones = array_values(array_filter([(string)($row['father_phone'] ?? ''),(string)($row['mother_phone'] ?? ''),(string)($row['guardian_phone'] ?? '')], static fn(string $phone): bool => trim($phone) !== ''));
                if ($scope === 'student') $phones = [$recipientPhone];
                $students[$studentId] = [
                    'name' => trim($row['first_name'] . ' ' . ($row['middle_name'] ?? '') . ' ' . $row['last_name']),
                    'admission' => (string)$row['admission_number'],
                    'phones' => $phones,
                    'fee_balance' => (float)$row['fee_balance'], 'scores' => [], 'percentages' => [], 'has_performance' => false,
                ];
            }
            $subjectId = (int)$row['subject_id'];
            if (array_key_exists($subjectId, $students[$studentId]['scores'])) continue;
            $markExists = $row['mark_id'] !== null;
            $special = trim((string)($row['special_code'] ?? ''));
            if ($special === '' && !empty($row['is_missing'])) $special = 'X';
            if ($special === '' && !empty($row['is_irregular'])) $special = 'Y';
            $gradeCode = strtoupper(trim((string)($row['grade_code'] ?? '')));
            $shownMark = '—';
            if ($markExists) {
                if ($special !== '') $shownMark = $special;
                elseif ($row['score'] !== null) {
                    $shownMark = rtrim(rtrim(number_format((float)$row['score'], 2, '.', ''), '0'), '.');
                    if ($gradeCode !== '') $shownMark .= ' ' . $gradeCode;
                } elseif ($gradeCode !== '') $shownMark = $gradeCode;
            }
            $code = trim((string)($row['subject_code'] ?? '')) ?: trim((string)$row['subject_name']);
            $students[$studentId]['scores'][] = $code . ' ' . $shownMark;
            if ($shownMark !== '—' && !in_array($gradeCode, ['X','Y'], true) && !in_array($special, ['X','Y'], true)) {
                $students[$studentId]['has_performance'] = true;
            }
            if ($markExists && $special === '' && !in_array($gradeCode, ['X','Y'], true)) {
                if ($row['percentage'] !== null) $students[$studentId]['percentages'][] = (float)$row['percentage'];
                elseif ($row['score'] !== null && (float)$row['max_score'] > 0) {
                    $students[$studentId]['percentages'][] = ((float)$row['score'] / (float)$row['max_score']) * 100;
                }
            }
        }

        $personalized = [];
        $withoutPerformance = 0;
        foreach ($students as $student) {
            if (!$student['has_performance']) { $withoutPerformance++; continue; }
            $average = $student['percentages'] ? array_sum($student['percentages']) / count($student['percentages']) : null;
            $performance = implode(', ', $student['scores']);
            $averageText = $average === null ? 'N/A' : number_format($average, 1) . '%';
            $gradingScaleId = (int)($assessment['grading_scale_id'] ?? 0);
            if ($gradingScaleId < 1 && $gradingScaleCounts) {
                arsort($gradingScaleCounts);
                $gradingScaleId = (int)array_key_first($gradingScaleCounts);
            }
            $overallGrade = null;
            if ($average !== null && $gradingScaleId > 0) {
                $overallGrade = $this->db->queryOne(
                    'SELECT grade_code, grade_name FROM grading_scale_ranges WHERE grading_scale_id=? AND ? BETWEEN min_score AND max_score ORDER BY min_score DESC LIMIT 1',
                    [$gradingScaleId, $average]
                );
            }
            $overallGradeText = $overallGrade
                ? trim((string)$overallGrade['grade_code'] . (!empty($overallGrade['grade_name']) ? ' - ' . $overallGrade['grade_name'] : ''))
                : 'Not available';
            $body = sprintf(
                '%s (%s) %s results: %s. Average %s. Overall score %s; overall grade %s. Fee balance KES %s.',
                $student['name'], $student['admission'], (string)$assessment['title'], $performance,
                $averageText, $averageText, $overallGradeText, number_format($student['fee_balance'], 2)
            );
            $personalized[] = ['phones' => $student['phones'], 'message' => $body];
        }
        if (!$personalized) {
            $_SESSION['sms_error'] = 'No student with recorded performance and a valid guardian contact was found in this results group.';
            $this->redirect($returnUrl);
        }
        $result = $this->sms->sendPersonalized($personalized, (int)$user['id']);
        $notice = $result['message'];
        if ($withoutPerformance > 0) $notice .= " {$withoutPerformance} student(s) without recorded performance were skipped.";
        $_SESSION[$result['success'] ? 'sms_success' : 'sms_error'] = $notice;
        $this->redirect($returnUrl);
    }

    public function getConversation(): void
    {
        $user = $this->auth->getCurrentUser();
        $conversationId = (int)($_GET['conversation_id'] ?? 0);
        
        if (!$conversationId) {
            $this->json(['error' => 'Conversation ID required'], 400);
        }

        // Verify user has access to this conversation
        $conv = $this->db->queryOne(
            "SELECT id,user_1_id,user_2_id FROM conversations WHERE id = ? AND (user_1_id = ? OR user_2_id = ?)",
            [$conversationId, $user['id'], $user['id']]
        );

        if (!$conv) {
            $this->json(['error' => 'Not authorized'], 403);
        }

        $otherUserId = (int)$conv['user_1_id'] === (int)$user['id'] ? (int)$conv['user_2_id'] : (int)$conv['user_1_id'];
        if (!$this->messages->canMessageUser((int)$user['id'], $otherUserId)) {
            $this->json(['error' => 'This account is not allowed to access that conversation.'], 403);
        }

        $conversationMessages = $this->messages->getConversationMessages($conversationId, 100);
        
        // Mark all messages as read for this user
        $this->messages->markConversationAsRead($conversationId, (int)$user['id']);

        $this->json([
            'success' => true,
            'messages' => $conversationMessages
        ]);
    }

    public function sendMessage(): void
    {
        $user = $this->auth->getCurrentUser();
        $userId = (int)$user['id'];
        $conversationId = (int)($_POST['conversation_id'] ?? 0);
        $recipientId = (int)($_POST['recipient_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        $subject = trim($_POST['subject'] ?? '');

        if (!$conversationId && !$recipientId) {
            $this->json(['error' => 'Conversation or recipient required'], 400);
            return;
        }

        if (!$body) {
            $this->json(['error' => 'Message body cannot be empty'], 400);
            return;
        }

        try {
            if ($recipientId && !$this->messages->canMessageUser($userId, $recipientId)) {
                $this->json(['error' => 'You cannot message this account.'], 403);
                return;
            }
            if (!$conversationId) {
                $conversationId = $this->messages->getOrCreateConversation($userId, $recipientId);
            }

            // Verify access to conversation
            $conv = $this->db->queryOne(
                "SELECT user_1_id, user_2_id FROM conversations WHERE id = ? AND is_active=TRUE",
                [$conversationId]
            );

            if (!$conv || (!($conv['user_1_id'] == $userId || $conv['user_2_id'] == $userId))) {
                $this->json(['error' => 'Not authorized'], 403);
                return;
            }

            $otherUserId = (int)$conv['user_1_id'] === $userId ? (int)$conv['user_2_id'] : (int)$conv['user_1_id'];
            if ($recipientId && $recipientId !== $otherUserId) {
                $this->json(['error' => 'The recipient is not part of this conversation.'], 403);
                return;
            }
            $recipientId = $otherUserId;
            if (!$this->messages->canMessageUser($userId, $recipientId)) {
                $this->json(['error' => 'You cannot message this account.'], 403);
                return;
            }

            $messageId = $this->messages->sendMessage($conversationId, $userId, $recipientId, $body, $subject);

            $this->json([
                'success' => true,
                'message_id' => $messageId,
                'created_at' => date('d M Y H:i')
            ]);
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function startConversation(): void
    {
        $user = $this->auth->getCurrentUser();
        $userId = (int)$user['id'];
        $withUserId = (int)($_POST['user_id'] ?? 0);

        if (!$withUserId) {
            $this->json(['error' => 'User ID required'], 400);
            return;
        }

        // Verify user exists
        $targetUser = $this->db->queryOne("SELECT id FROM users WHERE id = ?", [$withUserId]);
        if (!$targetUser) {
            $this->json(['error' => 'User not found'], 404);
            return;
        }

        if (!$this->messages->canMessageUser($userId, $withUserId)) {
            $this->json(['error' => 'You cannot start a conversation with this account.'], 403);
            return;
        }

        $conversationId = $this->messages->getOrCreateConversation($userId, $withUserId);

        $this->json([
            'success' => true,
            'conversation_id' => $conversationId
        ]);
    }

    public function deleteConversation(): void
    {
        $user = $this->auth->getCurrentUser();
        $conversationId = (int)($_POST['conversation_id'] ?? 0);

        if (!$conversationId) {
            $this->json(['error' => 'Conversation ID required'], 400);
            return;
        }

        // Verify access
        $conv = $this->db->queryOne(
            "SELECT id,user_1_id,user_2_id FROM conversations WHERE id = ? AND (user_1_id = ? OR user_2_id = ?)",
            [$conversationId, $user['id'], $user['id']]
        );

        if (!$conv) {
            $this->json(['error' => 'Not authorized'], 403);
            return;
        }

        $otherUserId = (int)$conv['user_1_id'] === (int)$user['id'] ? (int)$conv['user_2_id'] : (int)$conv['user_1_id'];
        if (!$this->messages->canMessageUser((int)$user['id'], $otherUserId)) {
            $this->json(['error' => 'Not authorized'], 403);
            return;
        }

        $this->messages->deleteConversation($conversationId);

        $this->json(['success' => true]);
    }

    public function announcements(): string
    {
        $user = $this->auth->getCurrentUser();
        $announcements = $this->visibleAnnouncements($user, 100);
        $canPublish = $this->permissions->can('communication.manage');
        $announcementMessage = $_SESSION['announcement_message'] ?? null;
        unset($_SESSION['announcement_message']);
        return $this->view('communication/announcements', compact('user', 'announcements', 'canPublish', 'announcementMessage'));
    }

    public function notifications(): string
    {
        $user = $this->auth->getCurrentUser();
        $notifications = $this->visibleAnnouncements($user, 100);
        $unreadCount = $this->unreadAnnouncementCount($user);
        $_SESSION['portal_notification_counts'][(int)$user['id']] = $unreadCount;
        return $this->view('communication/notifications', compact('user', 'notifications', 'unreadCount'));
    }

    public function postAnnouncement(): never
    {
        $user = $this->auth->getCurrentUser();
        $title = trim((string)($_POST['title'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $audience = strtolower(trim((string)($_POST['audience'] ?? 'all')));
        $priority = strtolower(trim((string)($_POST['priority'] ?? 'normal')));
        if ($title === '' || mb_strlen($title) > 180 || $body === '' || mb_strlen($body) > 10000
            || !in_array($audience, ['all','teacher','parent','student'], true)
            || !in_array($priority, ['normal','high','urgent'], true)) {
            $_SESSION['announcement_message'] = ['type' => 'error', 'text' => 'Enter a title, message, valid audience, and priority.'];
            $this->redirect('/announcements');
        }
        $this->db->execute(
            'INSERT INTO school_announcements (tenant_id, title, body, audience, priority, created_by, published_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [$this->tenantManager->tenantId(), $title, $body, $audience, $priority, (int)$user['id']]
        );
        $announcementId = (int)$this->db->lastInsertId();
        $this->db->execute(
            'INSERT INTO audit_logs (user_id, action, description, metadata, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)',
            [(int)$user['id'], 'announcement.published', 'Published a school portal notification.', json_encode(['announcement_id' => $announcementId, 'audience' => $audience]), $_SERVER['REMOTE_ADDR'] ?? null, substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]
        );
        $_SESSION['announcement_message'] = ['type' => 'success', 'text' => 'Announcement published and delivered to the selected portals.'];
        $this->redirect('/announcements');
    }

    public function markAnnouncementRead(): never
    {
        $user = $this->auth->getCurrentUser();
        $id = (int)$this->input('id', 0);
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        $audience = str_contains($role, 'teacher') || $role === 'admin' ? 'teacher' : (str_contains($role, 'parent') ? 'parent' : (str_contains($role, 'student') ? 'student' : 'all'));
        $this->db->execute(
            "INSERT INTO school_announcement_reads (tenant_id, announcement_id, user_id, read_at)
             SELECT tenant_id, id, ?, NOW() FROM school_announcements
             WHERE id=? AND tenant_id=? AND is_active=1 AND audience IN ('all', ?) AND published_at<=NOW()
             ON DUPLICATE KEY UPDATE read_at=VALUES(read_at)",
            [(int)$user['id'], $id, $this->tenantManager->tenantId(), $audience]
        );
        $_SESSION['portal_notification_counts'][(int)$user['id']] = $this->unreadAnnouncementCount($user);
        $this->redirect('/notifications');
    }

    private function unreadAnnouncementCount(array $user): int
    {
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        $audience = str_contains($role, 'teacher') || $role === 'admin' ? 'teacher' : (str_contains($role, 'parent') ? 'parent' : (str_contains($role, 'student') ? 'student' : 'all'));
        return (int)($this->db->queryOne(
            "SELECT COUNT(*) AS total FROM school_announcements a
            LEFT JOIN school_announcement_reads r ON r.announcement_id=a.id AND r.tenant_id=a.tenant_id AND r.user_id=?
             WHERE a.is_active=1 AND a.audience IN ('all', ?) AND a.published_at<=NOW()
              AND a.tenant_id=? AND (a.expires_at IS NULL OR a.expires_at>NOW()) AND r.announcement_id IS NULL",
            [(int)$user['id'], $audience, $this->tenantManager->tenantId()]
        )['total'] ?? 0);
    }

    private function visibleAnnouncements(array $user, int $limit): array
    {
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        $audience = str_contains($role, 'teacher') || $role === 'admin' ? 'teacher' : (str_contains($role, 'parent') ? 'parent' : (str_contains($role, 'student') ? 'student' : 'all'));
        return $this->db->query(
            "SELECT a.id,a.title,a.body,a.audience,a.priority,a.published_at,
                    CONCAT(u.first_name,' ',u.last_name) AS sender_name,
                    (r.announcement_id IS NOT NULL) AS is_read
             FROM school_announcements a
             LEFT JOIN school_announcement_reads r ON r.announcement_id=a.id AND r.tenant_id=a.tenant_id AND r.user_id=?
             LEFT JOIN users u ON u.id=a.created_by AND u.tenant_id=a.tenant_id
             WHERE a.is_active=1 AND a.audience IN ('all', ?) AND a.published_at<=NOW()
               AND a.tenant_id=? AND (a.expires_at IS NULL OR a.expires_at>NOW())
             ORDER BY a.published_at DESC,a.id DESC LIMIT ?",
            [(int)$user['id'], $audience, $this->tenantManager->tenantId(), $limit]
        );
    }

    public function sms(): string
    {
        $user    = $this->auth->getCurrentUser();
        $classes = $this->db->query(
            "SELECT s.id, CONCAT(g.name,' ',s.name) AS label FROM streams s JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             WHERE s.tenant_id=? ORDER BY g.level,s.name",
            [$this->tenantManager->tenantId()]
        );
        $role = strtolower((string)($user['role_name'] ?? ''));
        $canSendResults = str_contains($role, 'admin') || str_contains($role, 'head')
            || str_contains($role, 'principal') || $role === 'dean of studies';
        $assessments = $canSendResults ? $this->db->query(
            "SELECT MIN(a.id) AS id, a.title, a.academic_year, a.term, a.assessment_date, at.name AS assessment_type
             FROM assessments a
             JOIN assessment_types at ON at.id=a.assessment_type_id AND at.tenant_id=a.tenant_id
             WHERE a.tenant_id=?
             GROUP BY a.title, a.academic_year, a.term, a.assessment_type_id, a.assessment_date, at.name
             ORDER BY a.assessment_date DESC, MIN(a.id) DESC
             LIMIT 100",
            [$this->tenantManager->tenantId()]
        ) : [];
        $history = $this->db->query(
            "SELECT sl.*, CONCAT(u.first_name,' ',u.last_name) AS sender_name
             FROM sms_logs sl LEFT JOIN users u ON u.id=sl.sent_by AND u.tenant_id=sl.tenant_id
             WHERE sl.tenant_id=? ORDER BY sl.created_at DESC LIMIT 50",
            [$this->tenantManager->tenantId()]
        );
        $stats = $this->db->queryOne(
            "SELECT
                SUM(DATE(created_at)=CURDATE()) today,
                SUM(MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())) this_month,
                ROUND(SUM(status='sent')/NULLIF(COUNT(*),0)*100,1) delivery_rate,
                SUM(status='failed') failed
             FROM sms_logs WHERE tenant_id=?",
            [$this->tenantManager->tenantId()]
        );
        return $this->view('communication/sms', compact('user','classes','history','stats','assessments','canSendResults'));
    }

    public function searchSmsStudents(): void
    {
        $query = trim((string)$this->input('q', ''));
        if (mb_strlen($query) < 2) $this->json(['students' => []]);
        $like = '%' . $query . '%';
        $students = $this->db->query(
            "SELECT id, CONCAT_WS(' ', first_name, NULLIF(middle_name,''), last_name) AS name,
                    admission_number, father_phone, mother_phone, guardian_phone
             FROM students
             WHERE tenant_id=? AND deleted_at IS NULL AND status='Active' AND is_active=1
               AND (first_name LIKE ? OR middle_name LIKE ? OR last_name LIKE ? OR admission_number LIKE ?)
             ORDER BY first_name, last_name LIMIT 12",
            [$this->tenantManager->tenantId(), $like, $like, $like, $like]
        );
        $this->json(['students' => array_map(static function (array $student): array {
            $contacts = [];
            foreach (['Father' => 'father_phone', 'Mother' => 'mother_phone', 'Guardian' => 'guardian_phone'] as $label => $key) {
                $phone = trim((string)($student[$key] ?? ''));
                if ($phone !== '') $contacts[] = ['label' => $label, 'phone' => $phone];
            }
            return [
                'id' => (int)$student['id'],
                'name' => (string)$student['name'],
                'admission_number' => (string)$student['admission_number'],
                'contacts' => $contacts,
            ];
        }, $students)]);
    }

    public function sendSms(): void
    {
        @set_time_limit(0);
        ignore_user_abort(true);
        $user     = $this->auth->getCurrentUser();
        $group    = $_POST['group']   ?? 'all_parents';
        $classId  = (int)($_POST['class_id'] ?? 0);
        $message  = trim($_POST['message'] ?? '');
        $phones   = $_POST['phones']  ?? '';   // manual comma-separated
        $singlePhone = trim((string)($_POST['single_phone'] ?? ''));

        if (!$message) {
            $_SESSION['sms_error'] = 'Message cannot be empty.';
            $this->redirect('/sms');
        }

        if ($group === 'single') {
            if ($singlePhone === '') {
                $_SESSION['sms_error'] = 'Search for a student contact or enter a phone number.';
                $this->redirect('/sms');
            }
            $phoneList = [$singlePhone];
        } elseif ($phones) {
            $phoneList = array_map('trim', explode(',', $phones));
        } else {
            $rows      = $this->sms->resolveRecipients($group, $classId);
            $phoneList = array_column($rows, 'phone');
        }

        $result = $this->sms->send($phoneList, $message, (int)$user['id']);

        if ($result['success']) {
            $_SESSION['sms_success'] = "AdvantaSMS accepted the message for {$result['count']} recipient(s).";
        } else {
            $_SESSION['sms_error'] = $result['message'];
        }
        $this->redirect('/sms');
    }
}
