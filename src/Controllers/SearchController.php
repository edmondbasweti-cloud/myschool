<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Services\GlobalSearchService;

class SearchController extends Controller
{
    public function __construct(private AuthService $auth, private GlobalSearchService $search) {}

    public function suggestions(): never
    {
        $query = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($query) < 2) $this->json(['results'=>[]]);
        try {
            $results = $this->search->search($query, 8);
            $this->json(['results'=>array_slice($results,0,10)]);
        } catch (\Throwable $e) {
            error_log('Global search failed: '.$e->getMessage());
            $this->json(['results'=>[], 'error'=>'Search is temporarily unavailable.'], 500);
        }
    }

    public function index(): string
    {
        $user = $this->auth->getCurrentUser();
        $query = trim((string)($_GET['q'] ?? ''));
        try {
            $results = $this->search->search($query, 50);
        }
        catch (\Throwable $e) { error_log('Global search failed: '.$e->getMessage()); $results=[]; }
        return $this->view('search/index', compact('user','query','results'));
    }
}
