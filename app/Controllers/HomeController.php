<?php

declare(strict_types=1);

final class HomeController extends Controller
{
    public function index(): void
    {
        $factions = StaticFactionCatalog::all();
        $campaigns = [];
        try {
            $campaigns = (new Campaign())->recent(3);
        } catch (Throwable $exception) {
            error_log('Home: não foi possível carregar campanhas: ' . $exception->getMessage());
        }
        $this->view('home/index', [
            'factions' => array_slice($factions, 0, 6),
            'campaigns' => $campaigns,
        ]);
    }
}
