<?php

declare(strict_types=1);

namespace E2060\Controllers;

use DateTimeImmutable;
use E2060\Core\Database;
use E2060\Services\AuthService;
use E2060\Services\LibraryLoanPolicy;
use E2060\Services\PermissionService;
use Throwable;

class LibraryController extends Controller
{
    public function __construct(private AuthService $auth, private Database $db, private LibraryLoanPolicy $loanPolicy, private PermissionService $permissions)
    {
    }

    public function dashboard(): string
    {
        $stats = $this->db->queryOne(
            "SELECT
                (SELECT COUNT(*) FROM library_copies WHERE status <> 'Withdrawn') AS total_copies,
                (SELECT COUNT(*) FROM library_copies cp
                 WHERE cp.status = 'Available' AND cp.condition_status IN ('Good', 'Fair')
                   AND NOT EXISTS (SELECT 1 FROM library_loans l WHERE l.copy_id = cp.id AND l.returned_at IS NULL)) AS available_copies,
                (SELECT COUNT(*) FROM library_loans WHERE returned_at IS NULL AND status = 'Borrowed') AS borrowed_copies,
                (SELECT COUNT(*) FROM library_loans WHERE returned_at IS NULL AND status = 'Borrowed' AND due_date < CURRENT_DATE) AS overdue_copies"
        ) ?? [];
        $recent = $this->db->query($this->loanListSql() . ' ORDER BY l.created_at DESC LIMIT 8');

        return $this->renderLibrary('dashboard', compact('stats', 'recent'));
    }

    public function books(): string
    {
        $search = trim((string)($_GET['search'] ?? ''));
        $pattern = '%' . $search . '%';
        $books = $this->db->query(
            "SELECT b.*, c.name AS category_name,
                (SELECT COUNT(*) FROM library_copies cp WHERE cp.book_id = b.id AND cp.status <> 'Withdrawn') AS total_copies,
                (SELECT COUNT(*) FROM library_copies cp
                 WHERE cp.book_id = b.id AND cp.status = 'Available' AND cp.condition_status IN ('Good', 'Fair')
                   AND NOT EXISTS (SELECT 1 FROM library_loans l WHERE l.copy_id = cp.id AND l.returned_at IS NULL)) AS available_copies,
                (SELECT COUNT(*) FROM library_loans l JOIN library_copies cp ON cp.id = l.copy_id
                 WHERE cp.book_id = b.id AND l.returned_at IS NULL AND l.status = 'Borrowed') AS borrowed_copies
             FROM library_books b
             LEFT JOIN library_categories c ON c.id = b.category_id
             WHERE (? = '' OR b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)
             ORDER BY b.is_active DESC, b.title",
            [$search, $pattern, $pattern, $pattern]
        );
        $categories = $this->db->query('SELECT id, name FROM library_categories ORDER BY name');

        return $this->renderLibrary('books', compact('books', 'categories', 'search'));
    }

    public function createBook(): void
    {
        $book = $this->validatedBook();
        if ($book === null) {
            $this->flashRedirect('/library/books', 'Enter a title and author, and check the ISBN, year, and category.', true);
        }

        if ($book['isbn'] !== null && $this->db->queryOne('SELECT id FROM library_books WHERE isbn = ?', [$book['isbn']])) {
            $this->flashRedirect('/library/books', 'That ISBN is already in the catalogue.', true);
        }

        $user = $this->auth->getCurrentUser();
        $this->db->execute(
            'INSERT INTO library_books (isbn, title, author, publisher, publication_year, category_id, shelf_location, description, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $book['isbn'], $book['title'], $book['author'], $book['publisher'],
                $book['publication_year'], $book['category_id'], $book['shelf_location'],
                $book['description'], $user['id'] ?? null,
            ]
        );
        $this->flashRedirect('/library/books', 'Book added to the catalogue.');
    }

    public function updateBook(): void
    {
        $id = $this->positiveInt($_POST['book_id'] ?? null);
        $book = $this->validatedBook();
        if ($id === null || $book === null || !$this->db->queryOne('SELECT id FROM library_books WHERE id = ?', [$id])) {
            $this->flashRedirect('/library/books', 'The book details are invalid or the book no longer exists.', true);
        }

        if ($book['isbn'] !== null && $this->db->queryOne('SELECT id FROM library_books WHERE isbn = ? AND id <> ?', [$book['isbn'], $id])) {
            $this->flashRedirect('/library/books', 'That ISBN is already assigned to another book.', true);
        }

        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if (!$isActive && $this->hasOpenLoansForBook($id)) {
            $this->flashRedirect('/library/books', 'A book with outstanding loans cannot be archived.', true);
        }

        $this->db->execute(
            'UPDATE library_books
             SET isbn = ?, title = ?, author = ?, publisher = ?, publication_year = ?,
                 category_id = ?, shelf_location = ?, description = ?, is_active = ?
             WHERE id = ?',
            [
                $book['isbn'], $book['title'], $book['author'], $book['publisher'],
                $book['publication_year'], $book['category_id'], $book['shelf_location'],
                $book['description'], $isActive, $id,
            ]
        );
        $this->flashRedirect('/library/books', 'Book details updated.');
    }

    public function categories(): string
    {
        $categories = $this->db->query(
            'SELECT c.*, COUNT(DISTINCT b.id) AS book_count
             FROM library_categories c
             LEFT JOIN library_books b ON b.category_id = c.id
             GROUP BY c.id
             ORDER BY c.name'
        );

        return $this->renderLibrary('categories', compact('categories'));
    }

    public function createCategory(): void
    {
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($name === '' || strlen($name) > 100 || strlen($description) > 255) {
            $this->flashRedirect('/library/categories', 'Enter a category name of 100 characters or fewer and a description of 255 characters or fewer.', true);
        }
        if ($this->db->queryOne('SELECT id FROM library_categories WHERE name = ?', [$name])) {
            $this->flashRedirect('/library/categories', 'A category with that name already exists.', true);
        }

        $this->db->execute(
            'INSERT INTO library_categories (name, description) VALUES (?, ?)',
            [$name, $description !== '' ? $description : null]
        );
        $this->flashRedirect('/library/categories', 'Book category added.');
    }

    public function updateCategory(): void
    {
        $id = $this->positiveInt($_POST['category_id'] ?? null);
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($id === null || $name === '' || strlen($name) > 100 || strlen($description) > 255
            || !$this->db->queryOne('SELECT id FROM library_categories WHERE id = ?', [$id])) {
            $this->flashRedirect('/library/categories', 'The category details are invalid or the category no longer exists.', true);
        }
        if ($this->db->queryOne('SELECT id FROM library_categories WHERE name = ? AND id <> ?', [$name, $id])) {
            $this->flashRedirect('/library/categories', 'A category with that name already exists.', true);
        }

        $this->db->execute(
            'UPDATE library_categories SET name = ?, description = ? WHERE id = ?',
            [$name, $description !== '' ? $description : null, $id]
        );
        $this->flashRedirect('/library/categories', 'Category updated.');
    }

    public function loans(): string
    {
        $members = $this->db->query(
            "SELECT id, member_type, member_name, member_reference
             FROM (" . $this->memberListSql() . ") active_members
             WHERE is_active = 1
             ORDER BY member_name"
        );
        $memberCandidates = $this->memberCandidates();
        $copies = $this->availableCopyList();
        $openLoans = $this->db->query($this->loanListSql() . ' AND l.returned_at IS NULL ORDER BY l.due_date, l.created_at');

        return $this->renderLibrary('loans', compact('members', 'memberCandidates', 'copies', 'openLoans'));
    }

    public function checkout(): void
    {
        $memberSelection = trim((string)($_POST['member_id'] ?? ''));
        $newMember = null;
        if (str_starts_with($memberSelection, 'new:')) {
            $parts = explode(':', $memberSelection, 3);
            $candidateType = $parts[1] ?? '';
            $candidateId = isset($parts[2]) ? $this->positiveInt($parts[2]) : null;
            if (!in_array($candidateType, ['Student', 'Teacher', 'Staff'], true) || $candidateId === null
                || !$this->memberEntity($candidateType, $candidateId)) {
                $this->flashRedirect('/library/loans', 'Choose an active borrower from the list.', true);
            }
            $newMember = ['type' => $candidateType, 'entity_id' => $candidateId];
            $memberId = null;
            $member = ['member_type' => $candidateType];
        } else {
            $memberId = $this->positiveInt($memberSelection);
            $member = $memberId === null ? null : $this->db->queryOne(
                "SELECT lm.id, lm.member_type
                 FROM library_members lm
                 LEFT JOIN students s ON s.id = lm.student_id
                 LEFT JOIN teachers t ON t.id = lm.teacher_id
                 LEFT JOIN users tu ON tu.id = t.user_id
                 LEFT JOIN users su ON su.id = lm.staff_user_id
                 WHERE lm.id = ? AND lm.is_active = 1
                   AND ((lm.member_type = 'Student' AND s.status = 'Active' AND s.is_active = 1 AND s.deleted_at IS NULL)
                     OR (lm.member_type = 'Teacher' AND t.is_active = 1 AND t.deleted_at IS NULL AND tu.is_active = 1 AND tu.deleted_at IS NULL)
                     OR (lm.member_type = 'Staff' AND su.is_active = 1 AND su.deleted_at IS NULL))",
                [$memberId]
            );
        }
        $copyId = $this->positiveInt($_POST['copy_id'] ?? null);
        $checkoutString = trim((string)($_POST['checkout_date'] ?? date('Y-m-d')));
        $dueString = trim((string)($_POST['due_date'] ?? ''));
        $checkoutDate = $this->parseDate($checkoutString);

        if (($memberId === null && $newMember === null) || $copyId === null || $checkoutDate === null) {
            $this->flashRedirect('/library/loans', 'Select a borrower and an available book copy, and enter a valid checkout date.', true);
        }
        if (!$member) {
            $this->flashRedirect('/library/loans', 'That library member or their school record is not active.', true);
        }

        $resolvedDueDate = $this->loanPolicy->resolveDueDate($member['member_type'], $checkoutString, $dueString);
        if ($resolvedDueDate === null) {
            $message = $member['member_type'] === 'Student'
                ? 'Enter a valid student due date after the checkout date.'
                : 'The due date must be a valid date after the checkout date.';
            $this->flashRedirect('/library/loans', $message, true);
        }
        $dueString = $resolvedDueDate;

        $this->db->beginTransaction();
        try {
            $copy = $this->db->queryOne('SELECT id, status, condition_status FROM library_copies WHERE id = ? FOR UPDATE', [$copyId]);
            if (!$copy || $copy['status'] !== 'Available' || !in_array($copy['condition_status'], ['Good', 'Fair'], true)) {
                $this->db->rollback();
                $this->flashRedirect('/library/loans', 'That copy is not available to borrow.', true);
            }
            $openLoan = $this->db->queryOne(
                'SELECT id FROM library_loans WHERE copy_id = ? AND returned_at IS NULL LIMIT 1 FOR UPDATE',
                [$copyId]
            );
            if ($openLoan) {
                $this->db->rollback();
                $this->flashRedirect('/library/loans', 'That copy already has an outstanding loan.', true);
            }

            if ($newMember !== null) {
                if (!$this->memberEntity($newMember['type'], $newMember['entity_id'])) {
                    $this->db->rollback();
                    $this->flashRedirect('/library/loans', 'That borrower is no longer active or has already been registered.', true);
                }
                $memberColumn = ['Student' => 'student_id', 'Teacher' => 'teacher_id', 'Staff' => 'staff_user_id'][$newMember['type']];
                $memberValues = ['student_id' => null, 'teacher_id' => null, 'staff_user_id' => null];
                $memberValues[$memberColumn] = $newMember['entity_id'];
                $user = $this->auth->getCurrentUser();
                $this->db->execute(
                    'INSERT INTO library_members (member_type,student_id,teacher_id,staff_user_id,registered_by) VALUES (?,?,?,?,?)',
                    [$newMember['type'], $memberValues['student_id'], $memberValues['teacher_id'], $memberValues['staff_user_id'], $user['id'] ?? null]
                );
                $memberId = (int)$this->db->lastInsertId();
            }

            $user = $this->auth->getCurrentUser();
            $this->db->execute(
                "INSERT INTO library_loans (copy_id, member_id, checkout_date, due_date, issued_by, status)
                 VALUES (?, ?, ?, ?, ?, 'Borrowed')",
                [$copyId, $memberId, $checkoutString, $dueString, $user['id'] ?? null]
            );
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }
        $this->flashRedirect('/library/loans', 'Book checkout recorded.');
    }

    public function returnBook(): void
    {
        $loanId = $this->positiveInt($_POST['loan_id'] ?? null);
        if ($loanId === null) {
            $this->flashRedirect('/library/loans', 'Select a valid outstanding loan to return.', true);
        }

        $this->db->beginTransaction();
        try {
            $loan = $this->db->queryOne(
                'SELECT id, returned_at FROM library_loans WHERE id = ? FOR UPDATE',
                [$loanId]
            );
            if (!$loan || $loan['returned_at'] !== null) {
                $this->db->rollback();
                $this->flashRedirect('/library/loans', 'That loan is already returned or no longer exists.', true);
            }

            $user = $this->auth->getCurrentUser();
            $this->db->execute(
                "UPDATE library_loans
                 SET returned_at = NOW(), returned_by = ?, status = 'Returned'
                 WHERE id = ? AND returned_at IS NULL",
                [$user['id'] ?? null, $loanId]
            );
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }
        $this->flashRedirect('/library/loans', 'Book return recorded.');
    }

    public function members(): string
    {
        $members = $this->db->query($this->memberListSql() . ' ORDER BY member_type, member_name');
        $candidates = $this->memberCandidates();

        return $this->renderLibrary('members', compact('members', 'candidates'));
    }

    public function registerMember(): void
    {
        $candidate = trim((string)($_POST['candidate'] ?? ''));
        $parts = explode(':', $candidate, 2);
        $type = $parts[0] ?? '';
        $entityId = isset($parts[1]) ? $this->positiveInt($parts[1]) : null;
        if (!in_array($type, ['Student', 'Teacher', 'Staff'], true) || $entityId === null) {
            $this->flashRedirect('/library/members', 'Select an eligible student, teacher, or staff member.', true);
        }

        $entity = $this->memberEntity($type, $entityId);
        if (!$entity) {
            $this->flashRedirect('/library/members', 'That person is no longer eligible for library membership.', true);
        }

        $memberColumn = [
            'Student' => 'student_id',
            'Teacher' => 'teacher_id',
            'Staff' => 'staff_user_id',
        ][$type];
        $memberValues = ['student_id' => null, 'teacher_id' => null, 'staff_user_id' => null];
        $memberValues[$memberColumn] = $entityId;

        $user = $this->auth->getCurrentUser();
        $this->db->execute(
            'INSERT INTO library_members (member_type, student_id, teacher_id, staff_user_id, registered_by)
             VALUES (?, ?, ?, ?, ?)',
            [$type, $memberValues['student_id'], $memberValues['teacher_id'], $memberValues['staff_user_id'], $user['id'] ?? null]
        );
        $this->flashRedirect('/library/members', 'Library membership registered.');
    }

    public function updateMemberStatus(): void
    {
        $memberId = $this->positiveInt($_POST['member_id'] ?? null);
        $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;
        if ($memberId === null || !$this->db->queryOne('SELECT id FROM library_members WHERE id = ?', [$memberId])) {
            $this->flashRedirect('/library/members', 'The library member no longer exists.', true);
        }
        $this->db->execute('UPDATE library_members SET is_active = ? WHERE id = ?', [$isActive, $memberId]);
        $this->flashRedirect('/library/members', $isActive ? 'Library membership reactivated.' : 'Library membership deactivated.');
    }

    public function overdue(): string
    {
        $overdueLoans = $this->db->query(
            $this->loanListSql() . ' AND l.returned_at IS NULL AND l.status = \'Borrowed\' AND l.due_date < CURRENT_DATE ORDER BY l.due_date'
        );
        return $this->renderLibrary('overdue', compact('overdueLoans'));
    }

    public function inventory(): string
    {
        $books = $this->db->query("SELECT id, title, author FROM library_books WHERE is_active = 1 ORDER BY title");
        $copies = $this->db->query(
            "SELECT cp.*, b.title, b.author, b.shelf_location, l.due_date,
                CASE
                    WHEN lm.member_type = 'Student' THEN CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name)
                    WHEN lm.member_type = 'Teacher' THEN CONCAT_WS(' ', tu.first_name, tu.last_name)
                    ELSE CONCAT_WS(' ', su.first_name, su.last_name)
                END AS borrower_name
             FROM library_copies cp
             JOIN library_books b ON b.id = cp.book_id
             LEFT JOIN library_loans l ON l.copy_id = cp.id AND l.returned_at IS NULL AND l.status = 'Borrowed'
             LEFT JOIN library_members lm ON lm.id = l.member_id
             LEFT JOIN students s ON s.id = lm.student_id
             LEFT JOIN teachers t ON t.id = lm.teacher_id
             LEFT JOIN users tu ON tu.id = t.user_id
             LEFT JOIN users su ON su.id = lm.staff_user_id
             ORDER BY b.title, cp.accession_number"
        );
        return $this->renderLibrary('inventory', compact('books', 'copies'));
    }

    public function addCopies(): void
    {
        $bookId = $this->positiveInt($_POST['book_id'] ?? null);
        $count = filter_var($_POST['copy_count'] ?? null, FILTER_VALIDATE_INT);
        $acquiredOn = trim((string)($_POST['acquired_on'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($bookId === null || !$this->db->queryOne('SELECT id FROM library_books WHERE id = ? AND is_active = 1', [$bookId])
            || $count === false || $count < 1 || $count > 50
            || ($acquiredOn !== '' && $this->parseDate($acquiredOn) === null)
            || strlen($notes) > 255) {
            $this->flashRedirect('/library/inventory', 'Choose an active book, add between 1 and 50 copies, and enter valid inventory details.', true);
        }

        $this->db->beginTransaction();
        try {
            for ($i = 0; $i < $count; $i++) {
                $accession = 'LIB-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
                $this->db->execute(
                    "INSERT INTO library_copies (book_id, accession_number, barcode, acquired_on, notes)
                     VALUES (?, ?, ?, ?, ?)",
                    [$bookId, $accession, $accession, $acquiredOn !== '' ? $acquiredOn : null, $notes !== '' ? $notes : null]
                );
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }
        $this->flashRedirect('/library/inventory', $count . ' inventory ' . ($count === 1 ? 'copy' : 'copies') . ' added.');
    }

    public function updateCopy(): void
    {
        $copyId = $this->positiveInt($_POST['copy_id'] ?? null);
        $condition = (string)($_POST['condition_status'] ?? '');
        $status = (string)($_POST['status'] ?? '');
        if ($copyId === null || !in_array($condition, ['Good', 'Fair', 'Damaged', 'Lost'], true)
            || !in_array($status, ['Available', 'Withdrawn', 'Lost'], true)
            || (($condition === 'Lost') !== ($status === 'Lost'))) {
            $this->flashRedirect('/library/inventory', 'Choose a valid copy condition and stock status.', true);
        }
        if (!$this->db->queryOne('SELECT id FROM library_copies WHERE id = ?', [$copyId])) {
            $this->flashRedirect('/library/inventory', 'That inventory copy no longer exists.', true);
        }
        if ($status !== 'Available' && $this->db->queryOne(
            'SELECT id FROM library_loans WHERE copy_id = ? AND returned_at IS NULL LIMIT 1',
            [$copyId]
        )) {
            $this->flashRedirect('/library/inventory', 'Return or resolve the outstanding loan before withdrawing or marking this copy lost.', true);
        }

        $this->db->execute(
            'UPDATE library_copies SET condition_status = ?, status = ? WHERE id = ?',
            [$condition, $status, $copyId]
        );
        $this->flashRedirect('/library/inventory', 'Inventory copy updated.');
    }

    public function reports(): string
    {
        $year = filter_var($_GET['year'] ?? date('Y'), FILTER_VALIDATE_INT);
        if ($year === false || $year < 2000 || $year > 2100) {
            $year = (int)date('Y');
        }
        $summary = [
            'issued' => (int)($this->db->queryOne('SELECT COUNT(*) AS n FROM library_loans WHERE YEAR(checkout_date) = ?', [$year])['n'] ?? 0),
            'returned' => (int)($this->db->queryOne('SELECT COUNT(*) AS n FROM library_loans WHERE returned_at IS NOT NULL AND YEAR(returned_at) = ?', [$year])['n'] ?? 0),
            'currently_borrowed' => (int)($this->db->queryOne("SELECT COUNT(*) AS n FROM library_loans WHERE returned_at IS NULL AND status = 'Borrowed'")['n'] ?? 0),
            'overdue' => (int)($this->db->queryOne("SELECT COUNT(*) AS n FROM library_loans WHERE returned_at IS NULL AND status = 'Borrowed' AND due_date < CURRENT_DATE")['n'] ?? 0),
        ];
        $monthly = $this->db->query(
            "SELECT MONTH(checkout_date) AS month_number, DATE_FORMAT(checkout_date, '%b') AS month_name, COUNT(*) AS loan_count
             FROM library_loans
             WHERE YEAR(checkout_date) = ?
             GROUP BY MONTH(checkout_date), DATE_FORMAT(checkout_date, '%b')
             ORDER BY month_number",
            [$year]
        );
        $popularBooks = $this->db->query(
            "SELECT b.title, b.author, COUNT(l.id) AS loan_count
             FROM library_loans l
             JOIN library_copies cp ON cp.id = l.copy_id
             JOIN library_books b ON b.id = cp.book_id
             WHERE YEAR(l.checkout_date) = ?
             GROUP BY b.id, b.title, b.author
             ORDER BY loan_count DESC, b.title
             LIMIT 10",
            [$year]
        );
        $categories = $this->db->query(
            "SELECT c.name, COUNT(DISTINCT b.id) AS book_titles, COUNT(DISTINCT cp.id) AS total_copies,
                    COUNT(DISTINCT CASE WHEN l.returned_at IS NULL AND l.status = 'Borrowed' THEN cp.id END) AS borrowed_copies
             FROM library_categories c
             LEFT JOIN library_books b ON b.category_id = c.id
             LEFT JOIN library_copies cp ON cp.book_id = b.id AND cp.status <> 'Withdrawn'
             LEFT JOIN library_loans l ON l.copy_id = cp.id
             GROUP BY c.id, c.name
             ORDER BY c.name"
        );
        $recent = $this->db->query(
            $this->loanListSql() . ' AND YEAR(l.checkout_date) = ? ORDER BY l.checkout_date DESC, l.id DESC LIMIT 25',
            [$year]
        );

        return $this->renderLibrary('reports', compact('year', 'summary', 'monthly', 'popularBooks', 'categories', 'recent'));
    }

    private function renderLibrary(string $view, array $data = []): string
    {
        $data['user'] = $this->auth->getCurrentUser();
        $data['canManageLibrary'] = $this->permissions->can('library.manage');
        $data['canRecordBooks'] = $this->permissions->can('library.books.manage');
        $data['notice'] = $_SESSION['library_notice'] ?? null;
        $data['error'] = $_SESSION['library_error'] ?? null;
        unset($_SESSION['library_notice'], $_SESSION['library_error']);
        return $this->view('library/' . $view, $data);
    }

    private function flashRedirect(string $path, string $message, bool $isError = false): void
    {
        if ($isError) {
            $_SESSION['library_error'] = $message;
        } else {
            $_SESSION['library_notice'] = $message;
        }
        $this->redirect($path);
    }

    private function validatedBook(): ?array
    {
        $title = trim((string)($_POST['title'] ?? ''));
        $author = trim((string)($_POST['author'] ?? ''));
        $isbn = trim((string)($_POST['isbn'] ?? ''));
        $publisher = trim((string)($_POST['publisher'] ?? ''));
        $yearValue = trim((string)($_POST['publication_year'] ?? ''));
        $categoryValue = trim((string)($_POST['category_id'] ?? ''));
        $shelf = trim((string)($_POST['shelf_location'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $year = $yearValue === '' ? null : filter_var($yearValue, FILTER_VALIDATE_INT);
        $categoryId = $categoryValue === '' ? null : $this->positiveInt($categoryValue);

        if ($title === '' || strlen($title) > 200 || $author === '' || strlen($author) > 150
            || strlen($isbn) > 20 || strlen($publisher) > 150 || strlen($shelf) > 60 || strlen($description) > 65535
            || ($yearValue !== '' && ($year === false || $year < 1450 || $year > ((int)date('Y') + 1)))
            || ($categoryValue !== '' && ($categoryId === null || !$this->db->queryOne('SELECT id FROM library_categories WHERE id = ?', [$categoryId])))) {
            return null;
        }

        return [
            'title' => $title,
            'author' => $author,
            'isbn' => $isbn !== '' ? $isbn : null,
            'publisher' => $publisher !== '' ? $publisher : null,
            'publication_year' => $yearValue !== '' ? $year : null,
            'category_id' => $categoryId,
            'shelf_location' => $shelf !== '' ? $shelf : null,
            'description' => $description !== '' ? $description : null,
        ];
    }

    private function memberCandidates(): array
    {
        return $this->db->query(
            "SELECT candidate_type, candidate_id, candidate_name, candidate_reference
             FROM (
                SELECT 'Student' AS candidate_type, s.id AS candidate_id,
                    CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name) AS candidate_name,
                    CONCAT('Admission ', s.admission_number, ' - ', g.name, ' ', st.name) AS candidate_reference
                FROM students s
                LEFT JOIN grades g ON g.id = s.grade_id
                LEFT JOIN streams st ON st.id = s.stream_id
                WHERE s.status = 'Active' AND s.is_active = 1 AND s.deleted_at IS NULL
                  AND NOT EXISTS (SELECT 1 FROM library_members lm WHERE lm.student_id = s.id)
                UNION ALL
                SELECT 'Teacher', t.id, CONCAT_WS(' ', u.first_name, u.last_name),
                    CONCAT('Employee ', t.employee_number)
                FROM teachers t
                JOIN users u ON u.id = t.user_id
                WHERE t.is_active = 1 AND t.deleted_at IS NULL AND u.is_active = 1 AND u.deleted_at IS NULL
                  AND NOT EXISTS (SELECT 1 FROM library_members lm WHERE lm.teacher_id = t.id)
                UNION ALL
                SELECT 'Staff', u.id, CONCAT_WS(' ', u.first_name, u.last_name), r.name
                FROM users u
                JOIN roles r ON r.id = u.role_id
                WHERE u.is_active = 1 AND u.deleted_at IS NULL
                  AND r.name NOT IN ('Teacher', 'Student', 'Parent')
                  AND NOT EXISTS (SELECT 1 FROM teachers t WHERE t.user_id = u.id)
                  AND NOT EXISTS (SELECT 1 FROM library_members lm WHERE lm.staff_user_id = u.id)
             ) candidates
             ORDER BY candidate_type, candidate_name"
        );
    }

    private function memberEntity(string $type, int $id): ?array
    {
        $queries = [
            'Student' => ["SELECT s.id FROM students s WHERE s.id = ? AND s.status = 'Active' AND s.is_active = 1 AND s.deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM library_members lm WHERE lm.student_id = s.id)", $id],
            'Teacher' => [
                "SELECT t.id FROM teachers t
                 JOIN users u ON u.id = t.user_id
                 WHERE t.id = ? AND t.is_active = 1 AND t.deleted_at IS NULL
                   AND u.is_active = 1 AND u.deleted_at IS NULL
                   AND NOT EXISTS (SELECT 1 FROM library_members lm WHERE lm.teacher_id = t.id)",
                $id,
            ],
            'Staff' => [
                "SELECT u.id FROM users u
                 JOIN roles r ON r.id = u.role_id
                 WHERE u.id = ? AND u.is_active = 1 AND u.deleted_at IS NULL
                   AND r.name NOT IN ('Teacher', 'Student', 'Parent')
                   AND NOT EXISTS (SELECT 1 FROM teachers t WHERE t.user_id = u.id)
                   AND NOT EXISTS (SELECT 1 FROM library_members lm WHERE lm.staff_user_id = u.id)",
                $id,
            ],
        ];
        return $this->db->queryOne($queries[$type][0], [$queries[$type][1]]);
    }

    private function memberListSql(): string
    {
        return "        SELECT lm.id, lm.member_type, lm.is_active, lm.registered_at,
                    CASE
                        WHEN lm.member_type = 'Student' THEN CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name)
                        WHEN lm.member_type = 'Teacher' THEN CONCAT_WS(' ', tu.first_name, tu.last_name)
                        ELSE CONCAT_WS(' ', su.first_name, su.last_name)
                    END AS member_name,
                    COALESCE(s.admission_number, t.employee_number, su.email) AS member_reference,
                    CASE WHEN lm.member_type = 'Student' THEN CONCAT_WS(' ', g.name, st.name) ELSE NULL END AS class_name,
                    (SELECT COUNT(*) FROM library_loans active_loan
                     WHERE active_loan.member_id = lm.id AND active_loan.returned_at IS NULL
                       AND active_loan.status = 'Borrowed') AS active_loan_count
                FROM library_members lm
                LEFT JOIN students s ON s.id = lm.student_id
                LEFT JOIN grades g ON g.id = s.grade_id
                LEFT JOIN streams st ON st.id = s.stream_id
                LEFT JOIN teachers t ON t.id = lm.teacher_id
                LEFT JOIN users tu ON tu.id = t.user_id
                LEFT JOIN users su ON su.id = lm.staff_user_id";
    }

    private function availableCopyList(): array
    {
        return $this->db->query(
            "SELECT cp.id, cp.accession_number, b.title, b.author
             FROM library_copies cp
             JOIN library_books b ON b.id = cp.book_id
             WHERE cp.status = 'Available' AND cp.condition_status IN ('Good', 'Fair') AND b.is_active = 1
               AND NOT EXISTS (SELECT 1 FROM library_loans l WHERE l.copy_id = cp.id AND l.returned_at IS NULL)
             ORDER BY b.title, cp.accession_number"
        );
    }

    private function loanListSql(): string
    {
        return "SELECT l.id, l.checkout_date, l.due_date, l.returned_at, l.status,
                    cp.accession_number, b.title, b.author, lm.member_type,
                    CASE
                        WHEN lm.member_type = 'Student' THEN CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name)
                        WHEN lm.member_type = 'Teacher' THEN CONCAT_WS(' ', tu.first_name, tu.last_name)
                        ELSE CONCAT_WS(' ', su.first_name, su.last_name)
                    END AS borrower_name,
                    COALESCE(s.admission_number, t.employee_number, su.email) AS borrower_reference,
                    DATEDIFF(CURRENT_DATE, l.due_date) AS overdue_days,
                    l.created_at, iu.first_name AS issuer_first_name, iu.last_name AS issuer_last_name,
                    ru.first_name AS returner_first_name, ru.last_name AS returner_last_name
                FROM library_loans l
                JOIN library_copies cp ON cp.id = l.copy_id
                JOIN library_books b ON b.id = cp.book_id
                JOIN library_members lm ON lm.id = l.member_id
                LEFT JOIN students s ON s.id = lm.student_id
                LEFT JOIN teachers t ON t.id = lm.teacher_id
                LEFT JOIN users tu ON tu.id = t.user_id
                LEFT JOIN users su ON su.id = lm.staff_user_id
                LEFT JOIN users iu ON iu.id = l.issued_by
                LEFT JOIN users ru ON ru.id = l.returned_by
                WHERE 1 = 1";
    }

    private function hasOpenLoansForBook(int $bookId): bool
    {
        return $this->db->queryOne(
            "SELECT l.id
             FROM library_loans l
             JOIN library_copies cp ON cp.id = l.copy_id
             WHERE cp.book_id = ? AND l.returned_at IS NULL AND l.status = 'Borrowed'
             LIMIT 1",
            [$bookId]
        ) !== null;
    }

    private function positiveInt(mixed $value): ?int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        return $number !== false && $number > 0 ? $number : null;
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return $date;
    }
}
