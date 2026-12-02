-- e2060 SCHOOL - Timetable Management Schema
-- This migration creates tables for class timetables and schedules

-- Timetable slots/periods definition
CREATE TABLE IF NOT EXISTS timetable_periods (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    period_number INT UNSIGNED NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    duration_minutes INT UNSIGNED,
    break_type VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_period (period_number),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- School days configuration
CREATE TABLE IF NOT EXISTS school_days (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    day_of_week INT UNSIGNED NOT NULL,
    day_name VARCHAR(20) NOT NULL,
    is_school_day BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_day (day_of_week),
    INDEX idx_is_school_day (is_school_day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Class Timetable (schedule for each class)
CREATE TABLE IF NOT EXISTS class_timetables (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    period_id INT UNSIGNED NOT NULL,
    day_of_week INT UNSIGNED NOT NULL,
    room_number VARCHAR(20),
    academic_year VARCHAR(10) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (period_id) REFERENCES timetable_periods(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_class_slot (class_id, period_id, day_of_week, academic_year),
    INDEX idx_day_of_week (day_of_week),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Teacher availability (for timetable conflict checking)
CREATE TABLE IF NOT EXISTS teacher_availability (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NOT NULL,
    day_of_week INT UNSIGNED NOT NULL,
    period_id INT UNSIGNED NOT NULL,
    status ENUM('Available', 'Unavailable', 'Blocked') DEFAULT 'Available',
    academic_year VARCHAR(10) NOT NULL,
    reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (period_id) REFERENCES timetable_periods(id) ON DELETE CASCADE,
    UNIQUE KEY unique_availability (teacher_id, day_of_week, period_id, academic_year),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Room/Venue bookings
CREATE TABLE IF NOT EXISTS room_bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL,
    class_id INT UNSIGNED,
    booked_by INT UNSIGNED,
    day_of_week INT UNSIGNED NOT NULL,
    period_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    purpose VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (booked_by) REFERENCES teachers(id) ON DELETE SET NULL,
    FOREIGN KEY (period_id) REFERENCES timetable_periods(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_room_slot (room_number, day_of_week, period_id, academic_year),
    INDEX idx_room_number (room_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default periods (8 periods + breaks)
INSERT INTO timetable_periods (period_number, start_time, end_time, duration_minutes, break_type) VALUES
(1, '08:00:00', '09:00:00', 60, NULL),
(2, '09:00:00', '10:00:00', 60, NULL),
(3, '10:00:00', '10:30:00', 30, 'Morning Break'),
(4, '10:30:00', '11:30:00', 60, NULL),
(5, '11:30:00', '12:30:00', 60, NULL),
(6, '12:30:00', '13:15:00', 45, 'Lunch Break'),
(7, '13:15:00', '14:15:00', 60, NULL),
(8, '14:15:00', '15:15:00', 60, NULL)
ON DUPLICATE KEY UPDATE start_time = start_time;

-- Insert school days
INSERT INTO school_days (day_of_week, day_name, is_school_day) VALUES
(1, 'Monday', TRUE),
(2, 'Tuesday', TRUE),
(3, 'Wednesday', TRUE),
(4, 'Thursday', TRUE),
(5, 'Friday', TRUE),
(6, 'Saturday', FALSE),
(7, 'Sunday', FALSE)
ON DUPLICATE KEY UPDATE day_name = day_name;
