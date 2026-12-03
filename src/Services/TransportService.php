<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Repositories\AuditLogRepository;
use RuntimeException;
use Throwable;

class TransportService
{
    public function __construct(
        private Database $db,
        private FinanceService $finance,
        private AuditLogRepository $audit,
        private TenantManager $tenantManager
    ) {
    }

    public function dashboard(): array
    {
        $summary = [
            'vehicles' => (int)($this->db->queryOne('SELECT COUNT(*) AS total FROM transport_vehicles WHERE tenant_id=?', [$this->tenantId()])['total'] ?? 0),
            'active_vehicles' => (int)($this->db->queryOne("SELECT COUNT(*) AS total FROM transport_vehicles WHERE tenant_id=? AND status='Active'", [$this->tenantId()])['total'] ?? 0),
            'maintenance_vehicles' => (int)($this->db->queryOne("SELECT COUNT(*) AS total FROM transport_vehicles WHERE tenant_id=? AND status='Maintenance'", [$this->tenantId()])['total'] ?? 0),
            'students' => (int)($this->db->queryOne("SELECT COUNT(DISTINCT student_id) AS total FROM transport_student_allocations WHERE tenant_id=? AND status='Active' AND start_date<=CURDATE() AND (end_date IS NULL OR end_date>=CURDATE())", [$this->tenantId()])['total'] ?? 0),
            'routes' => (int)($this->db->queryOne("SELECT COUNT(*) AS total FROM transport_routes WHERE tenant_id=? AND status='Active'", [$this->tenantId()])['total'] ?? 0),
            'drivers' => (int)($this->db->queryOne("SELECT COUNT(*) AS total FROM transport_staff WHERE tenant_id=? AND staff_type='Driver' AND status='Active'", [$this->tenantId()])['total'] ?? 0),
        ];
        $fees = $this->db->queryOne(
            "SELECT COALESCE(SUM(ii.amount),0) AS billed,
                    COALESCE(SUM(approved.amount),0) AS collected
             FROM transport_fee_bills b
             JOIN invoice_items ii ON ii.id=b.invoice_item_id AND ii.tenant_id=b.tenant_id
             LEFT JOIN (
                 SELECT a.invoice_item_id, SUM(a.amount) AS amount
                 FROM finance_payment_allocations a
                 JOIN invoice_items allocated_item ON allocated_item.id=a.invoice_item_id
                 JOIN payments p ON p.id=a.payment_id AND p.tenant_id=allocated_item.tenant_id
                 JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
                 WHERE allocated_item.tenant_id=?
                 GROUP BY a.invoice_item_id
             ) approved ON approved.invoice_item_id=ii.id
             WHERE b.tenant_id=?",
            [$this->tenantId(), $this->tenantId()]
        ) ?? ['billed' => 0, 'collected' => 0];
        $summary['fees_billed'] = (float)$fees['billed'];
        $summary['fees_collected'] = (float)$fees['collected'];
        $summary['fees_outstanding'] = max(0, $summary['fees_billed'] - $summary['fees_collected']);

        return [
            'summary' => $summary,
            'expiries' => $this->db->query(
                "SELECT 'Vehicle insurance' AS item_type, registration_number AS label, insurance_expiry AS expiry_date
                 FROM transport_vehicles
                 WHERE tenant_id=? AND insurance_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                 UNION ALL
                 SELECT 'Vehicle inspection', registration_number, inspection_expiry
                 FROM transport_vehicles
                 WHERE tenant_id=? AND inspection_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                 UNION ALL
                 SELECT CONCAT('Driver licence - ', first_name, ' ', last_name), licence_number, licence_expiry
                 FROM transport_staff
                 WHERE tenant_id=? AND staff_type='Driver' AND licence_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                 ORDER BY expiry_date LIMIT 10"
                , [$this->tenantId(), $this->tenantId(), $this->tenantId()]
            ),
            'recentTrips' => $this->db->query(
                "SELECT t.id, t.trip_date, t.shift, t.status, v.registration_number, r.name AS route_name,
                        CONCAT(d.first_name,' ',d.last_name) AS driver_name
                 FROM transport_trips t
                 JOIN transport_vehicles v ON v.id=t.vehicle_id AND v.tenant_id=t.tenant_id
                 JOIN transport_routes r ON r.id=t.route_id AND r.tenant_id=t.tenant_id
                 JOIN transport_staff d ON d.id=t.driver_id AND d.tenant_id=t.tenant_id
                 WHERE t.tenant_id=?
                 ORDER BY t.trip_date DESC, t.id DESC LIMIT 8",
                [$this->tenantId()]
            ),
            'activities' => $this->db->query(
                "SELECT l.action, l.description, l.created_at, u.first_name, u.last_name
                 FROM transport_activity_log l
                 LEFT JOIN users u ON u.id=l.user_id AND u.tenant_id=l.tenant_id
                 WHERE l.tenant_id=?
                 ORDER BY l.id DESC LIMIT 8",
                [$this->tenantId()]
            ),
        ];
    }

    public function pageData(): array
    {
        $routes = $this->db->query('SELECT id,name,description,status FROM transport_routes WHERE tenant_id=? ORDER BY name', [$this->tenantId()]);
        foreach ($routes as &$route) {
            $route['stops'] = $this->db->query(
                'SELECT id, stop_order, name, address, morning_pickup_time, morning_dropoff_time,
                        afternoon_pickup_time, afternoon_dropoff_time, latitude, longitude, transport_charge
                 FROM transport_route_stops WHERE route_id=? AND tenant_id=? ORDER BY stop_order',
                [$route['id'], $this->tenantId()]
            );
        }
        unset($route);

        return [
            'vehicles' => $this->db->query(
                "SELECT v.*, CONCAT(d.first_name,' ',d.last_name) AS driver_name,
                        CONCAT(c.first_name,' ',c.last_name) AS conductor_name,
                        (SELECT COUNT(*) FROM transport_student_allocations a
                         WHERE a.vehicle_id=v.id AND a.tenant_id=v.tenant_id AND a.status='Active' AND a.start_date<=CURDATE()
                           AND (a.end_date IS NULL OR a.end_date>=CURDATE())) AS allocated_students
                 FROM transport_vehicles v
                 LEFT JOIN transport_staff d ON d.id=v.assigned_driver_id AND d.tenant_id=v.tenant_id
                 LEFT JOIN transport_staff c ON c.id=v.assigned_conductor_id AND c.tenant_id=v.tenant_id
                 WHERE v.tenant_id=?
                 ORDER BY v.registration_number",
                [$this->tenantId()]
            ),
            'vehicleDocuments' => $this->db->query(
                "SELECT d.id,d.vehicle_id,d.document_type,d.file_name,d.created_at,
                        u.first_name,u.last_name,v.registration_number
                 FROM transport_vehicle_documents d
                 JOIN transport_vehicles v ON v.id=d.vehicle_id AND v.tenant_id=d.tenant_id
                 LEFT JOIN users u ON u.id=d.uploaded_by AND u.tenant_id=d.tenant_id
                 WHERE d.tenant_id=?
                 ORDER BY d.created_at DESC,d.id DESC",
                [$this->tenantId()]
            ),
            'staff' => $this->db->query(
                "SELECT p.*, t.employee_number,u.email AS portal_email,u.is_active AS portal_user_active
                 FROM transport_staff p
                 LEFT JOIN teachers t ON t.id=p.teacher_id AND t.tenant_id=p.tenant_id
                 LEFT JOIN users u ON u.id=p.user_id AND u.tenant_id=p.tenant_id AND u.deleted_at IS NULL
                 WHERE p.tenant_id=?
                 ORDER BY p.staff_type, p.last_name, p.first_name",
                [$this->tenantId()]
            ),
            'teachers' => $this->db->query(
                "SELECT t.id,t.user_id,t.employee_number,u.first_name,u.last_name,t.phone_number,u.email
                 FROM teachers t JOIN users u ON u.id=t.user_id AND u.tenant_id=t.tenant_id
                 WHERE t.tenant_id=? AND t.is_active=1 AND t.deleted_at IS NULL AND u.is_active=1
                 ORDER BY u.last_name,u.first_name"
                , [$this->tenantId()]
            ),
            'routes' => $routes,
            'students' => $this->db->query(
                "SELECT id, admission_number, first_name, middle_name, last_name, grade_id, stream_id,
                        guardian_name, guardian_phone, father_phone, mother_phone
                 FROM students
                 WHERE tenant_id=? AND status='Active' AND is_active=1 AND deleted_at IS NULL
                 ORDER BY last_name, first_name LIMIT 2000",
                [$this->tenantId()]
            ),
            'allocations' => $this->db->query(
                "SELECT a.*, s.admission_number, s.first_name, s.last_name, v.registration_number,
                        r.name AS route_name, ps.name AS pickup_stop, ds.name AS dropoff_stop
                 FROM transport_student_allocations a
                 JOIN students s ON s.id=a.student_id AND s.tenant_id=a.tenant_id
                 JOIN transport_vehicles v ON v.id=a.vehicle_id AND v.tenant_id=a.tenant_id
                 JOIN transport_routes r ON r.id=a.route_id AND r.tenant_id=a.tenant_id
                 JOIN transport_route_stops ps ON ps.id=a.pickup_stop_id AND ps.tenant_id=a.tenant_id
                 JOIN transport_route_stops ds ON ds.id=a.dropoff_stop_id AND ds.tenant_id=a.tenant_id
                 WHERE a.tenant_id=?
                 ORDER BY a.status='Active' DESC, s.last_name, s.first_name LIMIT 500",
                [$this->tenantId()]
            ),
            'trips' => $this->db->query(
                "SELECT t.*, v.registration_number, r.name AS route_name,
                        CONCAT(d.first_name,' ',d.last_name) AS driver_name,
                        (SELECT COUNT(*) FROM transport_trip_attendance ta WHERE ta.trip_id=t.id AND ta.tenant_id=t.tenant_id) AS expected_students,
                        (SELECT COUNT(*) FROM transport_trip_attendance ta WHERE ta.trip_id=t.id AND ta.tenant_id=t.tenant_id AND ta.status IN ('Boarded','Dropped Off')) AS boarded_students
                 FROM transport_trips t
                 JOIN transport_vehicles v ON v.id=t.vehicle_id AND v.tenant_id=t.tenant_id
                 JOIN transport_routes r ON r.id=t.route_id AND r.tenant_id=t.tenant_id
                 JOIN transport_staff d ON d.id=t.driver_id AND d.tenant_id=t.tenant_id
                 WHERE t.tenant_id=?
                 ORDER BY t.trip_date DESC, t.id DESC LIMIT 50",
                [$this->tenantId()]
            ),
            'fuel' => $this->db->query(
                'SELECT f.*, v.registration_number FROM transport_fuel_records f
                 JOIN transport_vehicles v ON v.id=f.vehicle_id AND v.tenant_id=f.tenant_id
                 WHERE f.tenant_id=?
                 ORDER BY f.purchase_date DESC, f.id DESC LIMIT 50',
                [$this->tenantId()]
            ),
            'maintenance' => $this->db->query(
                'SELECT m.*, v.registration_number FROM transport_maintenance_records m
                 JOIN transport_vehicles v ON v.id=m.vehicle_id AND v.tenant_id=m.tenant_id
                 WHERE m.tenant_id=?
                 ORDER BY m.service_date DESC, m.id DESC LIMIT 50',
                [$this->tenantId()]
            ),
            'schoolTrips' => $this->db->query(
                "SELECT q.*, v.registration_number, CONCAT(d.first_name,' ',d.last_name) AS driver_name,
                        CONCAT(u.first_name,' ',u.last_name) AS requester_name
                 FROM transport_school_trip_requests q
                 LEFT JOIN transport_vehicles v ON v.id=q.vehicle_id AND v.tenant_id=q.tenant_id
                 LEFT JOIN transport_staff d ON d.id=q.driver_id AND d.tenant_id=q.tenant_id
                 LEFT JOIN users u ON u.id=q.requested_by AND u.tenant_id=q.tenant_id
                 WHERE q.tenant_id=?
                 ORDER BY q.status='Pending' DESC, q.departure_at DESC LIMIT 50",
                [$this->tenantId()]
            ),
            'studentsForAllocation' => $this->db->query(
                "SELECT s.id, s.admission_number, s.first_name, s.last_name
                 FROM students s
                 WHERE s.tenant_id=? AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
                   AND NOT EXISTS (
                       SELECT 1 FROM transport_student_allocations a
                       WHERE a.student_id=s.id AND a.tenant_id=s.tenant_id AND a.status='Active'
                         AND (a.end_date IS NULL OR a.end_date>=CURDATE())
                   )
                 ORDER BY s.last_name, s.first_name LIMIT 2000",
                [$this->tenantId()]
            ),
            'feeSummary' => $this->db->query(
                "SELECT b.academic_year, b.term, COUNT(*) AS charges, SUM(ii.amount) AS billed,
                        COALESCE(SUM(paid.amount),0) AS collected
                 FROM transport_fee_bills b
                 JOIN invoice_items ii ON ii.id=b.invoice_item_id AND ii.tenant_id=b.tenant_id
                 LEFT JOIN (
                     SELECT a.invoice_item_id, SUM(a.amount) AS amount
                     FROM finance_payment_allocations a
                     JOIN invoice_items allocated_item ON allocated_item.id=a.invoice_item_id
                     JOIN payments p ON p.id=a.payment_id AND p.tenant_id=allocated_item.tenant_id
                     JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
                     WHERE allocated_item.tenant_id=?
                     GROUP BY a.invoice_item_id
                 ) paid ON paid.invoice_item_id=ii.id
                 WHERE b.tenant_id=?
                 GROUP BY b.academic_year, b.term
                 ORDER BY b.academic_year DESC, b.term DESC LIMIT 12",
                [$this->tenantId(), $this->tenantId()]
            ),
            'upcomingServices' => $this->db->query(
                "SELECT m.next_service_date, m.maintenance_type, v.registration_number
                 FROM transport_maintenance_records m
                 JOIN transport_vehicles v ON v.id=m.vehicle_id AND v.tenant_id=m.tenant_id
                 WHERE m.tenant_id=? AND m.status='Completed' AND m.next_service_date IS NOT NULL
                   AND m.next_service_date<=DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                 ORDER BY m.next_service_date LIMIT 10",
                [$this->tenantId()]
            ),
            'notifications' => $this->db->query(
                "SELECT n.message,n.event_type,n.status,n.created_at,
                        s.admission_number,s.first_name,s.last_name
                 FROM transport_notifications n
                 JOIN students s ON s.id=n.student_id AND s.tenant_id=n.tenant_id
                 WHERE n.tenant_id=?
                 ORDER BY n.id DESC LIMIT 20",
                [$this->tenantId()]
            ),
        ];
    }

    public function saveVehicle(array $data, int $userId): int
    {
        $this->assertActorTenant($userId);
        $registration = strtoupper($this->requiredText($data, 'registration_number', 30));
        $type = $this->enum($data['vehicle_type'] ?? '', ['Bus', 'Van', 'Minibus'], 'Select a valid vehicle type.');
        $makeModel = $this->requiredText($data, 'make_model', 120);
        $capacity = filter_var($data['seating_capacity'] ?? null, FILTER_VALIDATE_INT);
        $year = ($data['manufacture_year'] ?? '') === '' ? null : filter_var($data['manufacture_year'], FILTER_VALIDATE_INT);
        if ($capacity === false || $capacity < 1 || $capacity > 500) {
            throw new RuntimeException('Seating capacity must be between 1 and 500.');
        }
        if ($year === false || ($year !== null && ($year < 1950 || $year > (int)date('Y') + 1))) {
            throw new RuntimeException('Enter a valid manufacture year.');
        }
        $fuel = $this->enum($data['fuel_type'] ?? 'Diesel', ['Diesel', 'Petrol', 'Electric', 'Hybrid', 'Other'], 'Select a valid fuel type.');
        $status = $this->enum($data['status'] ?? 'Active', ['Active', 'Maintenance', 'Inactive', 'Retired'], 'Select a valid vehicle status.');
        $driverId = $this->optionalId($data['assigned_driver_id'] ?? null);
        $conductorId = $this->optionalId($data['assigned_conductor_id'] ?? null);
        $this->assertStaffAssignment($driverId, 'Driver');
        $this->assertStaffAssignment($conductorId, 'Conductor');
        $insuranceExpiry = $this->optionalDate($data['insurance_expiry'] ?? '');
        $inspectionExpiry = $this->optionalDate($data['inspection_expiry'] ?? '');

        return $this->transaction(function () use ($data, $userId, $registration, $type, $makeModel, $capacity, $year, $fuel, $status, $driverId, $conductorId, $insuranceExpiry, $inspectionExpiry): int {
            $vehicleId = (int)($data['vehicle_id'] ?? 0);
            if ($vehicleId > 0) {
                $before = $this->db->queryOne('SELECT id,status FROM transport_vehicles WHERE id=? AND tenant_id=? FOR UPDATE', [$vehicleId, $this->tenantId()]);
                if (!$before) {
                    throw new RuntimeException('The selected vehicle was not found.');
                }
                $this->assertVehicleCapacity($vehicleId, (int)$capacity);
                $this->db->execute(
                    'UPDATE transport_vehicles
                     SET registration_number=?, vehicle_type=?, make_model=?, seating_capacity=?, manufacture_year=?,
                         fuel_type=?, insurance_provider=?, insurance_policy_number=?, insurance_expiry=?,
                         inspection_details=?, inspection_expiry=?, status=?, assigned_driver_id=?, assigned_conductor_id=?
                     WHERE id=? AND tenant_id=?',
                    [
                        $registration, $type, $makeModel, $capacity, $year, $fuel,
                        $this->optionalText($data['insurance_provider'] ?? '', 150),
                        $this->optionalText($data['insurance_policy_number'] ?? '', 100),
                        $insuranceExpiry,
                        $this->optionalText($data['inspection_details'] ?? '', 255),
                        $inspectionExpiry, $status, $driverId, $conductorId, $vehicleId, $this->tenantId(),
                    ]
                );
                $this->log($userId, 'transport.vehicle.updated', 'Vehicle', $vehicleId, 'Updated vehicle ' . $registration);
                return $vehicleId;
            }

            $this->db->execute(
                'INSERT INTO transport_vehicles
                    (tenant_id,registration_number, vehicle_type, make_model, seating_capacity, manufacture_year, fuel_type,
                     insurance_provider, insurance_policy_number, insurance_expiry, inspection_details, inspection_expiry,
                     status, assigned_driver_id, assigned_conductor_id, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $this->tenantId(),
                    $registration, $type, $makeModel, $capacity, $year, $fuel,
                    $this->optionalText($data['insurance_provider'] ?? '', 150),
                    $this->optionalText($data['insurance_policy_number'] ?? '', 100),
                    $insuranceExpiry,
                    $this->optionalText($data['inspection_details'] ?? '', 255),
                    $inspectionExpiry, $status, $driverId, $conductorId, $userId,
                ]
            );
            $id = (int)$this->db->lastInsertId();
            $this->log($userId, 'transport.vehicle.created', 'Vehicle', $id, 'Registered vehicle ' . $registration);
            return $id;
        });
    }

    public function saveVehicleDocument(
        int $vehicleId,
        string $documentType,
        string $fileName,
        string $storedName,
        int $userId
    ): int {
        $this->assertActorTenant($userId);
        $documentType = trim($documentType);
        $fileName = trim(basename($fileName));
        if ($documentType === '' || mb_strlen($documentType) > 60 || $fileName === '' || mb_strlen($fileName) > 255
            || !preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png|webp)$/', $storedName)) {
            throw new RuntimeException('Enter a document type and select a supported vehicle document.');
        }
        return $this->transaction(function () use ($vehicleId, $documentType, $fileName, $storedName, $userId): int {
            if (!$this->db->queryOne('SELECT id FROM transport_vehicles WHERE id=? AND tenant_id=? FOR UPDATE', [$vehicleId, $this->tenantId()])) {
                throw new RuntimeException('The selected vehicle was not found.');
            }
            $this->db->execute(
                'INSERT INTO transport_vehicle_documents (tenant_id,vehicle_id,document_type,file_name,file_path,uploaded_by)
                 VALUES (?,?,?,?,?,?)',
                [$this->tenantId(), $vehicleId, $documentType, $fileName, $storedName, $userId]
            );
            $id = (int)$this->db->lastInsertId();
            $this->log($userId, 'transport.vehicle.document.uploaded', 'VehicleDocument', $id, 'Uploaded ' . $documentType . ' for vehicle #' . $vehicleId . '.');
            return $id;
        });
    }

    public function saveStaff(array $data, int $userId): int
    {
        $this->assertActorTenant($userId);
        $type = $this->enum($data['staff_type'] ?? '', ['Driver', 'Conductor'], 'Select Driver or Conductor.');
        $teacherId = $this->optionalId($data['teacher_id'] ?? null);
        $teacher = null;
        if ($teacherId !== null) {
            $teacher = $this->db->queryOne(
                "SELECT t.id, t.user_id, t.phone_number, u.first_name, u.last_name, u.email
                 FROM teachers t JOIN users u ON u.id=t.user_id
                 WHERE t.id=? AND t.tenant_id=? AND u.tenant_id=t.tenant_id AND t.is_active=1 AND t.deleted_at IS NULL
                   AND u.is_active=1 AND u.deleted_at IS NULL",
                [$teacherId, $this->tenantId()]
            );
            if (!$teacher) {
                throw new RuntimeException('Select an active staff member.');
            }
        }
        $firstName = trim((string)($data['first_name'] ?? $teacher['first_name'] ?? ''));
        $lastName = trim((string)($data['last_name'] ?? $teacher['last_name'] ?? ''));
        $phone = trim((string)($data['phone'] ?? $teacher['phone_number'] ?? ''));
        if ($firstName === '' || mb_strlen($firstName) > 100 || $lastName === '' || mb_strlen($lastName) > 100
            || $phone === '' || mb_strlen($phone) > 30) {
            throw new RuntimeException('Enter the staff member’s first name, last name, and phone number.');
        }
        $licence = $this->optionalText($data['licence_number'] ?? '', 80);
        if ($type === 'Driver' && $licence === null) {
            throw new RuntimeException('A driver licence number is required.');
        }
        $licenceExpiry = $this->optionalDate($data['licence_expiry'] ?? '');
        $status = $this->enum($data['status'] ?? 'Active', ['Active', 'Inactive', 'Suspended'], 'Select a valid staff status.');
        $portalUserId = $this->optionalId($data['portal_user_id'] ?? null);
        if ($teacher !== null) {
            $teacherUserId = (int)$teacher['user_id'];
            if ($portalUserId !== null && $portalUserId !== $teacherUserId) {
                throw new RuntimeException('A linked school staff member must use their own login account for the driver portal.');
            }
            $portalUserId = $teacherUserId;
        }

        return $this->transaction(function () use ($data, $userId, $teacher, $teacherId, $portalUserId, $type, $firstName, $lastName, $phone, $licence, $licenceExpiry, $status): int {
            $staffId = (int)($data['staff_id'] ?? 0);
            if ($staffId > 0 && !$this->db->queryOne('SELECT id FROM transport_staff WHERE id=? AND tenant_id=? FOR UPDATE', [$staffId, $this->tenantId()])) {
                throw new RuntimeException('The selected transport staff member was not found.');
            }
            if ($portalUserId !== null) {
                if (!$this->db->queryOne(
                    "SELECT u.id FROM users u
                     JOIN roles r ON r.id=u.role_id AND (r.tenant_id=u.tenant_id OR r.tenant_id IS NULL)
                     WHERE u.id=? AND u.tenant_id=? AND u.is_active=1 AND u.deleted_at IS NULL
                       AND LOWER(r.name) NOT IN ('student','parent')
                     FOR UPDATE",
                    [$portalUserId, $this->tenantId()]
                )) {
                    throw new RuntimeException('Choose an active staff login account, not a student or parent account.');
                }
                if ($this->db->queryOne(
                    'SELECT id FROM transport_staff WHERE user_id=? AND tenant_id=? AND id<>? LIMIT 1 FOR UPDATE',
                    [$portalUserId, $this->tenantId(), $staffId]
                )) {
                    throw new RuntimeException('This login account is already linked to another transport profile.');
                }
            }
            $values = [
                $teacherId,
                $portalUserId,
                $type,
                $firstName,
                $lastName,
                $phone,
                $this->optionalText($data['email'] ?? $teacher['email'] ?? '', 255),
                $licence,
                $licenceExpiry,
                $this->optionalText($data['emergency_contact_name'] ?? '', 150),
                $this->optionalText($data['emergency_contact_phone'] ?? '', 30),
                $status,
            ];
            if ($staffId > 0) {
                $this->db->execute(
                    'UPDATE transport_staff SET teacher_id=?, user_id=?, staff_type=?, first_name=?, last_name=?,
                     phone=?, email=?, licence_number=?, licence_expiry=?, emergency_contact_name=?,
                     emergency_contact_phone=?, status=? WHERE id=? AND tenant_id=?',
                    array_merge($values, [$staffId, $this->tenantId()])
                );
                $this->log($userId, 'transport.staff.updated', 'Staff', $staffId, 'Updated transport ' . strtolower($type) . ' profile.');
                return $staffId;
            }
            $this->db->execute(
                'INSERT INTO transport_staff
                    (tenant_id,teacher_id,user_id,staff_type,first_name,last_name,phone,email,licence_number,licence_expiry,
                     emergency_contact_name,emergency_contact_phone,status,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                array_merge([$this->tenantId()], $values, [$userId])
            );
            $id = (int)$this->db->lastInsertId();
            $this->log($userId, 'transport.staff.created', 'Staff', $id, 'Added transport ' . strtolower($type) . ' profile.');
            return $id;
        });
    }

    public function saveRoute(array $data, int $userId): int
    {
        $this->assertActorTenant($userId);
        $name = $this->requiredText($data, 'name', 120);
        $description = $this->optionalText($data['description'] ?? '', 500);
        $status = $this->enum($data['status'] ?? 'Active', ['Active', 'Inactive'], 'Select a valid route status.');
        $stopNames = is_array($data['stop_name'] ?? null) ? $data['stop_name'] : [];
        if ($stopNames === [] || count($stopNames) > 100) {
            throw new RuntimeException('Add at least one route stop, with no more than 100 stops.');
        }

        return $this->transaction(function () use ($data, $userId, $name, $description, $status, $stopNames): int {
            $routeId = (int)($data['route_id'] ?? 0);
            $existingStopIds = [];
            $beforeSignature = null;
            if ($routeId > 0) {
                $existingRoute = $this->db->queryOne(
                    'SELECT id,name,description,status FROM transport_routes WHERE id=? AND tenant_id=? FOR UPDATE',
                    [$routeId, $this->tenantId()]
                );
                if (!$existingRoute) {
                    throw new RuntimeException('The selected route was not found.');
                }
                $beforeStops = $this->db->query(
                    'SELECT stop_order,name,address,morning_pickup_time,morning_dropoff_time,
                            afternoon_pickup_time,afternoon_dropoff_time,latitude,longitude,transport_charge
                     FROM transport_route_stops WHERE route_id=? AND tenant_id=? ORDER BY stop_order',
                    [$routeId, $this->tenantId()]
                );
                $beforeSignature = json_encode([$existingRoute['name'], $existingRoute['description'], $existingRoute['status'], $beforeStops]);
                $this->db->execute('UPDATE transport_routes SET name=?,description=?,status=? WHERE id=? AND tenant_id=?', [$name, $description, $status, $routeId, $this->tenantId()]);
                $existingStopIds = array_map(
                    'intval',
                    array_column($this->db->query('SELECT id FROM transport_route_stops WHERE route_id=? AND tenant_id=?', [$routeId, $this->tenantId()]), 'id')
                );
                $this->db->execute('UPDATE transport_route_stops SET stop_order=stop_order+1000 WHERE route_id=? AND tenant_id=?', [$routeId, $this->tenantId()]);
            } else {
                $this->db->execute(
                    'INSERT INTO transport_routes (tenant_id,name,description,status,created_by) VALUES (?, ?, ?, ?, ?)',
                    [$this->tenantId(), $name, $description, $status, $userId]
                );
                $routeId = (int)$this->db->lastInsertId();
            }

            $addresses = (array)($data['stop_address'] ?? []);
            $stopIds = (array)($data['stop_id'] ?? []);
            $morningPickup = (array)($data['morning_pickup_time'] ?? []);
            $morningDropoff = (array)($data['morning_dropoff_time'] ?? []);
            $afternoonPickup = (array)($data['afternoon_pickup_time'] ?? []);
            $afternoonDropoff = (array)($data['afternoon_dropoff_time'] ?? []);
            $charges = (array)($data['transport_charge'] ?? []);
            $latitudes = (array)($data['latitude'] ?? []);
            $longitudes = (array)($data['longitude'] ?? []);
            $retainedStopIds = [];
            foreach (array_values($stopNames) as $index => $rawName) {
                $stopName = trim((string)$rawName);
                if ($stopName === '' || mb_strlen($stopName) > 120) {
                    throw new RuntimeException('Every route stop needs a name of at most 120 characters.');
                }
                $charge = $this->positiveOrZeroAmount($charges[$index] ?? '0', 'Enter a valid transport charge.');
                $latitude = $this->optionalCoordinate($latitudes[$index] ?? '', -90, 90);
                $longitude = $this->optionalCoordinate($longitudes[$index] ?? '', -180, 180);
                if (($latitude === null) !== ($longitude === null)) {
                    throw new RuntimeException('Enter both GPS coordinates or leave both blank.');
                }
                $stopData = [
                    $index + 1,
                    $stopName,
                    $this->optionalText($addresses[$index] ?? '', 255),
                    $this->optionalTime($morningPickup[$index] ?? ''),
                    $this->optionalTime($morningDropoff[$index] ?? ''),
                    $this->optionalTime($afternoonPickup[$index] ?? ''),
                    $this->optionalTime($afternoonDropoff[$index] ?? ''),
                    $latitude,
                    $longitude,
                    number_format($charge, 2, '.', ''),
                ];
                $stopId = $this->optionalId($stopIds[$index] ?? null);
                if ($stopId !== null) {
                    if (!in_array($stopId, $existingStopIds, true)) {
                        throw new RuntimeException('A route stop does not belong to this route.');
                    }
                    $this->db->execute(
                        'UPDATE transport_route_stops
                         SET stop_order=?,name=?,address=?,morning_pickup_time=?,morning_dropoff_time=?,
                             afternoon_pickup_time=?,afternoon_dropoff_time=?,latitude=?,longitude=?,transport_charge=?
                         WHERE id=? AND route_id=? AND tenant_id=?',
                        array_merge($stopData, [$stopId, $routeId, $this->tenantId()])
                    );
                    $retainedStopIds[] = $stopId;
                } else {
                    $this->db->execute(
                        'INSERT INTO transport_route_stops
                            (tenant_id,route_id,stop_order,name,address,morning_pickup_time,morning_dropoff_time,
                             afternoon_pickup_time,afternoon_dropoff_time,latitude,longitude,transport_charge)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                        array_merge([$this->tenantId(), $routeId], $stopData)
                    );
                    $retainedStopIds[] = (int)$this->db->lastInsertId();
                }
            }
            foreach (array_diff($existingStopIds, $retainedStopIds) as $removedStopId) {
                if ($this->db->queryOne(
                    'SELECT id FROM transport_student_allocations
                     WHERE tenant_id=? AND (pickup_stop_id=? OR dropoff_stop_id=?) LIMIT 1',
                    [$this->tenantId(), $removedStopId, $removedStopId]
                ) || $this->db->queryOne(
                    'SELECT id FROM transport_trip_attendance
                     WHERE tenant_id=? AND (pickup_stop_id=? OR dropoff_stop_id=?) LIMIT 1',
                    [$this->tenantId(), $removedStopId, $removedStopId]
                )) {
                    throw new RuntimeException('A stop used in an allocation or trip history cannot be removed.');
                }
                $this->db->execute('DELETE FROM transport_route_stops WHERE id=? AND route_id=? AND tenant_id=?', [$removedStopId, $routeId, $this->tenantId()]);
            }
            if ($beforeSignature !== null) {
                $afterStops = $this->db->query(
                    'SELECT stop_order,name,address,morning_pickup_time,morning_dropoff_time,
                            afternoon_pickup_time,afternoon_dropoff_time,latitude,longitude,transport_charge
                     FROM transport_route_stops WHERE route_id=? AND tenant_id=? ORDER BY stop_order',
                    [$routeId, $this->tenantId()]
                );
                $afterSignature = json_encode([$name, $description, $status, $afterStops]);
                if ($beforeSignature !== $afterSignature) {
                    $this->queueRouteChangeNotifications($routeId, $name, $userId);
                }
            }
            $this->log($userId, 'transport.route.saved', 'Route', $routeId, 'Saved route ' . $name . ' with ' . count($stopNames) . ' stops.');
            return $routeId;
        });
    }

    public function createAllocation(array $data, int $userId): int
    {
        $this->assertActorTenant($userId);
        $studentId = $this->requiredId($data['student_id'] ?? null, 'Select an active student.');
        $vehicleId = $this->requiredId($data['vehicle_id'] ?? null, 'Select a vehicle.');
        $routeId = $this->requiredId($data['route_id'] ?? null, 'Select a route.');
        $pickupId = $this->requiredId($data['pickup_stop_id'] ?? null, 'Select a pickup stop.');
        $dropoffId = $this->requiredId($data['dropoff_stop_id'] ?? null, 'Select a drop-off stop.');
        $schedule = $this->enum($data['schedule'] ?? '', ['Morning', 'Afternoon', 'Both'], 'Select a valid transport schedule.');
        $feeInput = trim((string)($data['transport_fee'] ?? ''));
        $fee = $feeInput === '' ? null : $this->positiveOrZeroAmount($feeInput, 'Enter a valid transport fee.');
        $startDate = $this->requiredDate($data['start_date'] ?? '');
        $endDate = $this->optionalDate($data['end_date'] ?? '');
        if ($endDate !== null && $endDate < $startDate) {
            throw new RuntimeException('The allocation end date cannot be before its start date.');
        }

        return $this->transaction(function () use ($studentId, $vehicleId, $routeId, $pickupId, $dropoffId, $schedule, $fee, $startDate, $endDate, $userId): int {
            if (!$this->db->queryOne(
                "SELECT id FROM students
                 WHERE id=? AND tenant_id=? AND status='Active' AND is_active=1 AND deleted_at IS NULL FOR UPDATE",
                [$studentId, $this->tenantId()]
            )) {
                throw new RuntimeException('Select an active student from the existing student register.');
            }
            $vehicle = $this->db->queryOne(
                "SELECT id,seating_capacity FROM transport_vehicles WHERE id=? AND tenant_id=? AND status='Active' FOR UPDATE",
                [$vehicleId, $this->tenantId()]
            );
            if (!$vehicle) {
                throw new RuntimeException('Select an active vehicle.');
            }
            if (!$this->db->queryOne("SELECT id FROM transport_routes WHERE id=? AND tenant_id=? AND status='Active'", [$routeId, $this->tenantId()])) {
                throw new RuntimeException('Select an active route.');
            }
            $stops = $this->db->query(
                'SELECT id FROM transport_route_stops WHERE route_id=? AND tenant_id=? AND id IN (?,?)',
                [$routeId, $this->tenantId(), $pickupId, $dropoffId]
            );
            if (count($stops) !== 2) {
                throw new RuntimeException('Pickup and drop-off stops must belong to the selected route.');
            }
            $transportFee = $fee;
            if ($transportFee === null) {
                $transportFee = (float)($this->db->queryOne(
                    'SELECT transport_charge FROM transport_route_stops WHERE id=? AND route_id=? AND tenant_id=?',
                    [$pickupId, $routeId, $this->tenantId()]
                )['transport_charge'] ?? 0);
            }
            if ($this->db->queryOne(
                "SELECT id FROM transport_student_allocations
                 WHERE student_id=? AND tenant_id=? AND status='Active'
                   AND start_date<=COALESCE(?, '9999-12-31')
                   AND (end_date IS NULL OR end_date>=?)
                 LIMIT 1 FOR UPDATE",
                [$studentId, $this->tenantId(), $endDate, $startDate]
            )) {
                throw new RuntimeException('This student already has an active transport allocation.');
            }
            $this->assertVehicleCapacity(
                $vehicleId,
                (int)$vehicle['seating_capacity'],
                ['start_date' => $startDate, 'end_date' => $endDate]
            );

            $this->db->execute(
                'INSERT INTO transport_student_allocations
                    (tenant_id,student_id,vehicle_id,route_id,pickup_stop_id,dropoff_stop_id,schedule,transport_fee,
                     start_date,end_date,status,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$this->tenantId(), $studentId, $vehicleId, $routeId, $pickupId, $dropoffId, $schedule, number_format($transportFee, 2, '.', ''), $startDate, $endDate, 'Active', $userId]
            );
            $id = (int)$this->db->lastInsertId();
            $this->log($userId, 'transport.allocation.created', 'Allocation', $id, 'Allocated student #' . $studentId . ' to vehicle #' . $vehicleId . '.');
            return $id;
        });
    }

    public function setAllocationStatus(int $allocationId, string $status, int $userId): void
    {
        $this->assertActorTenant($userId);
        if (!in_array($status, ['Active', 'Suspended', 'Ended'], true)) {
            throw new RuntimeException('Select a valid allocation status.');
        }
        $this->transaction(function () use ($allocationId, $status, $userId): void {
            $allocation = $this->db->queryOne(
                'SELECT id,student_id,vehicle_id,status,start_date,end_date FROM transport_student_allocations WHERE id=? AND tenant_id=? FOR UPDATE',
                [$allocationId, $this->tenantId()]
            );
            if (!$allocation) {
                throw new RuntimeException('The selected allocation was not found.');
            }
            if ($status === 'Active') {
                $vehicle = $this->db->queryOne(
                    'SELECT id,seating_capacity FROM transport_vehicles WHERE id=? AND tenant_id=? AND status=\'Active\' FOR UPDATE',
                    [$allocation['vehicle_id'], $this->tenantId()]
                );
                if (!$vehicle) {
                    throw new RuntimeException('An allocation can only be activated for an active vehicle.');
                }
                if ($this->db->queryOne(
                    "SELECT id FROM transport_student_allocations
                     WHERE student_id=? AND tenant_id=? AND id<>? AND status='Active'
                       AND start_date<=COALESCE(?, '9999-12-31')
                       AND (end_date IS NULL OR end_date>=?) LIMIT 1 FOR UPDATE",
                    [$allocation['student_id'], $this->tenantId(), $allocationId, $allocation['end_date'], $allocation['start_date']]
                )) {
                    throw new RuntimeException('This student already has another active transport allocation.');
                }
                $this->assertVehicleCapacity(
                    (int)$allocation['vehicle_id'],
                    (int)$vehicle['seating_capacity'],
                    ['start_date' => $allocation['start_date'], 'end_date' => $allocation['end_date']],
                    $allocationId
                );
            }
            $this->db->execute('UPDATE transport_student_allocations SET status=? WHERE id=? AND tenant_id=?', [$status, $allocationId, $this->tenantId()]);
            $this->log($userId, 'transport.allocation.' . strtolower($status), 'Allocation', $allocationId, 'Changed allocation status to ' . $status . '.');
        });
    }

    public function createTrip(array $data, int $userId): int
    {
        $this->assertActorTenant($userId);
        $vehicleId = $this->requiredId($data['vehicle_id'] ?? null, 'Select a vehicle.');
        $routeId = $this->requiredId($data['route_id'] ?? null, 'Select a route.');
        $driverId = $this->requiredId($data['driver_id'] ?? null, 'Select a driver.');
        $date = $this->requiredDate($data['trip_date'] ?? '');
        $shift = $this->enum($data['shift'] ?? '', ['Morning', 'Afternoon'], 'Select Morning or Afternoon.');

        return $this->transaction(function () use ($vehicleId, $routeId, $driverId, $date, $shift, $userId): int {
            $vehicle = $this->db->queryOne(
                "SELECT id,assigned_conductor_id FROM transport_vehicles WHERE id=? AND tenant_id=? AND status='Active' FOR UPDATE",
                [$vehicleId, $this->tenantId()]
            );
            if (!$vehicle || !$this->db->queryOne("SELECT id FROM transport_routes WHERE id=? AND tenant_id=? AND status='Active'", [$routeId, $this->tenantId()])) {
                throw new RuntimeException('Select an active vehicle and route.');
            }
            if (!$this->db->queryOne(
                "SELECT id FROM transport_staff WHERE id=? AND tenant_id=? AND staff_type='Driver' AND status='Active'",
                [$driverId, $this->tenantId()]
            )) {
                throw new RuntimeException('Select an active driver.');
            }
            $this->db->execute(
                "INSERT INTO transport_trips (tenant_id,vehicle_id,route_id,driver_id,conductor_id,trip_date,shift,created_by)
                 VALUES (?,?,?,?,?,?,?,?)",
                [$this->tenantId(), $vehicleId, $routeId, $driverId, $vehicle['assigned_conductor_id'], $date, $shift, $userId]
            );
            $tripId = (int)$this->db->lastInsertId();
            $students = $this->db->query(
                "SELECT a.student_id, a.pickup_stop_id, a.dropoff_stop_id
                 FROM transport_student_allocations a
                 WHERE a.tenant_id=? AND a.vehicle_id=? AND a.route_id=? AND a.status='Active'
                   AND a.start_date<=? AND (a.end_date IS NULL OR a.end_date>=?)
                   AND (a.schedule=? OR a.schedule='Both')
                 ORDER BY a.pickup_stop_id, a.student_id",
                [$this->tenantId(), $vehicleId, $routeId, $date, $date, $shift]
            );
            foreach ($students as $student) {
                $this->db->execute(
                    'INSERT INTO transport_trip_attendance (tenant_id,trip_id,student_id,pickup_stop_id,dropoff_stop_id)
                     VALUES (?,?,?,?,?)',
                    [$this->tenantId(), $tripId, $student['student_id'], $student['pickup_stop_id'], $student['dropoff_stop_id']]
                );
            }
            $this->log($userId, 'transport.trip.created', 'Trip', $tripId, 'Scheduled ' . strtolower($shift) . ' trip for ' . count($students) . ' student(s).');
            return $tripId;
        });
    }

    public function tripAttendance(int $tripId, bool $includeParentContacts): array
    {
        return $this->db->query(
            "SELECT ta.id, ta.status, ta.boarded_at, ta.dropped_off_at, ta.notes,
                    ta.student_id, ta.pickup_stop_id, ta.dropoff_stop_id,
                    s.first_name, s.last_name, s.admission_number,
                    ps.name AS pickup_stop, ds.name AS dropoff_stop,
                    " . ($includeParentContacts
                ? "COALESCE(NULLIF(s.guardian_phone,''),NULLIF(s.father_phone,''),s.mother_phone) AS parent_phone"
                : 'NULL AS parent_phone') . "
             FROM transport_trip_attendance ta
             JOIN students s ON s.id=ta.student_id AND s.tenant_id=ta.tenant_id
             JOIN transport_route_stops ps ON ps.id=ta.pickup_stop_id AND ps.tenant_id=ta.tenant_id
             JOIN transport_route_stops ds ON ds.id=ta.dropoff_stop_id AND ds.tenant_id=ta.tenant_id
             WHERE ta.trip_id=? AND ta.tenant_id=?
             ORDER BY ta.pickup_stop_id, s.last_name, s.first_name",
            [$tripId, $this->tenantId()]
        );
    }

    public function attendanceHistory(int $tripId): array
    {
        return $this->db->query(
            "SELECT e.previous_status,e.new_status,e.changed_at,e.notes,
                    s.admission_number,s.first_name,s.last_name,u.first_name AS actor_first_name,u.last_name AS actor_last_name
             FROM transport_trip_attendance_events e
             JOIN transport_trip_attendance ta ON ta.id=e.attendance_id AND ta.tenant_id=e.tenant_id
             JOIN students s ON s.id=ta.student_id AND s.tenant_id=ta.tenant_id
             LEFT JOIN users u ON u.id=e.changed_by AND u.tenant_id=e.tenant_id
             WHERE ta.trip_id=? AND e.tenant_id=?
             ORDER BY e.changed_at DESC,e.id DESC LIMIT 200",
            [$tripId, $this->tenantId()]
        );
    }

    public function updateAttendance(int $attendanceId, int $tripId, string $status, string $notes, int $userId): void
    {
        $this->assertActorTenant($userId);
        if (!in_array($status, ['Not Boarded', 'Boarded', 'Dropped Off', 'Absent'], true)) {
            throw new RuntimeException('Select a valid attendance status.');
        }
        $notes = $this->optionalText($notes, 500);
        $this->transaction(function () use ($attendanceId, $tripId, $status, $notes, $userId): void {
            $attendance = $this->db->queryOne(
                "SELECT ta.id, ta.trip_id, ta.student_id, ta.status, t.status AS trip_status,
                        s.guardian_phone, s.father_phone, s.mother_phone, s.first_name, s.last_name
                 FROM transport_trip_attendance ta
                 JOIN transport_trips t ON t.id=ta.trip_id AND t.tenant_id=ta.tenant_id
                 JOIN students s ON s.id=ta.student_id AND s.tenant_id=ta.tenant_id
                 WHERE ta.id=? AND ta.trip_id=? AND ta.tenant_id=? FOR UPDATE",
                [$attendanceId, $tripId, $this->tenantId()]
            );
            if (!$attendance || !in_array($attendance['trip_status'], ['Scheduled', 'In Progress'], true)) {
                throw new RuntimeException('Attendance can only be changed on a scheduled or active trip.');
            }
            $oldStatus = $attendance['status'];
            if ($oldStatus === $status && $notes === null) {
                return;
            }
            $this->db->execute(
                "UPDATE transport_trip_attendance
                 SET status=?, notes=?, recorded_by=?,
                     boarded_at=CASE WHEN ?='Boarded' AND boarded_at IS NULL THEN NOW() ELSE boarded_at END,
                     dropped_off_at=CASE WHEN ?='Dropped Off' AND dropped_off_at IS NULL THEN NOW() ELSE dropped_off_at END
                 WHERE id=? AND tenant_id=?",
                [$status, $notes, $userId, $status, $status, $attendanceId, $this->tenantId()]
            );
            $this->db->execute(
                'INSERT INTO transport_trip_attendance_events
                    (tenant_id,attendance_id,previous_status,new_status,changed_by,notes) VALUES (?,?,?,?,?,?)',
                [$this->tenantId(), $attendanceId, $oldStatus, $status, $userId, $notes]
            );
            if (in_array($status, ['Boarded', 'Dropped Off'], true) && $status !== $oldStatus) {
                $phone = trim((string)($attendance['guardian_phone'] ?: $attendance['father_phone'] ?: $attendance['mother_phone'] ?: ''));
                if ($phone !== '') {
                    $message = $attendance['first_name'] . ' ' . $attendance['last_name']
                        . ($status === 'Boarded' ? ' boarded the school transport.' : ' was dropped off by school transport.');
                    $this->db->execute(
                        'INSERT INTO transport_notifications (tenant_id,student_id,phone_number,message,event_type,created_by)
                         VALUES (?,?,?,?,?,?)',
                        [$this->tenantId(), $attendance['student_id'], $phone, $message, $status, $userId]
                    );
                }
            }
            $this->log($userId, 'transport.attendance.' . strtolower(str_replace(' ', '_', $status)), 'Attendance', $attendanceId, 'Changed student transport attendance from ' . $oldStatus . ' to ' . $status . '.');
        });
    }

    public function updateTrip(int $tripId, array $data, int $userId): void
    {
        $this->assertActorTenant($userId);
        $action = $this->enum($data['action'] ?? '', ['start', 'complete', 'cancel', 'incident'], 'Select a valid trip action.');
        $incident = $this->optionalText($data['incident_notes'] ?? '', 5000);
        $this->transaction(function () use ($tripId, $action, $incident, $data, $userId): void {
            $trip = $this->db->queryOne('SELECT * FROM transport_trips WHERE id=? AND tenant_id=? FOR UPDATE', [$tripId, $this->tenantId()]);
            if (!$trip) {
                throw new RuntimeException('The selected trip was not found.');
            }
            if ($action === 'start') {
                if ($trip['status'] !== 'Scheduled') {
                    throw new RuntimeException('Only a scheduled trip can be started.');
                }
                $odometer = $this->optionalNonNegativeDecimal($data['odometer'] ?? '', 'Enter a valid starting odometer reading.');
                $this->db->execute(
                    "UPDATE transport_trips SET status='In Progress',started_at=NOW(),start_odometer=?,incident_notes=COALESCE(?,incident_notes) WHERE id=? AND tenant_id=?",
                    [$odometer, $incident, $tripId, $this->tenantId()]
                );
            } elseif ($action === 'complete') {
                if ($trip['status'] !== 'In Progress') {
                    throw new RuntimeException('Only an active trip can be completed.');
                }
                $odometer = $this->optionalNonNegativeDecimal($data['odometer'] ?? '', 'Enter a valid ending odometer reading.');
                if ($odometer !== null && $trip['start_odometer'] !== null && $odometer < (float)$trip['start_odometer']) {
                    throw new RuntimeException('The ending odometer cannot be below the starting reading.');
                }
                $this->db->execute(
                    "UPDATE transport_trips SET status='Completed',completed_at=NOW(),end_odometer=?,incident_notes=COALESCE(?,incident_notes) WHERE id=? AND tenant_id=?",
                    [$odometer, $incident, $tripId, $this->tenantId()]
                );
            } elseif ($action === 'cancel') {
                if (!in_array($trip['status'], ['Scheduled', 'In Progress'], true)) {
                    throw new RuntimeException('Only a scheduled or active trip can be cancelled.');
                }
                $this->db->execute(
                    "UPDATE transport_trips SET status='Cancelled',completed_at=NOW(),incident_notes=COALESCE(?,incident_notes) WHERE id=? AND tenant_id=?",
                    [$incident, $tripId, $this->tenantId()]
                );
            } else {
                if ($incident === null) {
                    throw new RuntimeException('Enter an incident or delay note.');
                }
                $notificationType = $this->enum(
                    $data['notification_type'] ?? 'Incident',
                    ['Incident', 'Delay', 'Route Change'],
                    'Select a valid parent notification type.'
                );
                $existing = trim((string)$trip['incident_notes']);
                $combined = $existing === '' ? $incident : $existing . "\n" . date('Y-m-d H:i') . ': ' . $incident;
                $this->db->execute('UPDATE transport_trips SET incident_notes=? WHERE id=? AND tenant_id=?', [$combined, $tripId, $this->tenantId()]);
                $this->queueTripNotifications($tripId, $incident, $userId, $notificationType);
            }
            $this->log($userId, 'transport.trip.' . $action, 'Trip', $tripId, 'Trip ' . $action . ' action recorded.');
        });
    }

    public function recordFuel(array $data, int $userId): int
    {
        $this->assertActorTenant($userId);
        $vehicleId = $this->requiredId($data['vehicle_id'] ?? null, 'Select a vehicle.');
        $date = $this->requiredDate($data['purchase_date'] ?? '');
        $litres = $this->positiveDecimal($data['litres'] ?? null, 'Enter a fuel quantity greater than zero.');
        $cost = $this->positiveOrZeroAmount($data['cost'] ?? null, 'Enter a valid fuel cost.');
        if ($cost <= 0) {
            throw new RuntimeException('Fuel cost must be greater than zero.');
        }
        $odometer = $this->optionalNonNegativeDecimal($data['odometer'] ?? '', 'Enter a valid odometer reading.');
        return $this->transaction(function () use ($data, $userId, $vehicleId, $date, $litres, $cost, $odometer): int {
            if (!$this->db->queryOne('SELECT id FROM transport_vehicles WHERE id=? AND tenant_id=? FOR UPDATE', [$vehicleId, $this->tenantId()])) {
                throw new RuntimeException('The selected vehicle was not found.');
            }
            $this->db->execute(
                'INSERT INTO transport_fuel_records
                    (tenant_id,vehicle_id,purchase_date,litres,cost,odometer,supplier,reference_number,notes,recorded_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?)',
                [
                    $this->tenantId(), $vehicleId, $date, number_format($litres, 2, '.', ''), number_format($cost, 2, '.', ''), $odometer,
                    $this->optionalText($data['supplier'] ?? '', 150),
                    $this->optionalText($data['reference_number'] ?? '', 100),
                    $this->optionalText($data['notes'] ?? '', 500), $userId,
                ]
            );
            $id = (int)$this->db->lastInsertId();
            $this->log($userId, 'transport.fuel.recorded', 'Fuel', $id, 'Recorded fuel purchase for vehicle #' . $vehicleId . '.');
            return $id;
        });
    }

    public function recordMaintenance(array $data, int $userId): int
    {
        $this->assertActorTenant($userId);
        $vehicleId = $this->requiredId($data['vehicle_id'] ?? null, 'Select a vehicle.');
        $type = $this->requiredText($data, 'maintenance_type', 100);
        $description = $this->requiredText($data, 'description', 5000);
        $serviceDate = $this->requiredDate($data['service_date'] ?? '');
        $nextDate = $this->optionalDate($data['next_service_date'] ?? '');
        $cost = $this->positiveOrZeroAmount($data['cost'] ?? '0', 'Enter a valid service cost.');
        $odometer = $this->optionalNonNegativeDecimal($data['odometer'] ?? '', 'Enter a valid odometer reading.');
        $status = $this->enum($data['status'] ?? 'Completed', ['Scheduled', 'Completed', 'Cancelled'], 'Select a valid maintenance status.');
        return $this->transaction(function () use ($data, $userId, $vehicleId, $type, $description, $serviceDate, $nextDate, $cost, $odometer, $status): int {
            if (!$this->db->queryOne('SELECT id FROM transport_vehicles WHERE id=? AND tenant_id=? FOR UPDATE', [$vehicleId, $this->tenantId()])) {
                throw new RuntimeException('The selected vehicle was not found.');
            }
            $this->db->execute(
                'INSERT INTO transport_maintenance_records
                    (tenant_id,vehicle_id,maintenance_type,description,service_date,next_service_date,odometer,cost,supplier,status,recorded_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $this->tenantId(), $vehicleId, $type, $description, $serviceDate, $nextDate, $odometer,
                    number_format($cost, 2, '.', ''), $this->optionalText($data['supplier'] ?? '', 150), $status, $userId,
                ]
            );
            $id = (int)$this->db->lastInsertId();
            if ($status === 'Completed') {
                $this->db->execute(
                    "UPDATE transport_vehicles SET status=CASE WHEN status='Maintenance' THEN 'Active' ELSE status END WHERE id=? AND tenant_id=?",
                    [$vehicleId, $this->tenantId()]
                );
            } elseif ($status === 'Scheduled') {
                $this->db->execute("UPDATE transport_vehicles SET status='Maintenance' WHERE id=? AND tenant_id=?", [$vehicleId, $this->tenantId()]);
            }
            $this->log($userId, 'transport.maintenance.recorded', 'Maintenance', $id, 'Recorded ' . strtolower($type) . ' maintenance for vehicle #' . $vehicleId . '.');
            return $id;
        });
    }

    public function requestSchoolTrip(array $data, int $userId): int
    {
        $this->assertActorTenant($userId);
        $title = $this->requiredText($data, 'title', 150);
        $destination = $this->requiredText($data, 'destination', 255);
        $purpose = $this->requiredText($data, 'purpose', 5000);
        $departure = $this->requiredDateTime($data['departure_at'] ?? '');
        $return = $this->requiredDateTime($data['return_at'] ?? '');
        if ($return <= $departure) {
            throw new RuntimeException('The return time must be after the departure time.');
        }
        $passengers = filter_var($data['passengers'] ?? null, FILTER_VALIDATE_INT);
        if ($passengers === false || $passengers < 1 || $passengers > 500) {
            throw new RuntimeException('Passenger count must be between 1 and 500.');
        }
        $cost = $this->positiveOrZeroAmount($data['estimated_cost'] ?? '0', 'Enter a valid estimated cost.');
        return $this->transaction(function () use ($title, $destination, $purpose, $departure, $return, $passengers, $cost, $userId): int {
            $this->db->execute(
                'INSERT INTO transport_school_trip_requests
                    (tenant_id,title,destination,purpose,departure_at,return_at,passengers,estimated_cost,requested_by)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [$this->tenantId(), $title, $destination, $purpose, $departure, $return, $passengers, number_format($cost, 2, '.', ''), $userId]
            );
            $id = (int)$this->db->lastInsertId();
            $this->log($userId, 'transport.school_trip.requested', 'SchoolTrip', $id, 'Requested school trip to ' . $destination . '.');
            return $id;
        });
    }

    public function decideSchoolTrip(int $requestId, array $data, int $userId): void
    {
        $this->assertActorTenant($userId);
        $decision = $this->enum($data['decision'] ?? '', ['Approved', 'Rejected'], 'Choose approve or reject.');
        $notes = $this->optionalText($data['decision_notes'] ?? '', 500);
        $vehicleId = $decision === 'Approved' ? $this->requiredId($data['vehicle_id'] ?? null, 'Select a vehicle.') : null;
        $driverId = $decision === 'Approved' ? $this->requiredId($data['driver_id'] ?? null, 'Select a driver.') : null;
        $this->transaction(function () use ($requestId, $decision, $notes, $vehicleId, $driverId, $userId): void {
            $request = $this->db->queryOne('SELECT * FROM transport_school_trip_requests WHERE id=? AND tenant_id=? FOR UPDATE', [$requestId, $this->tenantId()]);
            if (!$request || $request['status'] !== 'Pending') {
                throw new RuntimeException('Only a pending school trip request can be decided.');
            }
            if ($decision === 'Approved') {
                $vehicle = $this->db->queryOne(
                    "SELECT id,seating_capacity FROM transport_vehicles WHERE id=? AND tenant_id=? AND status='Active' FOR UPDATE",
                    [$vehicleId, $this->tenantId()]
                );
                $driver = $this->db->queryOne(
                    "SELECT id FROM transport_staff WHERE id=? AND tenant_id=? AND staff_type='Driver' AND status='Active'",
                    [$driverId, $this->tenantId()]
                );
                if (!$vehicle || !$driver) {
                    throw new RuntimeException('Select an active vehicle and driver.');
                }
                if ((int)$request['passengers'] > (int)$vehicle['seating_capacity']) {
                    throw new RuntimeException('The selected vehicle does not have enough seats for this trip.');
                }
                $conflict = $this->db->queryOne(
                    "SELECT id FROM transport_school_trip_requests
                     WHERE tenant_id=? AND status='Approved' AND vehicle_id=? AND id<>?
                       AND departure_at<? AND return_at>?
                     LIMIT 1 FOR UPDATE",
                    [$this->tenantId(), $vehicleId, $requestId, $request['return_at'], $request['departure_at']]
                );
                if ($conflict) {
                    throw new RuntimeException('The selected vehicle is already assigned to an overlapping school trip.');
                }
                $driverConflict = $this->db->queryOne(
                    "SELECT id FROM transport_school_trip_requests
                     WHERE tenant_id=? AND status='Approved' AND driver_id=? AND id<>?
                       AND departure_at<? AND return_at>?
                     LIMIT 1 FOR UPDATE",
                    [$this->tenantId(), $driverId, $requestId, $request['return_at'], $request['departure_at']]
                );
                if ($driverConflict) {
                    throw new RuntimeException('The selected driver is already assigned to an overlapping school trip.');
                }
                if ($this->db->queryOne(
                    "SELECT id FROM transport_trips
                     WHERE tenant_id=? AND status IN ('Scheduled','In Progress')
                       AND vehicle_id=? AND trip_date BETWEEN DATE(?) AND DATE(?)
                     LIMIT 1 FOR UPDATE",
                    [$this->tenantId(), $vehicleId, $request['departure_at'], $request['return_at']]
                )) {
                    throw new RuntimeException('The selected vehicle has a daily route trip during this school-trip period.');
                }
                if ($this->db->queryOne(
                    "SELECT id FROM transport_trips
                     WHERE tenant_id=? AND status IN ('Scheduled','In Progress')
                       AND driver_id=? AND trip_date BETWEEN DATE(?) AND DATE(?)
                     LIMIT 1 FOR UPDATE",
                    [$this->tenantId(), $driverId, $request['departure_at'], $request['return_at']]
                )) {
                    throw new RuntimeException('The selected driver has a daily route trip during this school-trip period.');
                }
            }
            $this->db->execute(
                'UPDATE transport_school_trip_requests
                 SET status=?, decided_by=?, vehicle_id=?, driver_id=?, decision_notes=? WHERE id=? AND tenant_id=?',
                [$decision, $userId, $decision === 'Approved' ? $vehicleId : null, $decision === 'Approved' ? $driverId : null, $notes, $requestId, $this->tenantId()]
            );
            $this->log($userId, 'transport.school_trip.' . strtolower($decision), 'SchoolTrip', $requestId, $decision . ' school trip request.');
        });
    }

    public function generateFees(string $academicYear, int $term, int $userId): int
    {
        $this->assertActorTenant($userId);
        $academicYear = trim($academicYear);
        if (!preg_match('/^\d{4}\/\d{4}$/', $academicYear) || $term < 1 || $term > 3) {
            throw new RuntimeException('Enter a valid academic year and term.');
        }
        return $this->transaction(function () use ($academicYear, $term, $userId): int {
            $allocations = $this->db->query(
                "SELECT a.id, a.student_id, a.transport_fee, r.name AS route_name
                 FROM transport_student_allocations a
                 JOIN transport_routes r ON r.id=a.route_id AND r.tenant_id=a.tenant_id
                 WHERE a.tenant_id=? AND a.status='Active' AND a.transport_fee>0
                   AND a.start_date<=CURDATE() AND (a.end_date IS NULL OR a.end_date>=CURDATE())
                 ORDER BY a.id FOR UPDATE",
                [$this->tenantId()]
            );
            $billed = 0;
            foreach ($allocations as $allocation) {
                if ($this->db->queryOne(
                    'SELECT id FROM transport_fee_bills WHERE allocation_id=? AND tenant_id=? AND academic_year=? AND term=? FOR UPDATE',
                    [$allocation['id'], $this->tenantId(), $academicYear, $term]
                )) {
                    continue;
                }
                $description = 'Transport fee - ' . $allocation['route_name'] . ' (' . $academicYear . ', Term ' . $term . ')';
                $invoice = $this->finance->billTransportCharge(
                    (int)$allocation['student_id'],
                    (float)$allocation['transport_fee'],
                    $description,
                    $academicYear,
                    $term,
                    $userId
                );
                $this->db->execute(
                    'INSERT INTO transport_fee_bills (tenant_id,allocation_id,academic_year,term,invoice_id,invoice_item_id)
                     VALUES (?,?,?,?,?,?)',
                    [$this->tenantId(), $allocation['id'], $academicYear, $term, $invoice['invoice_id'], $invoice['invoice_item_id']]
                );
                $billed++;
            }
            $this->log($userId, 'transport.fees.generated', 'FeeBilling', null, 'Generated ' . $billed . ' transport charge(s) for ' . $academicYear . ' Term ' . $term . '.');
            return $billed;
        });
    }

    public function reportSheets(): array
    {
        $vehicles = $this->db->query(
            "SELECT v.registration_number,v.vehicle_type,v.make_model,v.seating_capacity,v.fuel_type,v.status,
                    v.insurance_expiry,v.inspection_expiry,CONCAT(d.first_name,' ',d.last_name) AS driver,
                    v.allocated_students
             FROM (SELECT v.*, (SELECT COUNT(*) FROM transport_student_allocations a
                   WHERE a.vehicle_id=v.id AND a.tenant_id=v.tenant_id AND a.status='Active' AND a.start_date<=CURDATE()
                     AND (a.end_date IS NULL OR a.end_date>=CURDATE())) AS allocated_students
                   FROM transport_vehicles v WHERE v.tenant_id=?) v
             LEFT JOIN transport_staff d ON d.id=v.assigned_driver_id AND d.tenant_id=v.tenant_id
             ORDER BY v.registration_number",
            [$this->tenantId()]
        );
        $allocations = $this->db->query(
            "SELECT s.admission_number,CONCAT(s.first_name,' ',s.last_name) AS student,v.registration_number,
                    r.name AS route,ps.name AS pickup_stop,ds.name AS dropoff_stop,a.schedule,a.transport_fee,
                    a.start_date,a.end_date,a.status
             FROM transport_student_allocations a
             JOIN students s ON s.id=a.student_id AND s.tenant_id=a.tenant_id
             JOIN transport_vehicles v ON v.id=a.vehicle_id AND v.tenant_id=a.tenant_id
             JOIN transport_routes r ON r.id=a.route_id AND r.tenant_id=a.tenant_id
             JOIN transport_route_stops ps ON ps.id=a.pickup_stop_id AND ps.tenant_id=a.tenant_id
             JOIN transport_route_stops ds ON ds.id=a.dropoff_stop_id AND ds.tenant_id=a.tenant_id
             WHERE a.tenant_id=?
             ORDER BY r.name,s.last_name,s.first_name LIMIT 25000",
            [$this->tenantId()]
        );
        $attendance = $this->db->query(
            "SELECT t.trip_date,t.shift,r.name AS route,v.registration_number,s.admission_number,
                    CONCAT(s.first_name,' ',s.last_name) AS student,ps.name AS pickup_stop,
                    ds.name AS dropoff_stop,ta.status,ta.boarded_at,ta.dropped_off_at
             FROM transport_trip_attendance ta
             JOIN transport_trips t ON t.id=ta.trip_id AND t.tenant_id=ta.tenant_id
             JOIN transport_routes r ON r.id=t.route_id AND r.tenant_id=t.tenant_id
             JOIN transport_vehicles v ON v.id=t.vehicle_id AND v.tenant_id=t.tenant_id
             JOIN students s ON s.id=ta.student_id AND s.tenant_id=ta.tenant_id
             JOIN transport_route_stops ps ON ps.id=ta.pickup_stop_id AND ps.tenant_id=ta.tenant_id
             JOIN transport_route_stops ds ON ds.id=ta.dropoff_stop_id AND ds.tenant_id=ta.tenant_id
             WHERE ta.tenant_id=?
             ORDER BY t.trip_date DESC,t.shift,s.last_name,s.first_name LIMIT 25000",
            [$this->tenantId()]
        );
        $fuel = $this->db->query(
            'SELECT f.purchase_date,v.registration_number,f.litres,f.cost,f.odometer,f.supplier,f.reference_number
             FROM transport_fuel_records f JOIN transport_vehicles v ON v.id=f.vehicle_id AND v.tenant_id=f.tenant_id
             WHERE f.tenant_id=?
             ORDER BY f.purchase_date DESC LIMIT 25000',
            [$this->tenantId()]
        );
        $maintenance = $this->db->query(
            'SELECT m.service_date,v.registration_number,m.maintenance_type,m.description,m.cost,
                    m.odometer,m.next_service_date,m.status,m.supplier
             FROM transport_maintenance_records m JOIN transport_vehicles v ON v.id=m.vehicle_id AND v.tenant_id=m.tenant_id
             WHERE m.tenant_id=?
             ORDER BY m.service_date DESC LIMIT 25000',
            [$this->tenantId()]
        );
        $fees = $this->db->query(
            "SELECT b.academic_year,b.term,s.admission_number,CONCAT(s.first_name,' ',s.last_name) AS student,
                    r.name AS route,ii.description,ii.amount,
                    COALESCE((SELECT SUM(a.amount) FROM finance_payment_allocations a
                              JOIN invoice_items allocated_item ON allocated_item.id=a.invoice_item_id
                              JOIN payments pay ON pay.id=a.payment_id AND pay.tenant_id=allocated_item.tenant_id
                              JOIN finance_payment_reviews pr ON pr.payment_id=pay.id AND pr.status='Approved'
                              WHERE allocated_item.id=ii.id AND allocated_item.tenant_id=ii.tenant_id),0) AS paid,
                    i.status AS invoice_status
             FROM transport_fee_bills b
             JOIN transport_student_allocations sa ON sa.id=b.allocation_id AND sa.tenant_id=b.tenant_id
             JOIN students s ON s.id=sa.student_id AND s.tenant_id=sa.tenant_id
             JOIN transport_routes r ON r.id=sa.route_id AND r.tenant_id=sa.tenant_id
             JOIN invoice_items ii ON ii.id=b.invoice_item_id AND ii.tenant_id=b.tenant_id
             JOIN invoices i ON i.id=b.invoice_id AND i.tenant_id=b.tenant_id
             WHERE b.tenant_id=?
             ORDER BY b.academic_year DESC,b.term DESC,s.last_name",
            [$this->tenantId()]
        );
        $schoolTrips = $this->db->query(
            "SELECT q.title,q.destination,q.departure_at,q.return_at,q.passengers,q.estimated_cost,q.status,
                    v.registration_number,CONCAT(d.first_name,' ',d.last_name) AS driver
             FROM transport_school_trip_requests q
             LEFT JOIN transport_vehicles v ON v.id=q.vehicle_id AND v.tenant_id=q.tenant_id
             LEFT JOIN transport_staff d ON d.id=q.driver_id AND d.tenant_id=q.tenant_id
             WHERE q.tenant_id=?
             ORDER BY q.departure_at DESC LIMIT 25000",
            [$this->tenantId()]
        );
        $trips = $this->db->query(
            "SELECT t.trip_date,t.shift,t.status,v.registration_number,r.name AS route,
                    CONCAT(d.first_name,' ',d.last_name) AS driver,t.start_odometer,t.end_odometer,
                    t.started_at,t.completed_at,t.incident_notes
             FROM transport_trips t
             JOIN transport_vehicles v ON v.id=t.vehicle_id AND v.tenant_id=t.tenant_id
             JOIN transport_routes r ON r.id=t.route_id AND r.tenant_id=t.tenant_id
             JOIN transport_staff d ON d.id=t.driver_id AND d.tenant_id=t.tenant_id
             WHERE t.tenant_id=?
             ORDER BY t.trip_date DESC,t.id DESC LIMIT 25000",
            [$this->tenantId()]
        );

        return [
            ['title' => 'Vehicle register', 'headers' => ['Registration', 'Type', 'Make / model', 'Seats', 'Fuel', 'Status', 'Driver', 'Allocated', 'Insurance expiry', 'Inspection expiry'], 'rows' => array_map(static fn(array $r): array => [$r['registration_number'],$r['vehicle_type'],$r['make_model'],(int)$r['seating_capacity'],$r['fuel_type'],$r['status'],$r['driver'] ?? '',(int)$r['allocated_students'],$r['insurance_expiry'] ?? '',$r['inspection_expiry'] ?? ''], $vehicles)],
            ['title' => 'Student allocations', 'headers' => ['Admission no.','Student','Vehicle','Route','Pickup','Drop-off','Schedule','Fee','Start date','End date','Status'], 'rows' => array_map(static fn(array $r): array => [$r['admission_number'],$r['student'],$r['registration_number'],$r['route'],$r['pickup_stop'],$r['dropoff_stop'],$r['schedule'],(float)$r['transport_fee'],$r['start_date'],$r['end_date'] ?? '',$r['status']], $allocations)],
            ['title' => 'Boarding attendance', 'headers' => ['Date','Shift','Route','Vehicle','Admission no.','Student','Pickup','Drop-off','Status','Boarded at','Dropped off at'], 'rows' => array_map(static fn(array $r): array => [$r['trip_date'],$r['shift'],$r['route'],$r['registration_number'],$r['admission_number'],$r['student'],$r['pickup_stop'],$r['dropoff_stop'],$r['status'],$r['boarded_at'] ?? '',$r['dropped_off_at'] ?? ''], $attendance)],
            ['title' => 'Trip history', 'headers' => ['Date','Shift','Status','Vehicle','Route','Driver','Start odometer','End odometer','Started','Completed','Incidents'], 'rows' => array_map(static fn(array $r): array => [$r['trip_date'],$r['shift'],$r['status'],$r['registration_number'],$r['route'],$r['driver'],$r['start_odometer'] ?? '',$r['end_odometer'] ?? '',$r['started_at'] ?? '',$r['completed_at'] ?? '',$r['incident_notes'] ?? ''], $trips)],
            ['title' => 'Fuel consumption', 'headers' => ['Date','Vehicle','Litres','Cost','Odometer','Supplier','Reference'], 'rows' => array_map(static fn(array $r): array => [$r['purchase_date'],$r['registration_number'],(float)$r['litres'],(float)$r['cost'],$r['odometer'] ?? '',$r['supplier'] ?? '',$r['reference_number'] ?? ''], $fuel)],
            ['title' => 'Maintenance history', 'headers' => ['Service date','Vehicle','Type','Description','Cost','Odometer','Next service','Status','Supplier'], 'rows' => array_map(static fn(array $r): array => [$r['service_date'],$r['registration_number'],$r['maintenance_type'],$r['description'],(float)$r['cost'],$r['odometer'] ?? '',$r['next_service_date'] ?? '',$r['status'],$r['supplier'] ?? ''], $maintenance)],
            ['title' => 'Transport fees', 'headers' => ['Academic year','Term','Admission no.','Student','Route','Charge','Billed','Paid','Outstanding','Invoice status'], 'rows' => array_map(static fn(array $r): array => [$r['academic_year'],(int)$r['term'],$r['admission_number'],$r['student'],$r['route'],$r['description'],(float)$r['amount'],(float)$r['paid'],max(0,(float)$r['amount']-(float)$r['paid']),$r['invoice_status']], $fees)],
            ['title' => 'School trips', 'headers' => ['Title','Destination','Departure','Return','Passengers','Estimated cost','Status','Vehicle','Driver'], 'rows' => array_map(static fn(array $r): array => [$r['title'],$r['destination'],$r['departure_at'],$r['return_at'],(int)$r['passengers'],(float)$r['estimated_cost'],$r['status'],$r['registration_number'] ?? '',$r['driver'] ?? ''], $schoolTrips)],
        ];
    }

    private function queueTripNotifications(int $tripId, string $message, int $userId, string $eventType): void
    {
        $students = $this->db->query(
            "SELECT DISTINCT s.id,s.first_name,s.last_name,
                    COALESCE(NULLIF(s.guardian_phone,''),NULLIF(s.father_phone,''),s.mother_phone) AS phone
             FROM transport_trip_attendance ta
             JOIN students s ON s.id=ta.student_id AND s.tenant_id=ta.tenant_id
             WHERE ta.trip_id=? AND ta.tenant_id=?
               AND COALESCE(NULLIF(s.guardian_phone,''),NULLIF(s.father_phone,''),s.mother_phone) IS NOT NULL",
            [$tripId, $this->tenantId()]
        );
        foreach ($students as $student) {
            $this->db->execute(
                'INSERT INTO transport_notifications (tenant_id,student_id,phone_number,message,event_type,created_by) VALUES (?,?,?,?,?,?)',
                [$this->tenantId(), $student['id'], $student['phone'], mb_substr($student['first_name'] . ' ' . $student['last_name'] . ': ' . $message, 0, 500), $eventType, $userId]
            );
        }
    }

    private function queueRouteChangeNotifications(int $routeId, string $routeName, int $userId): void
    {
        $students = $this->db->query(
            "SELECT DISTINCT s.id,s.first_name,s.last_name,
                    COALESCE(NULLIF(s.guardian_phone,''),NULLIF(s.father_phone,''),s.mother_phone) AS phone
             FROM transport_student_allocations a
             JOIN students s ON s.id=a.student_id AND s.tenant_id=a.tenant_id
             WHERE a.route_id=? AND a.tenant_id=? AND a.status='Active'
               AND (a.end_date IS NULL OR a.end_date>=CURDATE())
               AND COALESCE(NULLIF(s.guardian_phone,''),NULLIF(s.father_phone,''),s.mother_phone) IS NOT NULL",
            [$routeId, $this->tenantId()]
        );
        foreach ($students as $student) {
            $message = $student['first_name'] . ' ' . $student['last_name']
                . ': the school transport route "' . $routeName . '" or its stop schedule has changed.';
            $this->db->execute(
                "INSERT INTO transport_notifications (tenant_id,student_id,phone_number,message,event_type,created_by)
                 VALUES (?,?,?,?,'Route Change',?)",
                [$this->tenantId(), $student['id'], $student['phone'], mb_substr($message, 0, 500), $userId]
            );
        }
    }

    private function assertStaffAssignment(?int $staffId, string $type): void
    {
        if ($staffId !== null && !$this->db->queryOne(
            'SELECT id FROM transport_staff WHERE id=? AND tenant_id=? AND staff_type=? AND status=\'Active\'',
            [$staffId, $this->tenantId(), $type]
        )) {
            throw new RuntimeException('Select an active ' . strtolower($type) . ' for this vehicle.');
        }
    }

    private function assertVehicleCapacity(
        int $vehicleId,
        int $capacity,
        ?array $candidate = null,
        ?int $excludeAllocationId = null
    ): void {
        $sql = "SELECT start_date,end_date FROM transport_student_allocations
                WHERE vehicle_id=? AND tenant_id=? AND status='Active'";
        $params = [$vehicleId, $this->tenantId()];
        if ($excludeAllocationId !== null) {
            $sql .= ' AND id<>?';
            $params[] = $excludeAllocationId;
        }
        $intervals = $this->db->query($sql, $params);
        if ($candidate !== null) {
            $intervals[] = $candidate;
        }

        $events = [];
        foreach ($intervals as $interval) {
            $start = (string)$interval['start_date'];
            $events[$start] = ($events[$start] ?? 0) + 1;
            if ($interval['end_date'] !== null) {
                $dayAfterEnd = (new \DateTimeImmutable((string)$interval['end_date']))->modify('+1 day')->format('Y-m-d');
                $events[$dayAfterEnd] = ($events[$dayAfterEnd] ?? 0) - 1;
            }
        }
        ksort($events, SORT_STRING);
        $occupied = 0;
        $peak = 0;
        foreach ($events as $change) {
            $occupied += $change;
            $peak = max($peak, $occupied);
        }
        if ($peak > $capacity) {
            throw new RuntimeException('This vehicle would exceed its seating capacity during overlapping allocation dates.');
        }
    }

    private function log(int $userId, string $action, string $entityType, ?int $entityId, string $description): void
    {
        $this->assertActorTenant($userId);
        $inserted = $this->db->execute(
            'INSERT INTO transport_activity_log (tenant_id,user_id,action,entity_type,entity_id,description)
             SELECT ?,u.id,?,?,?,? FROM users u WHERE u.id=? AND u.tenant_id=?',
            [$this->tenantId(), $action, $entityType, $entityId, $description, $userId, $this->tenantId()]
        );
        if ($inserted !== 1) {
            throw new RuntimeException('Transport activity actor does not belong to the current tenant.');
        }
        $this->audit->log($userId, $action, $description, [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ]);
    }

    private function assertActorTenant(int $userId): void
    {
        if (!$this->db->queryOne('SELECT id FROM users WHERE id=? AND tenant_id=?', [$userId, $this->tenantId()])) {
            throw new RuntimeException('Transport actor does not belong to the current tenant.');
        }
    }

    private function tenantId(): int
    {
        return $this->tenantManager->tenantId();
    }

    private function transaction(callable $callback): mixed
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $result = $callback();
            if ($ownsTransaction) {
                $this->db->commit();
            }
            return $result;
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $error;
        }
    }

    private function requiredText(array $data, string $key, int $maxLength): string
    {
        $value = trim((string)($data[$key] ?? ''));
        if ($value === '' || mb_strlen($value) > $maxLength) {
            throw new RuntimeException('Enter a value for ' . str_replace('_', ' ', $key) . ' (up to ' . $maxLength . ' characters).');
        }
        return $value;
    }

    private function optionalText(mixed $value, int $maxLength): ?string
    {
        $text = trim((string)$value);
        if ($text === '') {
            return null;
        }
        if (mb_strlen($text) > $maxLength) {
            throw new RuntimeException('A text field exceeds its maximum length of ' . $maxLength . ' characters.');
        }
        return $text;
    }

    private function enum(mixed $value, array $allowed, string $message): string
    {
        $value = (string)$value;
        if (!in_array($value, $allowed, true)) {
            throw new RuntimeException($message);
        }
        return $value;
    }

    private function requiredId(mixed $value, string $message): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            throw new RuntimeException($message);
        }
        return $id;
    }

    private function optionalId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        return $this->requiredId($value, 'Select a valid record.');
    }

    private function requiredDate(mixed $value): string
    {
        $date = trim((string)$value);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new RuntimeException('Enter a valid date.');
        }
        return $date;
    }

    private function optionalDate(mixed $value): ?string
    {
        return trim((string)$value) === '' ? null : $this->requiredDate($value);
    }

    private function requiredDateTime(mixed $value): string
    {
        $datetime = trim((string)$value);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $datetime);
        if (!$parsed || $parsed->format('Y-m-d\TH:i') !== $datetime) {
            throw new RuntimeException('Enter a valid date and time.');
        }
        return $parsed->format('Y-m-d H:i:s');
    }

    private function optionalTime(mixed $value): ?string
    {
        $time = trim((string)$value);
        if ($time === '') {
            return null;
        }
        $parsed = \DateTimeImmutable::createFromFormat('!H:i', $time);
        if (!$parsed || $parsed->format('H:i') !== $time) {
            throw new RuntimeException('Enter valid route stop times.');
        }
        return $parsed->format('H:i:s');
    }

    private function optionalCoordinate(mixed $value, float $minimum, float $maximum): ?string
    {
        if (trim((string)$value) === '') {
            return null;
        }
        if (!is_numeric($value) || (float)$value < $minimum || (float)$value > $maximum) {
            throw new RuntimeException('Enter valid GPS coordinates or leave both coordinates blank.');
        }
        return number_format((float)$value, 7, '.', '');
    }

    private function positiveOrZeroAmount(mixed $value, string $message): float
    {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', (string)$value)
            || !is_finite((float)$value) || (float)$value < 0 || (float)$value > 9999999999.99) {
            throw new RuntimeException($message);
        }
        return round((float)$value, 2);
    }

    private function positiveDecimal(mixed $value, string $message): float
    {
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value <= 0 || (float)$value > 99999999) {
            throw new RuntimeException($message);
        }
        return round((float)$value, 2);
    }

    private function optionalNonNegativeDecimal(mixed $value, string $message): ?string
    {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value > 99999999) {
            throw new RuntimeException($message);
        }
        return number_format((float)$value, 1, '.', '');
    }
}
