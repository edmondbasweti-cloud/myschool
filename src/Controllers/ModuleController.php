<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Services\AuthService;

class ModuleController extends Controller
{
    public function __construct(private AuthService $auth)
    {
    }

    public function transport(): string
    {
        return $this->showModule('Transport');
    }

    public function resources(): string
    {
        header('Location: https://www.teachersforteachers.co.ke/', true, 302);
        exit;
    }

    private function showModule(string $module): string
    {
        return $this->view('modules/coming-soon', [
            'user' => $this->auth->getCurrentUser(),
            'module' => $module,
            'title' => $module . ' - EBAS SOFTWARES',
        ]);
    }
}
