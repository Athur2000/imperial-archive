<?php

declare(strict_types=1);

final class FactionController extends Controller
{
    public function index(): void
    {
        $category = trim((string) ($_GET['category'] ?? ''));
        $category = $category !== '' ? $category : null;
        $this->view('factions/index', [
            'factions' => StaticFactionCatalog::all($category),
            'category' => $category,
        ]);
    }

    public function show(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $faction = $id ? StaticFactionCatalog::find((int) $id) : null;
        if ($faction === null) {
            http_response_code(404);
            $this->view('errors/404', [], null);
            return;
        }
        $this->view('factions/show', ['faction' => $faction]);
    }

    public function store(): void
    {
        http_response_code(405);
        Session::flash('error', 'O catálogo de facções é estático.');
        $this->redirect('/factions');
    }
}
