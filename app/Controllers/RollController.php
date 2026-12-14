<?php

declare(strict_types=1);

final class RollController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $hasCampaign = array_key_exists('campaign_id', $_GET);
        $campaignId = filter_var($_GET['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        if ($hasCampaign && ($campaignId === false || $campaignId === null || $campaignId < 1)) {
            http_response_code(404);
            $this->view('errors/404', [], null);
            return;
        }
        $isGameMaster = false;
        if ($hasCampaign) {
            $campaign = new Campaign();
            $managed = $campaign->findManaged(
                (int) $campaignId,
                (int) Auth::id(),
                Auth::hasRole('admin')
            );
            $isGameMaster = $managed !== null;
            if (!$isGameMaster && !$campaign->canPlayerAccess((int) $campaignId, (int) Auth::id())) {
                http_response_code(404);
                $this->view('errors/404', [], null);
                return;
            }
            if (!$isGameMaster) {
                $character = (new CampaignCharacter())->forPlayerInCampaign((int) $campaignId, (int) Auth::id());
                if ($character === null || $character['approval_status'] === 'rejected') {
                    $this->redirect('/player/campaign?campaign_id=' . (int) $campaignId);
                }
            }
            $history = (new DiceRoll())->recentForCampaign((int) $campaignId, (int) Auth::id(), $isGameMaster);
        } else {
            $campaignId = null;
            $history = (new DiceRoll())->recentForUser((int) Auth::id());
        }
        $this->view('roll/index', [
            'history' => $history,
            'campaignId' => $campaignId,
            'canClearCampaignHistory' => $campaignId !== null && $isGameMaster,
        ]);
    }

    public function clear(): void
    {
        $this->requireAuth();
        $this->validateCsrf();

        if (isset($_POST['campaign_id']) && $_POST['campaign_id'] !== '') {
            $campaignId = filter_var($_POST['campaign_id'], FILTER_VALIDATE_INT);
            if (!$campaignId || $campaignId < 1) {
                http_response_code(404);
                $this->view('errors/404', [], null);
                return;
            }
            $campaign = (new Campaign())->findManaged(
                (int) $campaignId,
                (int) Auth::id(),
                Auth::hasRole('admin')
            );
            if ($campaign === null) {
                http_response_code(403);
                $this->view('errors/403', [], null);
                return;
            }
            (new DiceRoll())->clearForCampaign((int) $campaignId);
            Session::flash('success', 'Histórico de rolagens desta mesa zerado.');
            $returnTo = $_POST['return_to'] ?? '';
            if (is_string($returnTo) && $returnTo === 'admin-dice') {
                $this->redirect('/admin/dice?campaign_id=' . (int) $campaignId);
            }
            $this->redirect('/roll?campaign_id=' . (int) $campaignId);
        }

        (new DiceRoll())->clearForUser((int) Auth::id());
        Session::flash('success', 'Seu histórico de rolagens foi zerado.');
        $this->redirect('/roll');
    }

    public function roll(): void
    {
        $this->requireAuth();
        $this->validateCsrf();

        $expressionInput = $_POST['expression'] ?? '';
        if (!is_string($expressionInput)) {
            $this->json(['ok' => false, 'error' => 'Expressão de dados inválida.'], 422);
        }
        $rawExpression = trim($expressionInput);
        $visibility = trim((string) ($_POST['visibility'] ?? 'public'));
        $allowedVisibility = ['public', 'private', 'gm'];

        if (!in_array($visibility, $allowedVisibility, true)) {
            $this->json(['ok' => false, 'error' => 'Visibilidade inválida.'], 422);
        }
        if ($visibility === 'gm' && !Auth::hasRole('admin', 'mestre')) {
            http_response_code(403);
            $this->json(['ok' => false, 'error' => 'Apenas o mestre pode realizar rolagens exclusivas.'], 403);
        }

        $campaignId = null;
        if (isset($_POST['campaign_id']) && $_POST['campaign_id'] !== '') {
            $validatedCampaignId = filter_var($_POST['campaign_id'], FILTER_VALIDATE_INT);
            if (!$validatedCampaignId || $validatedCampaignId < 1) {
                $this->json(['ok' => false, 'error' => 'Mesa inválida.'], 422);
            }
            $campaign = new Campaign();
            $managed = $campaign->findManaged(
                (int) $validatedCampaignId,
                (int) Auth::id(),
                Auth::hasRole('admin')
            );
            $isGameMaster = $managed !== null;
            if (!$isGameMaster && !$campaign->canPlayerAccess((int) $validatedCampaignId, (int) Auth::id())) {
                $this->json(['ok' => false, 'error' => 'Você não participa desta mesa.'], 404);
            }
            if (!$isGameMaster) {
                $character = (new CampaignCharacter())->forPlayerInCampaign(
                    (int) $validatedCampaignId,
                    (int) Auth::id()
                );
                if ($character === null || $character['approval_status'] === 'rejected') {
                    $this->json(['ok' => false, 'error' => 'Crie ou corrija sua ficha para jogar nesta mesa.'], 403);
                }
            }
            if ($visibility === 'gm' && !$isGameMaster) {
                $this->json(['ok' => false, 'error' => 'Apenas o mestre pode realizar rolagens exclusivas.'], 403);
            }
            $campaignId = (int) $validatedCampaignId;
        }

        try {
            $parser = new DiceExpression();
            $parsed = $parser->parse($rawExpression);
            $rolled = $parser->roll($parsed);
        } catch (InvalidArgumentException $exception) {
            $this->json(['ok' => false, 'error' => $exception->getMessage()], 422);
        }

        $id = (new DiceRoll())->create([
            'user_id' => Auth::id(),
            'campaign_id' => $campaignId,
            'expression' => $parsed['expression'],
            'dice_type' => $parsed['dice_type'],
            'dice_count' => $parsed['dice_count'],
            'modifier' => $parsed['modifier'],
            'mode' => $parsed['mode'],
            'visibility' => $visibility,
            'individual_results' => $rolled['individual_results'],
            'total' => $rolled['total'],
        ]);

        $this->json([
            'ok' => true,
            'id' => $id,
            'expression' => $parsed['expression'],
            'dice' => $rolled['individual_results'],
            'modifier' => $parsed['modifier'],
            'base_total' => $rolled['base_total'],
            'total' => $rolled['total'],
            'mode' => $parsed['mode'],
        ]);
    }
}
