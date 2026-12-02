CREATE TABLE IF NOT EXISTS transport_staff (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NULL,
    user_id INT UNSIGNED NULL,
    staff_type ENUM('Driver','Conductor') NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(255) NULL,
    licence_number VARCHAR(80) NULL,
    licence_expiry DATE NULL,
    emergency_contact_name VARCHAR(150) NULL,
    emergency_contact_phone VARCHAR(30) NULL,
    status ENUM('Active','Inactive','Suspended') NOT NULL DEFAULT 'Active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_staff_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
    CONSTRAINT fk_transport_staff_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_transport_staff_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_transport_staff_teacher (teacher_id),
    UNIQUE KEY uq_transport_staff_user (user_id),
    UNIQUE KEY uq_transport_staff_licence (licence_number),
    INDEX idx_transport_staff_type_status (staff_type, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_vehicles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_number VARCHAR(30) NOT NULL,
    vehicle_type ENUM('Bus','Van','Minibus') NOT NULL,
    make_model VARCHAR(120) NOT NULL,
    seating_capacity SMALLINT UNSIGNED NOT NULL,
    manufacture_year SMALLINT UNSIGNED NULL,
    fuel_type ENUM('Diesel','Petrol','Electric','Hybrid','Other') NOT NULL DEFAULT 'Diesel',
    insurance_provider VARCHAR(150) NULL,
    insurance_policy_number VARCHAR(100) NULL,
    insurance_expiry DATE NULL,
    inspection_details VARCHAR(255) NULL,
    inspection_expiry DATE NULL,
    status ENUM('Active','Maintenance','Inactive','Retired') NOT NULL DEFAULT 'Active',
    assigned_driver_id INT UNSIGNED NULL,
    assigned_conductor_id INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_transport_vehicle_registration UNIQUE (registration_number),
    CONSTRAINT fk_transport_vehicle_driver FOREIGN KEY (assigned_driver_id) REFERENCES transport_staff(id) ON DELETE SET NULL,
    CONSTRAINT fk_transport_vehicle_conductor FOREIGN KEY (assigned_conductor_id) REFERENCES transport_staff(id) ON DELETE SET NULL,
    CONSTRAINT fk_transport_vehicle_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_vehicle_status (status),
    INDEX idx_transport_vehicle_insurance_expiry (insurance_expiry),
    INDEX idx_transport_vehicle_inspection_expiry (inspection_expiry)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_vehicle_documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT UNSIGNED NOT NULL,
    document_type VARCHAR(60) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    uploaded_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_document_vehicle FOREIGN KEY (vehicle_id) REFERENCES transport_vehicles(id) ON DELETE CASCADE,
    CONSTRAINT fk_transport_document_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_document_vehicle (vehicle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_routes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_transport_route_name UNIQUE (name),
    CONSTRAINT fk_transport_route_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_route_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_route_stops (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    route_id INT UNSIGNED NOT NULL,
    stop_order SMALLINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    address VARCHAR(255) NULL,
    morning_pickup_time TIME NULL,
    morning_dropoff_time TIME NULL,
    afternoon_pickup_time TIME NULL,
    afternoon_dropoff_time TIME NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    transport_charge DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_stop_route FOREIGN KEY (route_id) REFERENCES transport_routes(id) ON DELETE CASCADE,
    UNIQUE KEY uq_transport_stop_order (route_id, stop_order),
    INDEX idx_transport_stop_route (route_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_student_allocations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NOT NULL,
    route_id INT UNSIGNED NOT NULL,
    pickup_stop_id INT UNSIGNED NOT NULL,
    dropoff_stop_id INT UNSIGNED NOT NULL,
    schedule ENUM('Morning','Afternoon','Both') NOT NULL,
    transport_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    status ENUM('Active','Suspended','Ended') NOT NULL DEFAULT 'Active',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_allocation_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_allocation_vehicle FOREIGN KEY (vehicle_id) REFERENCES transport_vehicles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_allocation_route FOREIGN KEY (route_id) REFERENCES transport_routes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_allocation_pickup FOREIGN KEY (pickup_stop_id) REFERENCES transport_route_stops(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_allocation_dropoff FOREIGN KEY (dropoff_stop_id) REFERENCES transport_route_stops(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_allocation_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_allocation_student_status (student_id, status),
    INDEX idx_transport_allocation_vehicle_status (vehicle_id, status),
    INDEX idx_transport_allocation_route (route_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_trips (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT UNSIGNED NOT NULL,
    route_id INT UNSIGNED NOT NULL,
    driver_id INT UNSIGNED NOT NULL,
    conductor_id INT UNSIGNED NULL,
    trip_date DATE NOT NULL,
    shift ENUM('Morning','Afternoon') NOT NULL,
    status ENUM('Scheduled','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Scheduled',
    started_at DATETIME NULL,
    completed_at DATETIME NULL,
    start_odometer DECIMAL(10,1) NULL,
    end_odometer DECIMAL(10,1) NULL,
    incident_notes TEXT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_trip_vehicle FOREIGN KEY (vehicle_id) REFERENCES transport_vehicles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_trip_route FOREIGN KEY (route_id) REFERENCES transport_routes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_trip_driver FOREIGN KEY (driver_id) REFERENCES transport_staff(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_trip_conductor FOREIGN KEY (conductor_id) REFERENCES transport_staff(id) ON DELETE SET NULL,
    CONSTRAINT fk_transport_trip_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_transport_trip_vehicle_shift (vehicle_id, trip_date, shift),
    INDEX idx_transport_trip_date_shift (trip_date, shift),
    INDEX idx_transport_trip_vehicle_date (vehicle_id, trip_date),
    INDEX idx_transport_trip_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_trip_attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trip_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    pickup_stop_id INT UNSIGNED NOT NULL,
    dropoff_stop_id INT UNSIGNED NOT NULL,
    status ENUM('Not Boarded','Boarded','Dropped Off','Absent') NOT NULL DEFAULT 'Not Boarded',
    boarded_at DATETIME NULL,
    dropped_off_at DATETIME NULL,
    notes VARCHAR(500) NULL,
    recorded_by INT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_attendance_trip FOREIGN KEY (trip_id) REFERENCES transport_trips(id) ON DELETE CASCADE,
    CONSTRAINT fk_transport_attendance_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_attendance_pickup FOREIGN KEY (pickup_stop_id) REFERENCES transport_route_stops(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_attendance_dropoff FOREIGN KEY (dropoff_stop_id) REFERENCES transport_route_stops(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_attendance_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_transport_trip_student (trip_id, student_id),
    INDEX idx_transport_attendance_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_trip_attendance_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attendance_id INT UNSIGNED NOT NULL,
    previous_status ENUM('Not Boarded','Boarded','Dropped Off','Absent') NULL,
    new_status ENUM('Not Boarded','Boarded','Dropped Off','Absent') NOT NULL,
    changed_by INT UNSIGNED NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes VARCHAR(500) NULL,
    CONSTRAINT fk_transport_attendance_event_record FOREIGN KEY (attendance_id) REFERENCES transport_trip_attendance(id) ON DELETE CASCADE,
    CONSTRAINT fk_transport_attendance_event_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_attendance_event_record (attendance_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    phone_number VARCHAR(30) NOT NULL,
    message VARCHAR(500) NOT NULL,
    event_type ENUM('Boarded','Dropped Off','Delay','Route Change','Incident') NOT NULL,
    status ENUM('Ready','Sent','Failed') NOT NULL DEFAULT 'Ready',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_notification_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_notification_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_notification_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_fuel_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT UNSIGNED NOT NULL,
    purchase_date DATE NOT NULL,
    litres DECIMAL(10,2) NOT NULL,
    cost DECIMAL(12,2) NOT NULL,
    odometer DECIMAL(10,1) NULL,
    supplier VARCHAR(150) NULL,
    reference_number VARCHAR(100) NULL,
    notes VARCHAR(500) NULL,
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_fuel_vehicle FOREIGN KEY (vehicle_id) REFERENCES transport_vehicles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_fuel_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_fuel_vehicle_date (vehicle_id, purchase_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_maintenance_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT UNSIGNED NOT NULL,
    maintenance_type VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    service_date DATE NOT NULL,
    next_service_date DATE NULL,
    odometer DECIMAL(10,1) NULL,
    cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    supplier VARCHAR(150) NULL,
    status ENUM('Scheduled','Completed','Cancelled') NOT NULL DEFAULT 'Completed',
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_maintenance_vehicle FOREIGN KEY (vehicle_id) REFERENCES transport_vehicles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_maintenance_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_maintenance_vehicle_date (vehicle_id, service_date),
    INDEX idx_transport_maintenance_next_date (next_service_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_school_trip_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    purpose TEXT NOT NULL,
    departure_at DATETIME NOT NULL,
    return_at DATETIME NOT NULL,
    passengers SMALLINT UNSIGNED NOT NULL,
    estimated_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('Pending','Approved','Rejected','Completed') NOT NULL DEFAULT 'Pending',
    requested_by INT UNSIGNED NULL,
    decided_by INT UNSIGNED NULL,
    vehicle_id INT UNSIGNED NULL,
    driver_id INT UNSIGNED NULL,
    decision_notes VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_school_trip_requester FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_transport_school_trip_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_transport_school_trip_vehicle FOREIGN KEY (vehicle_id) REFERENCES transport_vehicles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_school_trip_driver FOREIGN KEY (driver_id) REFERENCES transport_staff(id) ON DELETE RESTRICT,
    INDEX idx_transport_school_trip_status_date (status, departure_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_fee_bills (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    allocation_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    term TINYINT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    invoice_item_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_fee_allocation FOREIGN KEY (allocation_id) REFERENCES transport_student_allocations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_fee_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_transport_fee_item FOREIGN KEY (invoice_item_id) REFERENCES invoice_items(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_transport_fee_period (allocation_id, academic_year, term),
    UNIQUE KEY uq_transport_fee_item (invoice_item_id),
    INDEX idx_transport_fee_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_activity_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(60) NOT NULL,
    entity_id INT UNSIGNED NULL,
    description VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transport_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_transport_activity_created (created_at),
    INDEX idx_transport_activity_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (permission_key, name, description, category) VALUES
('transport.view', 'View Transport', 'View transport dashboards and registers', 'Transport'),
('transport.manage', 'Manage Transport', 'Manage vehicles, routes, staff, and allocations', 'Transport'),
('transport.attendance', 'Record Transport Attendance', 'Create trips and record student transport attendance', 'Transport'),
('transport.approve', 'Approve School Trips', 'Approve or reject school trip requests', 'Transport'),
('transport.export', 'Export Transport Reports', 'Export transport reports', 'Transport')
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description), category=VALUES(category);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r CROSS JOIN permissions p
WHERE r.name IN ('Super Admin','Admin')
  AND p.permission_key IN ('transport.view','transport.manage','transport.attendance','transport.approve','transport.export')
ON DUPLICATE KEY UPDATE role_id=role_id;
