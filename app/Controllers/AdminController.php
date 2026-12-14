<?php

declare(strict_types=1);

final class AdminController extends Controller
{
    public function dashboard(): void
    {
        $this->requireRole('admin', 'mestre');
        $campaigns = new Campaign();
        $isAdmin = Auth::hasRole('admin');
        $availableCampaigns = $campaigns->managedBy((int) Auth::id(), $isAdmin);
        $requestedId = filter_input(INPUT_GET, 'campaign_id', FILTER_VALIDATE_INT);
        $selectedCampaign = null;
        $stats = null;
        $activity = [];
        $rolls = [];

        if ($requestedId !== null && $requestedId !== false) {
            $selectedCampaign = $campaigns->findManaged((int) $requestedId, (int) Auth::id(), $isAdmin);
            if ($selectedCampaign === null) {
                http_response_code(404);
                $this->view('errors/404', [], null);
                return;
            }
            $stats = $campaigns->dashboardStats((int) $selectedCampaign['id']);
            $activity = $campaigns->recentActivity((int) $selectedCampaign['id']);
            $rolls = $campaigns->recentRolls((int) $selectedCampaign['id']);
        } elseif (count($availableCampaigns) === 1) {
            $this->redirect('/admin?campaign_id=' . (int) $availableCampaigns[0]['id']);
        }

        $this->view('admin/dashboard', [
            'campaigns' => $availableCampaigns,
            'selectedCampaign' => $selectedCampaign,
            'stats' => $stats,
            'activity' => $activity,
            'rolls' => $rolls,
        ], 'command-center');
    }

    public function createCampaign(): void
    {
        $this->requireRole('admin', 'mestre');
        $this->validateCsrf();

        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            Session::flash('error', 'O nome da mesa deve ter entre 3 e 150 caracteres.');
            $this->redirect('/admin');
        }
        if (mb_strlen($description) > 10000) {
            Session::flash('error', 'A descrição da mesa excede o limite permitido.');
            $this->redirect('/admin');
        }

        $campaignId = (new Campaign())->create($name, $description, (int) Auth::id());
        Session::flash('success', 'Mesa criada. Centro de comando pronto.');
        $this->redirect('/admin?campaign_id=' . $campaignId);
    }
}
