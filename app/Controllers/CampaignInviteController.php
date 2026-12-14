<?php

declare(strict_types=1);

final class CampaignInviteController extends Controller
{
    public function form(): void
    {
        $this->requireAuth();
        $this->view('campaign/join', ['token' => trim((string) ($_GET['token'] ?? ''))]);
    }

    public function join(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $token = trim((string) ($_POST['token'] ?? ''));
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            Session::flash('error', 'Código de convite inválido.');
            $this->redirect('/campaign/join');
        }
        try {
            $campaignId = (new CampaignMember())->joinByInvite($token, (int) Auth::id());
            Session::flash('success', 'Você entrou na mesa.');
            $this->redirect('/roll?campaign_id=' . $campaignId);
        } catch (DomainException|PDOException $exception) {
            Session::flash('error', $exception instanceof DomainException ? $exception->getMessage() : 'Esta conta já participa da mesa.');
            $this->redirect('/campaign/join');
        }
    }
}
