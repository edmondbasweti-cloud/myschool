<?php
declare(strict_types=1);
namespace E2060\Services;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use RuntimeException;

class SmsService
{
    private string $apiKey;
    private string $partnerId;
    private string $senderId;
    private string $apiUrl;

    public function __construct(private Database $db, private TenantManager $tenantManager)
    {
        $this->apiKey   = $_ENV['SMS_API_KEY']   ?? '';
        $this->partnerId = trim($_ENV['SMS_PARTNER_ID'] ?? '');
        $this->senderId = $_ENV['SMS_SENDER_ID'] ?? 'SCHOOL';
        $this->apiUrl   = $_ENV['SMS_API_URL']   ?? 'https://quicksms.advantasms.com/api/services/sendsms/';
    }

    /** Send to one or more phone numbers. Returns ['success'=>bool,'message'=>string,'count'=>int] */
    public function send(array $phones, string $message, int $sentBy): array
    {
        $tenantId = $this->tenantManager->tenantId();
        $this->assertSenderTenant($sentBy, $tenantId);
        $inputPhoneCount = count($phones);
        $phones  = array_filter(array_map([$this, 'normalizePhone'], $phones));
        $invalidPhoneCount = $inputPhoneCount - count($phones);
        $phones  = array_values(array_unique($phones));
        if (empty($phones)) {
            $message = 'No valid mobile numbers. Check the recipient contact details.';
            if ($invalidPhoneCount > 0) $message .= " {$invalidPhoneCount} invalid number(s) skipped.";
            return ['success' => false, 'message' => $message, 'count' => 0, 'failed' => 0];
        }
        if ($this->apiKey === '' || $this->partnerId === '') {
            return ['success' => false, 'message' => 'AdvantaSMS API key and Partner ID must be configured.', 'count' => 0];
        }
        if (!preg_match('#^https://quicksms\.advantasms\.com/api/services/sendsms/?$#i', $this->apiUrl)
            || trim($this->senderId) === '') {
            return ['success' => false, 'message' => 'Configure the official AdvantaSMS sendsms URL and a registered Sender ID.', 'count' => 0];
        }
        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'The PHP cURL extension is required to send SMS.', 'count' => 0];
        }

        $sent = 0;
        $failed = 0;
        $sentPhones = [];
        $failedPhones = [];
        $lastError = '';
        // AdvantaSMS accepts at most 1,000 comma-separated recipients per request.
        foreach (array_chunk($phones, 1000) as $batch) {
            $payload = json_encode([
                'apikey' => $this->apiKey,
                'partnerID' => $this->partnerId,
                'message' => $message,
                'shortcode' => $this->senderId,
                'mobile' => implode(',', $batch),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ch = curl_init($this->apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $response = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            $decoded = is_string($response) ? json_decode($response, true) : null;
            $providerError = $this->providerErrorDescription($decoded, (string)$response, $httpCode);
            $responses = is_array($decoded) && isset($decoded['responses']) && is_array($decoded['responses'])
                ? $decoded['responses'] : [];
            $byPhone = [];
            foreach ($responses as $item) {
                if (!is_array($item)) continue;
                $responsePhone = $this->normalizePhone((string)($item['mobile'] ?? ''));
                if ($responsePhone !== '') $byPhone[$responsePhone] = $item;
            }

            foreach ($batch as $phone) {
                $item = $byPhone[$phone] ?? null;
                $code = is_array($item) ? (int)($item['response-code'] ?? $item['respose-code'] ?? 0) : 0;
                $ok = !$error && $httpCode >= 200 && $httpCode < 300 && $code === 200;
                $status = $ok ? 'sent' : 'failed';
                $sent += $ok ? 1 : 0;
                $failed += $ok ? 0 : 1;
                if ($ok) $sentPhones[] = $phone;
                else $failedPhones[] = $phone;
                if (!$ok) {
                    $description = is_array($item)
                        ? (string)($item['response-description'] ?? '')
                        : (is_array($decoded) ? (string)($decoded['response-description'] ?? '') : '');
                    $lastError = $error ?: ($description !== '' ? $description : $providerError);
                }
                $logResponse = is_array($item) ? json_encode($item, JSON_UNESCAPED_UNICODE) : (string)($response ?: $error);
                $lastError = $this->redactSecrets($lastError);
                $logResponse = $this->redactSecrets((string)$logResponse);
                $this->db->execute(
                    "INSERT INTO sms_logs (tenant_id, phone, message, status, api_response, sent_by) VALUES (?,?,?,?,?,?)",
                    [$tenantId, $phone, $message, $status, mb_substr((string)$logResponse, 0, 60000), $sentBy]
                );
            }
        }

        $success = $sent > 0 && $failed === 0;
        $skippedNote = $invalidPhoneCount > 0 ? " {$invalidPhoneCount} invalid number(s) skipped." : '';
        $messageText = $success
            ? "AdvantaSMS accepted {$sent} message(s)." . $skippedNote
            : ($sent > 0
                ? "AdvantaSMS accepted {$sent} of " . count($phones) . ' messages; ' . $failed . ' failed. ' . $lastError . $skippedNote
                : 'AdvantaSMS did not accept the message(s). ' . $lastError . $skippedNote);
        return [
            'success' => $success,
            'message' => $messageText,
            'count' => $sent,
            'failed' => $failed,
            'sent_phones' => $sentPhones,
            'failed_phones' => $failedPhones,
        ];
    }

    /** Send one individually composed SMS per recipient using AdvantaSMS Send Bulk. */
    public function sendPersonalized(array $messages, int $sentBy): array
    {
        $tenantId = $this->tenantManager->tenantId();
        $this->assertSenderTenant($sentBy, $tenantId);
        $prepared = [];
        $invalidPhoneCount = 0;
        foreach ($messages as $entry) {
            $phone = '';
            $phoneCandidates = $entry['phones'] ?? [$entry['phone'] ?? ''];
            foreach ((array)$phoneCandidates as $candidate) {
                $phone = $this->normalizePhone((string)$candidate);
                if ($phone !== '') break;
            }
            $body = trim((string)($entry['message'] ?? ''));
            if ($phone === '' || $body === '') { $invalidPhoneCount++; continue; }
            $prepared[] = ['phone' => $phone, 'message' => $body];
        }
        if (!$prepared) {
            return ['success' => false, 'message' => 'No valid recipient phone numbers with exam results were found. ' . $invalidPhoneCount . ' invalid number(s) skipped.', 'count' => 0, 'failed' => 0];
        }
        if ($this->apiKey === '' || $this->partnerId === '') {
            return ['success' => false, 'message' => 'AdvantaSMS API key and Partner ID must be configured.', 'count' => 0, 'failed' => count($prepared)];
        }
        if (!preg_match('#^https://quicksms\.advantasms\.com/api/services/sendsms/?$#i', $this->apiUrl) || trim($this->senderId) === '') {
            return ['success' => false, 'message' => 'Configure the official AdvantaSMS sendsms URL and a registered Sender ID.', 'count' => 0, 'failed' => count($prepared)];
        }
        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'The PHP cURL extension is required to send SMS.', 'count' => 0, 'failed' => count($prepared)];
        }

        $endpoint = preg_replace('#sendsms/?$#i', 'sendbulk', $this->apiUrl);
        $sent = 0;
        $failed = 0;
        $lastError = '';
        foreach (array_chunk($prepared, 1000) as $batchIndex => $batch) {
            $smsList = [];
            foreach ($batch as $index => $entry) {
                $smsList[] = [
                    'partnerID' => $this->partnerId,
                    'apikey' => $this->apiKey,
                    'pass_type' => 'plain',
                    'clientsmsid' => ($batchIndex * 1000) + $index + 1,
                    'mobile' => $entry['phone'],
                    'message' => $entry['message'],
                    'shortcode' => $this->senderId,
                ];
            }
            $payload = json_encode(['count' => count($smsList), 'smslist' => $smsList], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $response = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            $decoded = is_string($response) ? json_decode($response, true) : null;
            $responses = is_array($decoded) && is_array($decoded['responses'] ?? null) ? $decoded['responses'] : [];
            $byClientId = [];
            $byPhone = [];
            foreach ($responses as $item) {
                if (!is_array($item)) continue;
                if (isset($item['clientsmsid'])) $byClientId[(string)$item['clientsmsid']] = $item;
                $responsePhone = $this->normalizePhone((string)($item['mobile'] ?? ''));
                if ($responsePhone !== '') $byPhone[$responsePhone][] = $item;
            }
            $providerError = $this->providerErrorDescription($decoded, (string)$response, $httpCode);
            foreach ($batch as $index => $entry) {
                $clientId = (string)(($batchIndex * 1000) + $index + 1);
                $item = $byClientId[$clientId] ?? null;
                if ($item === null && !empty($byPhone[$entry['phone']])) $item = array_shift($byPhone[$entry['phone']]);
                $code = is_array($item) ? (int)($item['response-code'] ?? $item['respose-code'] ?? 0) : 0;
                $ok = !$error && $httpCode >= 200 && $httpCode < 300 && $code === 200;
                $sent += $ok ? 1 : 0;
                $failed += $ok ? 0 : 1;
                if (!$ok) $lastError = $error ?: (string)($item['response-description'] ?? $providerError);
                $logResponse = is_array($item) ? json_encode($item, JSON_UNESCAPED_UNICODE) : (string)($response ?: $error);
                $lastError = $this->redactSecrets($lastError);
                $logResponse = $this->redactSecrets((string)$logResponse);
                $this->db->execute(
                    'INSERT INTO sms_logs (tenant_id, phone, message, status, api_response, sent_by) VALUES (?,?,?,?,?,?)',
                    [$tenantId, $entry['phone'], $entry['message'], $ok ? 'sent' : 'failed', mb_substr((string)$logResponse, 0, 60000), $sentBy]
                );
            }
        }
        $success = $sent > 0 && $failed === 0;
        $skippedNote = $invalidPhoneCount > 0 ? " {$invalidPhoneCount} invalid number(s) skipped." : '';
        $message = $success
            ? "AdvantaSMS accepted {$sent} personalized results message(s)." . $skippedNote
            : ($sent > 0
                ? "AdvantaSMS accepted {$sent} of " . count($prepared) . " personalized messages; {$failed} failed. {$lastError}{$skippedNote}"
                : "AdvantaSMS did not accept the personalized messages. {$lastError}{$skippedNote}");
        return ['success' => $success, 'message' => $message, 'count' => $sent, 'failed' => $failed, 'skipped' => $invalidPhoneCount];
    }

    /** Check credentials and available credits without sending a billable SMS. */
    public function checkBalance(): array
    {
        $this->apiKey = $_ENV['SMS_API_KEY'] ?? '';
        $this->partnerId = trim($_ENV['SMS_PARTNER_ID'] ?? '');
        $this->senderId = $_ENV['SMS_SENDER_ID'] ?? 'SCHOOL';
        $this->apiUrl = $_ENV['SMS_API_URL'] ?? 'https://quicksms.advantasms.com/api/services/sendsms/';
        if ($this->apiKey === '' || $this->partnerId === '') {
            return ['success' => false, 'message' => 'Enter the AdvantaSMS API key and Partner ID first.'];
        }
        if (!preg_match('#^https://quicksms\.advantasms\.com/api/services/sendsms/?$#i', $this->apiUrl)) {
            return ['success' => false, 'message' => 'Configure the official AdvantaSMS sendsms endpoint first.'];
        }
        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'The PHP cURL extension is required to connect to AdvantaSMS.'];
        }
        $url = preg_replace('#/sendsms/?$#i', '/getbalance/', $this->apiUrl);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['apikey' => $this->apiKey, 'partnerID' => $this->partnerId]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        $data = is_string($response) ? json_decode($response, true) : null;
        if ($error || $httpCode < 200 || $httpCode >= 300 || !is_array($data) || (int)($data['response-code'] ?? 0) !== 200) {
            $detail = is_array($data) ? (string)($data['response-description'] ?? '') : '';
            $message = $error ?: ($detail ?: 'AdvantaSMS connection or credentials check failed (HTTP ' . $httpCode . ').');
            return ['success' => false, 'message' => $this->redactSecrets($message)];
        }
        return ['success' => true, 'message' => 'Connected to AdvantaSMS. Available SMS credits: ' . (string)($data['credit'] ?? 'unknown') . '.'];
    }

    /** Resolve recipient group to phone numbers */
    public function resolveRecipients(string $group, int $classId = 0): array
    {
        return match($group) {
            'all_parents' => $this->db->query(
                "SELECT COALESCE(NULLIF(father_phone,''), NULLIF(mother_phone,''), guardian_phone) phone
                 FROM students WHERE tenant_id=? AND deleted_at IS NULL AND status='Active'",
                [$this->tenantManager->tenantId()]
            ),
            'all_students' => [],  // students rarely have phones; extend as needed
            default => $classId ? $this->db->query(
                "SELECT COALESCE(NULLIF(father_phone,''), NULLIF(mother_phone,''), guardian_phone) phone
                 FROM students WHERE stream_id=? AND tenant_id=? AND deleted_at IS NULL AND status='Active'",
                [$classId, $this->tenantManager->tenantId()]
            ) : [],
        };
    }

    /** Resolve recipients for the bulk communication center. */
    public function resolveCampaignRecipients(string $audience, string $scope = 'all', string|int $scopeId = 0, bool $feesOnly = false): array
    {
        if ($audience === 'parents') {
            $where = ["s.deleted_at IS NULL", "s.status='Active'", 's.is_active=1'];
            $params = [$this->tenantManager->tenantId()];
            if ($scope === 'stream') {
                if ($scopeId < 1) return [];
                $where[] = 's.stream_id=?';
                $params[] = $scopeId;
            } elseif ($scope === 'grade') {
                if ($scopeId < 1) return [];
                $where[] = 's.grade_id=?';
                $params[] = $scopeId;
            } elseif ($scope === 'level') {
                $levels = [
                    'pre_primary' => [1,3],
                    'lower_primary' => [4,6],
                    'upper_primary' => [7,9],
                    'junior_school' => [10,12],
                ];
                if (!isset($levels[(string)$scopeId])) return [];
                [$minLevel, $maxLevel] = $levels[(string)$scopeId];
                $where[] = 'g.level BETWEEN ? AND ?';
                $params[] = $minLevel;
                $params[] = $maxLevel;
            }
            if ($feesOnly) $where[] = 'COALESCE(inv.balance,0)>0';
            return $this->db->query(
                'SELECT COALESCE(NULLIF(s.father_phone,\'\'),NULLIF(s.mother_phone,\'\'),NULLIF(s.guardian_phone,\'\')) AS phone,
                        CONCAT(s.first_name,\' \',s.last_name) AS recipient_name, COALESCE(inv.balance,0) AS outstanding
                 FROM students s JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
                 LEFT JOIN (SELECT tenant_id,student_id,SUM(GREATEST(balance,0)) AS balance FROM invoices GROUP BY tenant_id,student_id) inv
                   ON inv.student_id=s.id AND inv.tenant_id=s.tenant_id
                 WHERE s.tenant_id=? AND ' . implode(' AND ', $where),
                $params
            );
        }

        if ($audience === 'teachers') {
            return $this->db->query(
                'SELECT t.phone_number AS phone, CONCAT(u.first_name,\' \',u.last_name) AS recipient_name
                 FROM teachers t JOIN users u ON u.id=t.user_id
                 WHERE t.tenant_id=? AND u.tenant_id=t.tenant_id
                   AND t.is_active=1 AND u.is_active=1 AND t.phone_number IS NOT NULL AND t.phone_number<>\'\'',
                [$this->tenantManager->tenantId()]
            );
        }

        if (in_array($audience, ['bom','pta'], true)) {
            $rolePattern = $audience === 'bom' ? '%BOM%' : '%PTA%';
            $boardPattern = $audience === 'bom' ? '%Board%' : '%Parent-Teacher%';
            return $this->db->query(
                'SELECT t.phone_number AS phone, CONCAT(u.first_name,\' \',u.last_name) AS recipient_name
                 FROM users u JOIN roles r ON r.id=u.role_id JOIN teachers t ON t.user_id=u.id
                 WHERE u.tenant_id=? AND t.tenant_id=u.tenant_id
                   AND u.is_active=1 AND t.is_active=1 AND t.phone_number IS NOT NULL AND t.phone_number<>\'\'
                   AND (r.name LIKE ? OR r.name LIKE ?)',
                [$this->tenantManager->tenantId(),$rolePattern,$boardPattern]
            );
        }

        return [];
    }

    private function assertSenderTenant(int $senderId, int $tenantId): void
    {
        if (!$this->db->queryOne('SELECT id FROM users WHERE id=? AND tenant_id=?', [$senderId, $tenantId])) {
            throw new RuntimeException('SMS sender does not belong to the current tenant.');
        }
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (strlen($phone) === 9) $phone = '254' . $phone;
        elseif (strlen($phone) === 10 && str_starts_with($phone, '0')) $phone = '254' . substr($phone, 1);
        if (str_starts_with($phone, '254')) {
            return preg_match('/^254(?:7|1)\d{8}$/', $phone) ? $phone : '';
        }
        // Preserve structurally valid international E.164 numbers outside Kenya.
        return preg_match('/^[1-9]\d{7,14}$/', $phone) ? $phone : '';
    }

    /** Extract a readable rejection reason without ever echoing request credentials. */
    private function providerErrorDescription(mixed $decoded, string $response, int $httpCode): string
    {
        if (is_array($decoded)) {
            foreach (['response-description', 'message', 'error_description', 'detail', 'error', 'errors'] as $key) {
                if (!array_key_exists($key, $decoded)) continue;
                $value = $decoded[$key];
                if (is_scalar($value)) {
                    $text = $this->redactSecrets(trim((string)$value));
                    if ($text !== '') return mb_substr($text, 0, 300);
                } elseif (is_array($value)) {
                    $text = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    if (is_string($text) && $text !== '') return mb_substr($this->redactSecrets($text), 0, 300);
                }
            }
        }

        $text = trim(preg_replace('/\s+/', ' ', strip_tags($response)) ?? '');
        $text = $this->redactSecrets($text);
        if ($text !== '') return mb_substr($text, 0, 300);
        return $httpCode >= 400
            ? 'HTTP ' . $httpCode . ' from AdvantaSMS; the provider returned no readable error detail.'
            : 'Provider did not confirm delivery acceptance.';
    }

    private function redactSecrets(string $text): string
    {
        foreach ([$this->apiKey, $this->partnerId] as $secret) {
            if ($secret === '') continue;
            foreach (array_unique([$secret, rawurlencode($secret), urlencode($secret)]) as $variant) {
                if ($variant !== '') $text = str_replace($variant, '[redacted]', $text);
            }
        }
        return $text;
    }
}
