<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Repositories\DepartmentRepository;
use E2060\Services\PdfExportService;

class DepartmentController extends Controller
{
    public function __construct(private DepartmentRepository $departments, private PdfExportService $pdf) {}

    public function index(): string
    {
        return $this->view('departments/index', [
            'departments' => $this->departments->all(),
            'title' => 'Departments',
        ]);
    }

    public function show(): string
    {
        $id = (int)$this->input('id');
        $department = $this->departments->find($id);
        if (!$department) return $this->view('errors/404', ['title' => 'Department Not Found']);
        return $this->view('departments/show', [
            'department' => $department,
            'teachers' => $this->departments->teachers($id),
            'title' => $department['name'],
        ]);
    }

    public function download(): void
    {
        $id = (int)$this->input('id');
        $department = $this->departments->find($id);
        if (!$department) {
            http_response_code(404);
            echo 'Department not found.';
            return;
        }
        $teachers = $this->departments->teachers($id);
        $filename = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string)$department['name']) ?: 'department';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . trim($filename, '-') . '-teachers.csv"');
        header('X-Content-Type-Options: nosniff');
        $output = fopen('php://output', 'wb');
        if ($output === false) return;
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Department', $department['name']]);
        fputcsv($output, ['Employee No.', 'Teacher', 'Email', 'Phone', 'Specialization', 'Experience (years)', 'Date Joined', 'Status']);
        foreach ($teachers as $teacher) {
            $values = [
                $teacher['employee_number'], trim($teacher['first_name'] . ' ' . $teacher['last_name']),
                $teacher['email'], $teacher['phone_number'], $teacher['specialization'],
                $teacher['experience_years'], $teacher['date_of_joining'], !empty($teacher['is_active']) ? 'Active' : 'Inactive',
            ];
            fputcsv($output, array_map(static function (mixed $value): string {
                $value = (string)($value ?? '');
                return preg_match('/^[\s]*[=+@-]/', $value) ? "'" . $value : $value;
            }, $values));
        }
        fclose($output);
    }

    public function downloadPdf(): never
    {
        $id = (int)$this->input('id');
        $department = $this->departments->find($id);
        if (!$department) {
            http_response_code(404);
            echo 'Department not found.';
            exit;
        }
        $teachers = $this->departments->teachers($id);
        $escape = static fn(mixed $value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
        $html = '<h1 style="font-size:17pt;margin:0 0 4px">' . $escape($department['name']) . ' Department</h1>'
            . '<p style="margin:0 0 12px;color:#52645a">Teacher directory · ' . count($teachers) . ' teacher' . (count($teachers) === 1 ? '' : 's') . '</p>'
            . '<table class="report"><thead><tr><th>Employee No.</th><th>Teacher</th><th>Email</th><th>Phone</th><th>Specialization</th><th>Experience</th><th>Status</th></tr></thead><tbody>';
        foreach ($teachers as $teacher) {
            $html .= '<tr><td>' . $escape($teacher['employee_number']) . '</td><td>' . $escape(trim($teacher['first_name'] . ' ' . $teacher['last_name']))
                . '</td><td>' . $escape($teacher['email']) . '</td><td>' . $escape($teacher['phone_number'])
                . '</td><td>' . $escape($teacher['specialization']) . '</td><td>' . (int)$teacher['experience_years']
                . ' yrs</td><td>' . (!empty($teacher['is_active']) ? 'Active' : 'Inactive') . '</td></tr>';
        }
        if (!$teachers) $html .= '<tr><td colspan="7">No teachers are assigned to this department.</td></tr>';
        $html .= '</tbody></table>';
        $content = $this->pdf->render($department['name'] . ' Department', $html, 'academics.view', 'L');
        $filename = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string)$department['name']) ?: 'department';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . trim($filename, '-') . '-teachers.pdf"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    public function store(): void
    {
        try {
            $name = trim((string)$this->input('name'));
            if ($name === '' || mb_strlen($name) > 100) throw new \InvalidArgumentException('Enter a department name up to 100 characters.');
            $this->departments->create($name, trim((string)$this->input('description')) ?: null);
            $_SESSION['success'] = 'Department added.';
        } catch (\Throwable $error) {
            $_SESSION['error'] = $error->getCode() === '23000' ? 'A department with that name already exists.' : $error->getMessage();
        }
        $this->redirect('/departments');
    }

    public function update(): void
    {
        try {
            $id = (int)$this->input('id');
            $name = trim((string)$this->input('name'));
            if ($id < 1 || $name === '' || mb_strlen($name) > 100) throw new \InvalidArgumentException('Enter a valid department name.');
            if (!$this->departments->update($id, $name, trim((string)$this->input('description')) ?: null, $this->input('is_active') === '1')) {
                throw new \RuntimeException('Department not found.');
            }
            $_SESSION['success'] = 'Department updated.';
        } catch (\Throwable $error) {
            $_SESSION['error'] = $error->getCode() === '23000' ? 'A department with that name already exists.' : $error->getMessage();
        }
        $this->redirect('/departments');
    }

    public function delete(): void
    {
        try {
            $this->departments->delete((int)$this->input('id'));
            $_SESSION['success'] = 'Department deleted.';
        } catch (\Throwable $error) {
            $_SESSION['error'] = $error->getMessage();
        }
        $this->redirect('/departments');
    }
}
