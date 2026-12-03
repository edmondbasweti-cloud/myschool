<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\AuthService;
use E2060\Services\ExcelExportService;
use E2060\Services\PdfExportService;
use E2060\Services\PermissionService;
use E2060\Services\TransportService;
use E2060\Services\SmsService;
use RuntimeException;

class TransportController extends Controller
{
    public function __construct(
        private AuthService $auth,
        private Database $db,
        private TransportService $transport,
        private PermissionService $permissions,
        private ExcelExportService $excel,
        private PdfExportService $pdf,
        private SmsService $sms,
        private TenantManager $tenantManager
    ) {
    }

    private function tenantId(): int
    {
        return $this->tenantManager->tenantId();
    }

    public function index(): string
    {
        $user = $this->requireView();
        if ($user === null) {
            return 'You are not authorized to view transport management.';
        }
        $data = $this->transport->pageData();
        $editVehicleId = max(0, (int)($_GET['edit_vehicle'] ?? 0));
        $editStaffId = max(0, (int)($_GET['edit_staff'] ?? 0));
        $data['editVehicle'] = null;
        $data['editStaff'] = null;
        foreach ($data['vehicles'] as $vehicle) {
            if ((int)$vehicle['id'] === $editVehicleId) {
                $data['editVehicle'] = $vehicle;
                break;
            }
        }
        foreach ($data['staff'] as $staff) {
            if ((int)$staff['id'] === $editStaffId) {
                $data['editStaff'] = $staff;
                break;
            }
        }
        $canManage = $this->permissions->can('transport.manage');
        $activeTab = (string)($_GET['tab'] ?? 'overview');
        $transportAccounts = $canManage && $activeTab === 'staff'
            ? $this->db->query(
                "SELECT u.id,u.first_name,u.last_name,u.email,r.name AS role_name
                 FROM users u
                 JOIN roles r ON r.id=u.role_id AND (r.tenant_id=u.tenant_id OR r.tenant_id IS NULL)
                 WHERE u.tenant_id=? AND u.is_active=1 AND u.deleted_at IS NULL
                   AND LOWER(r.name) NOT IN ('student','parent')
                   AND NOT EXISTS (
                       SELECT 1 FROM transport_staff linked
                       WHERE linked.user_id=u.id AND linked.tenant_id=u.tenant_id AND linked.id<>?
                   )
                 ORDER BY u.last_name,u.first_name",
                [$this->tenantId(), $editStaffId]
            )
            : [];
        $tripId = max(0, (int)($_GET['trip_id'] ?? 0));
        $trip = $tripId > 0 ? $this->db->queryOne(
            "SELECT t.*,v.registration_number,r.name AS route_name,
                    CONCAT(d.first_name,' ',d.last_name) AS driver_name
             FROM transport_trips t
             JOIN transport_vehicles v ON v.id=t.vehicle_id AND v.tenant_id=t.tenant_id
             JOIN transport_routes r ON r.id=t.route_id AND r.tenant_id=t.tenant_id
             JOIN transport_staff d ON d.id=t.driver_id AND d.tenant_id=t.tenant_id
             WHERE t.id=? AND t.tenant_id=?",
            [$tripId, $this->tenantId()]
        ) : null;
        $data['trip'] = $trip;
        $data['tripAttendance'] = $trip
            ? $this->transport->tripAttendance($tripId, $this->permissions->can('transport.attendance'))
            : [];
        $data['tripAttendanceHistory'] = $trip ? $this->transport->attendanceHistory($tripId) : [];
        return $this->view('transport/index', array_merge($data, [
            'user' => $user,
            'dashboard' => $this->transport->dashboard(),
            'activeTab' => $activeTab,
            'canManage' => $canManage,
            'transportAccounts' => $transportAccounts,
            'canAttend' => $this->permissions->can('transport.attendance'),
            'canApprove' => $this->permissions->can('transport.approve'),
            'canExport' => $this->permissions->can('transport.export'),
            'flash' => $this->pullFlash(),
        ]));
    }

    public function saveVehicle(): never
    {
        $this->submit('transport.manage', 'vehicles', function (): string {
            $id = $this->transport->saveVehicle($_POST, $this->userId());
            return 'Vehicle record saved (ID ' . $id . ').';
        });
    }

    public function uploadVehicleDocument(): never
    {
        if (!$this->permissions->can('transport.manage')) {
            http_response_code(403);
            exit('You are not authorized to upload vehicle documents.');
        }
        $file = $_FILES['document'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = is_array($file) ? (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Vehicle documents must be no larger than 10 MB.',
                UPLOAD_ERR_PARTIAL => 'The upload was incomplete. Please try again.',
                UPLOAD_ERR_NO_FILE => 'Choose a PDF or image document to upload.',
                default => 'The document upload failed. Please try again.',
            };
            $this->setFlash('error', $message);
            $this->redirect('/transport?tab=vehicles');
        }

        $temporaryPath = (string)($file['tmp_name'] ?? '');
        $fileSize = is_uploaded_file($temporaryPath) && is_readable($temporaryPath) ? filesize($temporaryPath) : false;
        if ($fileSize === false || $fileSize < 1 || $fileSize > 10 * 1024 * 1024) {
            $this->setFlash('error', 'Vehicle documents must be non-empty files no larger than 10 MB.');
            $this->redirect('/transport?tab=vehicles');
        }
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $extensions = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
            $this->setFlash('error', 'Upload a PDF, JPEG, PNG, or WebP vehicle document.');
            $this->redirect('/transport?tab=vehicles');
        }
        if (str_starts_with($mimeType, 'image/')) {
            $imageInfo = getimagesize($temporaryPath);
            if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== $mimeType
                || (int)$imageInfo[0] < 1 || (int)$imageInfo[1] < 1
                || (int)$imageInfo[0] * (int)$imageInfo[1] > 40000000) {
                $this->setFlash('error', 'Upload a valid image with dimensions up to 40 megapixels.');
                $this->redirect('/transport?tab=vehicles');
            }
        }

        $directory = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'transport';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            $this->setFlash('error', 'The private vehicle document directory could not be created.');
            $this->redirect('/transport?tab=vehicles');
        }
        $storedName = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
        $destination = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            $this->setFlash('error', 'The vehicle document could not be saved.');
            $this->redirect('/transport?tab=vehicles');
        }
        try {
            $id = $this->transport->saveVehicleDocument(
                (int)($_POST['vehicle_id'] ?? 0),
                (string)($_POST['document_type'] ?? ''),
                (string)($file['name'] ?? ''),
                $storedName,
                $this->userId()
            );
            $this->setFlash('success', 'Vehicle document uploaded (ID ' . $id . ').');
        } catch (\Throwable $error) {
            if (is_file($destination)) {
                unlink($destination);
            }
            if ($error instanceof RuntimeException) {
                $this->setFlash('error', $error->getMessage());
                $this->redirect('/transport?tab=vehicles');
            }
            throw $error;
        }
        $this->redirect('/transport?tab=vehicles');
    }

    public function downloadVehicleDocument(): never
    {
        if ($this->requireView() === null) {
            exit('You are not authorized to view transport documents.');
        }
        $documentId = max(0, (int)($_GET['id'] ?? 0));
        $document = $this->db->queryOne(
            'SELECT file_name,file_path FROM transport_vehicle_documents WHERE id=? AND tenant_id=?',
            [$documentId, $this->tenantId()]
        );
        if (!$document || !preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png|webp)$/', (string)$document['file_path'])) {
            http_response_code(404);
            exit('The vehicle document was not found.');
        }
        $directory = realpath(BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'transport');
        $path = $directory === false ? false : realpath($directory . DIRECTORY_SEPARATOR . $document['file_path']);
        if ($path === false || dirname($path) !== $directory || !is_file($path) || !is_readable($path)) {
            http_response_code(404);
            exit('The vehicle document file is unavailable.');
        }
        $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$document['file_name']) ?: 'vehicle-document';
        header('Content-Type: ' . $mimeType);
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline; filename="' . $safeName . '"; filename*=UTF-8\'\'' . rawurlencode((string)$document['file_name']));
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function saveStaff(): never
    {
        $this->submit('transport.manage', 'staff', function (): string {
            $id = $this->transport->saveStaff($_POST, $this->userId());
            return 'Transport staff profile saved (ID ' . $id . ').';
        });
    }

    public function saveRoute(): never
    {
        $this->submit('transport.manage', 'routes', function (): string {
            $id = $this->transport->saveRoute($_POST, $this->userId());
            return 'Route and ordered stops saved (ID ' . $id . ').';
        });
    }

    public function createAllocation(): never
    {
        $this->submit('transport.manage', 'allocations', function (): string {
            $id = $this->transport->createAllocation($_POST, $this->userId());
            return 'Student transport allocation created (ID ' . $id . ').';
        });
    }

    public function setAllocationStatus(): never
    {
        $this->submit('transport.manage', 'allocations', function (): string {
            $this->transport->setAllocationStatus(
                (int)($_POST['allocation_id'] ?? 0),
                (string)($_POST['status'] ?? ''),
                $this->userId()
            );
            return 'Allocation status updated.';
        });
    }

    public function createTrip(): never
    {
        $this->submit('transport.attendance', 'trips', function (): string {
            $id = $this->transport->createTrip($_POST, $this->userId());
            return 'Trip scheduled with attendance roster (ID ' . $id . ').';
        });
    }

    public function updateAttendance(): never
    {
        $this->submit('transport.attendance', 'trips', function (): string {
            $tripId = (int)($_POST['trip_id'] ?? 0);
            $this->assertTripAccess($tripId);
            $this->transport->updateAttendance(
                (int)($_POST['attendance_id'] ?? 0),
                $tripId,
                (string)($_POST['status'] ?? ''),
                (string)($_POST['notes'] ?? ''),
                $this->userId()
            );
            return 'Student attendance updated.';
        }, (int)($_POST['trip_id'] ?? 0) > 0 ? '&trip_id=' . (int)$_POST['trip_id'] : '');
    }

    public function updateTrip(): never
    {
        $this->submit('transport.attendance', 'trips', function (): string {
            $tripId = (int)($_POST['trip_id'] ?? 0);
            $this->assertTripAccess($tripId);
            $this->transport->updateTrip($tripId, $_POST, $this->userId());
            return 'Trip status and details updated.';
        }, (int)($_POST['trip_id'] ?? 0) > 0 ? '&trip_id=' . (int)$_POST['trip_id'] : '');
    }

    public function recordFuel(): never
    {
        $this->submit('transport.manage', 'costs', function (): string {
            $id = $this->transport->recordFuel($_POST, $this->userId());
            return 'Fuel purchase saved (ID ' . $id . ').';
        });
    }

    public function recordMaintenance(): never
    {
        $this->submit('transport.manage', 'costs', function (): string {
            $id = $this->transport->recordMaintenance($_POST, $this->userId());
            return 'Maintenance record saved (ID ' . $id . ').';
        });
    }

    public function requestSchoolTrip(): never
    {
        $user = $this->requireView();
        if ($user === null) {
            http_response_code(403);
            exit('You are not authorized to request a school trip.');
        }
        try {
            $id = $this->transport->requestSchoolTrip($_POST, $this->userId());
            $this->setFlash('success', 'School trip request submitted for approval (ID ' . $id . ').');
        } catch (RuntimeException $error) {
            $this->setFlash('error', $error->getMessage());
        }
        $this->redirect('/transport?tab=school-trips');
    }

    public function decideSchoolTrip(): never
    {
        $this->submit('transport.approve', 'school-trips', function (): string {
            $this->transport->decideSchoolTrip(
                (int)($_POST['request_id'] ?? 0),
                $_POST,
                $this->userId()
            );
            return 'School trip request decision saved.';
        });
    }

    public function generateFees(): never
    {
        $this->submit('transport.manage', 'fees', function (): string {
            $count = $this->transport->generateFees(
                (string)($_POST['academic_year'] ?? ''),
                (int)($_POST['term'] ?? 0),
                $this->userId()
            );
            return $count . ' transport charge(s) were added to existing student invoices.';
        });
    }

    public function messageParents(): never
    {
        if (!$this->permissions->can('transport.manage')) {
            http_response_code(403);
            exit('You are not authorized to message transport parents.');
        }
        $type = (string)($_POST['target_type'] ?? '');
        $targetId = max(0, (int)($_POST[$type === 'route' ? 'route_target_id' : 'driver_target_id'] ?? 0));
        $message = trim((string)($_POST['message'] ?? ''));
        if (!in_array($type, ['route', 'driver'], true) || $targetId < 1) {
            $this->setFlash('error', 'Choose a route or driver.');
            $this->redirect('/transport?tab=messages');
        }
        if ($message === '' || mb_strlen($message) > 1000) {
            $this->setFlash('error', 'Enter a message of 1 to 1,000 characters.');
            $this->redirect('/transport?tab=messages');
        }
        $filter = $type === 'route' ? 'a.route_id=?' : 'v.assigned_driver_id=?';
        $recipients = $this->db->query(
            "SELECT DISTINCT s.guardian_phone,s.father_phone,s.mother_phone
             FROM transport_student_allocations a
             JOIN students s ON s.id=a.student_id AND s.tenant_id=a.tenant_id
             JOIN transport_vehicles v ON v.id=a.vehicle_id AND v.tenant_id=a.tenant_id
             WHERE a.tenant_id=? AND {$filter} AND a.status='Active' AND a.start_date<=CURDATE()
               AND (a.end_date IS NULL OR a.end_date>=CURDATE())
               AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
               AND (NULLIF(s.guardian_phone,'') IS NOT NULL OR NULLIF(s.father_phone,'') IS NOT NULL OR NULLIF(s.mother_phone,'') IS NOT NULL)",
            [$this->tenantId(), $targetId]
        );
        $phones = [];
        foreach ($recipients as $recipient) {
            foreach (['guardian_phone', 'father_phone', 'mother_phone'] as $phoneField) {
                if (trim((string)($recipient[$phoneField] ?? '')) !== '') $phones[] = (string)$recipient[$phoneField];
            }
        }
        if (!$phones) {
            $this->setFlash('error', 'No active allocated students with parent phone numbers were found for that selection.');
            $this->redirect('/transport?tab=messages');
        }
        $result = $this->sms->send($phones, $message, $this->userId());
        $this->setFlash($result['success'] ? 'success' : 'error', $result['success']
            ? "SMS accepted for {$result['count']} parent number(s)."
            : (string)$result['message']);
        $this->redirect('/transport?tab=messages');
    }

    public function driverPortal(): string
    {
        $user = $this->requireView();
        if ($user === null) {
            return 'You are not authorized to access transport.';
        }
        $canManage = $this->permissions->can('transport.manage');
        $selectedStaffId = $canManage ? max(0, (int)($_GET['staff_id'] ?? 0)) : 0;
        $staffOptions = $canManage
            ? $this->db->query(
                "SELECT id,staff_type,first_name,last_name
                 FROM transport_staff
                 WHERE tenant_id=? AND staff_type IN ('Driver','Conductor') AND status='Active'
                 ORDER BY staff_type,last_name,first_name"
                , [$this->tenantId()]
            )
            : [];
        $previewError = null;
        $isAdminPreview = $canManage && $selectedStaffId > 0;
        if ($isAdminPreview) {
            $staff = $this->db->queryOne(
                "SELECT id,staff_type,first_name,last_name
                 FROM transport_staff
                 WHERE id=? AND tenant_id=? AND staff_type IN ('Driver','Conductor') AND status='Active'",
                [$selectedStaffId, $this->tenantId()]
            );
            if (!$staff) {
                $previewError = 'That profile is not active or no longer exists. Choose an active driver or conductor.';
                $selectedStaffId = 0;
                $isAdminPreview = false;
            }
        } else {
            $staff = $this->db->queryOne(
                "SELECT id,staff_type,first_name,last_name
                 FROM transport_staff WHERE user_id=? AND tenant_id=? AND staff_type IN ('Driver','Conductor') AND status='Active'",
                [$user['id'], $this->tenantId()]
            );
        }
        if (!$staff) {
            if (!$canManage) {
                http_response_code(403);
                return 'Your login is not linked to an active Driver or Conductor profile. Ask the transport manager to open Transport → Drivers and conductors, edit your profile, and link your active portal login account. The profile must also be Active.';
            }
            return $this->view('transport/driver-portal', [
                'user' => $user,
                'staff' => null,
                'staffOptions' => $staffOptions,
                'selectedStaffId' => 0,
                'isAdminPreview' => false,
                'previewError' => $previewError,
                'canManage' => true,
                'canAttend' => false,
                'trips' => [],
                'flash' => $this->pullFlash(),
            ]);
        }
        $trips = $this->db->query(
            "SELECT t.id,t.trip_date,t.shift,t.status,t.started_at,t.completed_at,
                    t.vehicle_id,t.route_id,v.registration_number,r.name AS route_name
             FROM transport_trips t
             JOIN transport_vehicles v ON v.id=t.vehicle_id AND v.tenant_id=t.tenant_id
             JOIN transport_routes r ON r.id=t.route_id AND r.tenant_id=t.tenant_id
             WHERE t.tenant_id=? AND (t.driver_id=? OR t.conductor_id=?) AND t.trip_date>=DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             ORDER BY t.trip_date DESC,t.id DESC LIMIT 20",
            [$this->tenantId(), $staff['id'], $staff['id']]
        );
        foreach ($trips as &$trip) {
            $trip['stops'] = $this->db->query(
                'SELECT stop_order,name,address,morning_pickup_time,morning_dropoff_time,
                        afternoon_pickup_time,afternoon_dropoff_time
                 FROM transport_route_stops WHERE route_id=? AND tenant_id=? ORDER BY stop_order',
                [$trip['route_id'], $this->tenantId()]
            );
            $trip['attendance'] = $this->transport->tripAttendance(
                (int)$trip['id'],
                !$isAdminPreview && $this->permissions->can('transport.attendance')
            );
        }
        unset($trip);
        $selectedStaffId = (int)$staff['id'];
        return $this->view('transport/driver-portal', [
            'user' => $user,
            'staff' => $staff,
            'staffOptions' => $staffOptions,
            'selectedStaffId' => $selectedStaffId,
            'isAdminPreview' => $isAdminPreview,
            'previewError' => $previewError,
            'canManage' => $canManage,
            'trips' => $trips,
            'canAttend' => !$isAdminPreview && $this->permissions->can('transport.attendance'),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function exportExcel(): never
    {
        if (!$this->permissions->can('transport.export')) {
            http_response_code(403);
            exit('You are not authorized to export transport reports.');
        }
        $content = $this->excel->generate($this->transport->reportSheets(), 'transport.export');
        $this->download($content, 'transport-reports.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function exportPdf(): never
    {
        if (!$this->permissions->can('transport.export')) {
            http_response_code(403);
            exit('You are not authorized to export transport reports.');
        }
        $sheets = $this->transport->reportSheets();
        $escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        $html = '<style>body{font-family:dejavusans;color:#172a22}h2{color:#087a48;margin:18px 0 7px}table{width:100%;border-collapse:collapse;font-size:8px}th{background:#087a48;color:#fff;text-align:left}td,th{border:1px solid #dfe9e2;padding:4px}</style>';
        foreach ($sheets as $sheet) {
            $html .= '<h2>' . $escape($sheet['title']) . '</h2><table><thead><tr>';
            foreach ($sheet['headers'] as $header) {
                $html .= '<th>' . $escape($header) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($sheet['rows'] as $row) {
                $html .= '<tr>';
                foreach ($row as $value) {
                    $html .= '<td>' . $escape($value) . '</td>';
                }
                $html .= '</tr>';
            }
            if ($sheet['rows'] === []) {
                $html .= '<tr><td colspan="' . count($sheet['headers']) . '">No records available.</td></tr>';
            }
            $html .= '</tbody></table>';
        }
        $content = $this->pdf->render('Transport Management Reports', $html, 'transport.export', 'L');
        $this->download($content, 'transport-reports.pdf', 'application/pdf');
    }

    private function requireView(): ?array
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !$this->permissions->canAny(['transport.view', 'transport.manage', 'transport.attendance', 'transport.approve'])) {
            http_response_code(403);
            return null;
        }
        return $user;
    }

    private function submit(string $permission, string $tab, callable $action, string $query = ''): never
    {
        if (!$this->permissions->can($permission)) {
            http_response_code(403);
            exit('You are not authorized to perform this transport operation.');
        }
        try {
            $message = $action();
            $this->setFlash('success', $message);
        } catch (RuntimeException $error) {
            $this->setFlash('error', $error->getMessage());
        }
        if ($tab === 'trips' && !$this->permissions->can('transport.manage')) {
            $this->redirect('/transport/driver');
        }
        $this->redirect('/transport?tab=' . rawurlencode($tab) . $query);
    }

    private function userId(): int
    {
        $user = $this->auth->getCurrentUser();
        if (!$user) {
            throw new RuntimeException('Your session has expired. Please sign in again.');
        }
        return (int)$user['id'];
    }

    private function assertTripAccess(int $tripId): void
    {
        if ($tripId < 1) {
            throw new RuntimeException('Select a valid trip.');
        }
        if ($this->permissions->can('transport.manage')) {
            return;
        }
        $user = $this->auth->getCurrentUser();
        $staff = $user ? $this->db->queryOne(
            "SELECT id FROM transport_staff
             WHERE user_id=? AND tenant_id=? AND staff_type IN ('Driver','Conductor') AND status='Active'",
            [$user['id'], $this->tenantId()]
        ) : null;
        if (!$staff || !$this->db->queryOne(
            'SELECT id FROM transport_trips WHERE id=? AND tenant_id=? AND (driver_id=? OR conductor_id=?)',
            [$tripId, $this->tenantId(), $staff['id'], $staff['id']]
        )) {
            throw new RuntimeException('You can only manage trips assigned to your transport staff profile.');
        }
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['transport_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION['transport_flash'] ?? null;
        unset($_SESSION['transport_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function download(string $contents, string $filename, string $contentType): never
    {
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Content-Length: ' . strlen($contents));
        echo $contents;
        exit;
    }
}
