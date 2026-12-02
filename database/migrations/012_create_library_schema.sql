-- School library catalogue, inventory, membership, and circulation.

CREATE TABLE IF NOT EXISTS library_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS library_books (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    publisher VARCHAR(150) NULL,
    publication_year SMALLINT UNSIGNED NULL,
    category_id INT UNSIGNED NULL,
    shelf_location VARCHAR(60) NULL,
    description TEXT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_library_books_category FOREIGN KEY (category_id) REFERENCES library_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_library_books_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_library_books_title (title),
    INDEX idx_library_books_author (author),
    INDEX idx_library_books_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS library_copies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    book_id INT UNSIGNED NOT NULL,
    accession_number VARCHAR(50) NOT NULL UNIQUE,
    barcode VARCHAR(50) NULL UNIQUE,
    condition_status ENUM('Good', 'Fair', 'Damaged', 'Lost') NOT NULL DEFAULT 'Good',
    status ENUM('Available', 'Withdrawn', 'Lost') NOT NULL DEFAULT 'Available',
    acquired_on DATE NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_library_copies_book FOREIGN KEY (book_id) REFERENCES library_books(id) ON DELETE RESTRICT,
    INDEX idx_library_copies_book (book_id),
    INDEX idx_library_copies_status (status, condition_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS library_members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_type ENUM('Student', 'Teacher', 'Staff') NOT NULL,
    student_id INT UNSIGNED NULL,
    teacher_id INT UNSIGNED NULL,
    staff_user_id INT UNSIGNED NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    registered_by INT UNSIGNED NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_library_members_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_library_members_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE RESTRICT,
    CONSTRAINT fk_library_members_staff FOREIGN KEY (staff_user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_library_members_registrar FOREIGN KEY (registered_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_library_member_student (student_id),
    UNIQUE KEY uq_library_member_teacher (teacher_id),
    UNIQUE KEY uq_library_member_staff (staff_user_id),
    INDEX idx_library_members_type_active (member_type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS library_loans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    copy_id INT UNSIGNED NOT NULL,
    member_id INT UNSIGNED NOT NULL,
    checkout_date DATE NOT NULL,
    due_date DATE NOT NULL,
    returned_at DATETIME NULL,
    status ENUM('Borrowed', 'Returned', 'Lost') NOT NULL DEFAULT 'Borrowed',
    issued_by INT UNSIGNED NULL,
    returned_by INT UNSIGNED NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_library_loans_copy FOREIGN KEY (copy_id) REFERENCES library_copies(id) ON DELETE RESTRICT,
    CONSTRAINT fk_library_loans_member FOREIGN KEY (member_id) REFERENCES library_members(id) ON DELETE RESTRICT,
    CONSTRAINT fk_library_loans_issuer FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_library_loans_returner FOREIGN KEY (returned_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_library_loans_member_open (member_id, returned_at),
    INDEX idx_library_loans_copy_open (copy_id, returned_at),
    INDEX idx_library_loans_due_date (due_date, returned_at),
    INDEX idx_library_loans_checkout_date (checkout_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
