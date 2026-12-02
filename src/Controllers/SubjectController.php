<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Services\AcademicService;
use E2060\Repositories\SubjectRepository;

class SubjectController extends Controller
{
    public function __construct(
        private AcademicService $academicService,
        private SubjectRepository $subjectRepo
    ) {
    }

    /**
     * Display list of subjects
     */
    public function index(): string
    {
        $subjects = $this->subjectRepo->all();
        
        return $this->view('subjects/index', [
            'subjects' => $subjects,
            'title' => 'Subjects Management',
        ]);
    }

    /**
     * Show create subject form
     */
    public function create(): string
    {
        return $this->view('subjects/create', [
            'title' => 'Create Subject',
        ]);
    }

    /**
     * Store new subject
     */
    public function store(): void
    {
        try {
            $data = [
                'code' => $this->input('code'),
                'name' => $this->input('name'),
                'description' => $this->input('description'),
                'category' => $this->input('category'),
                'department' => $this->input('department'),
                'credit_hours' => (int)($this->input('credit_hours') ?? 1),
                'is_compulsory' => $this->input('is_compulsory') === 'on',
            ];

            $id = $this->academicService->createSubject($data);
            
            $this->redirect("/subjects/{$id}");
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Show subject details
     */
    public function show(): string
    {
        $id = (int)$this->input('id');
        $subject = $this->subjectRepo->find($id);
        
        if (!$subject) {
            return $this->view('errors/404', ['title' => 'Subject Not Found']);
        }

        return $this->view('subjects/show', [
            'subject' => $subject,
            'title' => $subject['name'],
        ]);
    }

    /**
     * Show edit subject form
     */
    public function edit(): string
    {
        $id = (int)$this->input('id');
        $subject = $this->subjectRepo->find($id);
        
        if (!$subject) {
            return $this->view('errors/404', ['title' => 'Subject Not Found']);
        }

        return $this->view('subjects/edit', [
            'subject' => $subject,
            'title' => 'Edit Subject',
        ]);
    }

    /**
     * Update subject
     */
    public function update(): void
    {
        try {
            $id = (int)$this->input('id');
            $subject = $this->subjectRepo->find($id);
            
            if (!$subject) {
                $this->json(['error' => 'Subject not found'], 404);
                return;
            }

            $data = [
                'name' => $this->input('name'),
                'description' => $this->input('description'),
                'category' => $this->input('category'),
                'department' => $this->input('department'),
                'credit_hours' => (int)($this->input('credit_hours') ?? 1),
                'is_compulsory' => $this->input('is_compulsory') === 'on',
            ];

            $this->subjectRepo->update($id, $data);
            
            $this->redirect("/subjects/{$id}");
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Delete subject
     */
    public function delete(): void
    {
        try {
            $id = (int)$this->input('id');
            if ($id < 1 || !$this->subjectRepo->delete($id)) {
                $_SESSION['error'] = 'Subject was not found or has already been removed.';
                $this->redirect('/subjects');
            }
            $_SESSION['flash'] = 'Subject removed from active subjects. Existing classes and assessment history are preserved.';
            $this->redirect('/subjects');
        } catch (\Throwable $e) {
            $_SESSION['error'] = 'Could not remove the subject. ' . $e->getMessage();
            $this->redirect('/subjects');
        }
    }

    public function bulkDelete(): void
    {
        $submittedIds = $_POST['subject_ids'] ?? null;
        if (!is_array($submittedIds) || $submittedIds === []) {
            $_SESSION['error'] = 'Select at least one subject to remove.';
            $this->redirect('/subjects');
        }

        $ids = [];
        foreach ($submittedIds as $value) {
            $id = is_scalar($value)
                ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            if ($id === false) {
                $_SESSION['error'] = 'The subject selection is invalid. Please select subjects again.';
                $this->redirect('/subjects');
            }
            $ids[] = (int)$id;
        }
        $ids = array_values(array_unique($ids));

        try {
            $removedCount = $this->subjectRepo->deleteMany($ids);
            if ($removedCount === 0) {
                $_SESSION['error'] = 'None of the selected subjects are active or available.';
            } else {
                $_SESSION['flash'] = $removedCount . ' subject(s) removed from active use. Existing classes and assessment history are preserved.';
                if ($removedCount < count($ids)) {
                    $_SESSION['flash'] .= ' Some selected subjects were already inactive or unavailable.';
                }
            }
        } catch (\Exception $error) {
            error_log('Bulk subject deactivation failed: ' . $error->getMessage());
            $_SESSION['error'] = 'Could not remove the selected subjects. Please try again.';
        }

        $this->redirect('/subjects');
    }

    /**
     * Search subjects API
     */
    public function search(): void
    {
        $query = $this->input('q');
        
        if (empty($query)) {
            $this->json(['subjects' => []]);
            return;
        }

        $subjects = $this->subjectRepo->search($query);
        
        $this->json(['subjects' => $subjects]);
    }
}
