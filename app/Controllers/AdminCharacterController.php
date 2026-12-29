<?php

declare(strict_types=1);

final class AdminCharacterController extends AdminCampaignController
{
    public function sync(): void
    {
        $this->requireRole('admin', 'mestre');
        $campaignId = filter_var($_GET['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$campaignId || $campaignId < 1) {
            $this->json(['error' => 'Campanha inválida.'], 400);
        }
        $campaign = (new Campaign())->findManaged(
            (int) $campaignId,
            (int) Auth::id(),
            Auth::hasRole('admin')
        );
        if ($campaign === null) {
            $this->json(['error' => 'Campanha não encontrada.'], 404);
        }
        $characterModel = new CampaignCharacter();
        $characters = $characterModel->all((int) $campaignId);
        $wounds = [];
        foreach ($characters as $character) {
            $wounds[(int) $character['id']] = $characterModel->wounds(
                (int) $campaignId,
                (int) $character['id']
            );
        }
        $dice = (new DiceRoll())->recentForCampaign((int) $campaignId, (int) Auth::id(), true);
        $this->json([
            'revision' => md5(json_encode([
                'characters' => $characters,
                'wounds' => $wounds,
                'dice' => $dice,
            ], JSON_UNESCAPED_UNICODE)),
            'count' => count($characters),
        ]);
    }
    public function index(): void
    {
        $campaign = $this->campaignContext();
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
            'approval' => trim((string) ($_GET['approval'] ?? '')),
        ];
        $model = new CampaignCharacter();
        $characters = $model->all((int) $campaign['id'], $filters['search'], $filters['status'], $filters['approval']);
        foreach ($characters as &$character) {
            $characterId = (int) $character['id'];
            $character['_wounds'] = $model->wounds((int) $campaign['id'], $characterId);
            $character['_history'] = $model->history((int) $campaign['id'], $characterId, 30);
        }
        unset($character);
        $factions = $model->factions();
        if ($factions === []) {
            $factions = StaticFactionCatalog::all();
        }
        $this->renderModule('admin/characters', [
            'characters' => $characters,
            'players' => $model->players((int) $campaign['id']),
            'factions' => array_map(static function (array $faction): array {
                $faction['roles'] = FactionRoleCatalog::forFaction($faction['name']);
                return $faction;
            }, $factions),
            'filters' => $filters,
        ], $campaign, 'characters');
    }

    public function update(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $characterId = filter_var($_POST['character_id'] ?? null, FILTER_VALIDATE_INT);
        $data = $this->validatedCharacter();
        if (!$characterId || $data === null || $this->inputInvalid) {
            Session::flash('error', 'Ficha ou dados inválidos.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        try {
            $portrait = PortraitUploadService::store();
        } catch (Throwable $exception) {
            error_log('Admin character portrait upload failed: ' . $exception::class . ': ' . $exception->getMessage());
            Session::flash('error', 'Não foi possível salvar a foto da ficha.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        if ($portrait === false) {
            Session::flash('error', 'A foto deve ser JPG, PNG ou WEBP, com no máximo 5 MB.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        if (is_string($portrait)) {
            $data['portrait'] = $portrait;
        }
        $data['changed_by'] = (int) Auth::id();
        try {
            $updated = (new CampaignCharacter())->update((int) $campaign['id'], (int) $characterId, $data);
        } catch (DomainException $exception) {
            if (is_string($portrait)) {
                PortraitUploadService::delete($portrait);
            }
            Session::flash('error', $exception->getMessage());
            $this->redirectModule('characters', (int) $campaign['id']);
        } catch (PDOException $exception) {
            if (is_string($portrait)) {
                PortraitUploadService::delete($portrait);
            }
            if (($exception->errorInfo[1] ?? null) !== 1062) {
                throw $exception;
            }
            Session::flash('error', 'Este jogador já possui uma ficha nesta mesa.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        if (!$updated) {
            if (is_string($portrait)) {
                PortraitUploadService::delete($portrait);
            }
            Session::flash('error', 'Personagem não encontrado nesta mesa.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        Session::flash('success', 'Ficha atualizada.');
        $this->redirectModule('characters', (int) $campaign['id']);
    }

    public function approval(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $characterId = filter_var($_POST['character_id'] ?? null, FILTER_VALIDATE_INT);
        $approval = (string) ($_POST['approval_status'] ?? '');
        if (!$characterId || !in_array($approval, ['pending', 'approved', 'rejected'], true)) {
            Session::flash('error', 'Ação de aprovação inválida.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        try {
            $updated = (new CampaignCharacter())->setApproval((int) $campaign['id'], (int) $characterId, $approval);
        } catch (DomainException $exception) {
            Session::flash('error', $exception->getMessage());
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        if (!$updated) {
            Session::flash('error', 'Personagem não encontrado nesta mesa.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        Session::flash('success', 'Status de aprovação registrado.');
        $this->redirectModule('characters', (int) $campaign['id']);
    }

    public function addWound(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $characterId = filter_var($_POST['character_id'] ?? null, FILTER_VALIDATE_INT);
        $data = $this->validatedWound();
        if (!$characterId || $data === null) {
            Session::flash('error', 'Dados do ferimento inválidos.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        try {
            (new CampaignCharacter())->addWound(
                (int) $campaign['id'],
                (int) $characterId,
                (int) Auth::id(),
                $data
            );
            Session::flash('success', 'Ferimento crítico registrado.');
        } catch (DomainException $exception) {
            Session::flash('error', $exception->getMessage());
        }
        $this->redirectModule('characters', (int) $campaign['id']);
    }

    public function updateWound(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $characterId = filter_var($_POST['character_id'] ?? null, FILTER_VALIDATE_INT);
        $woundId = filter_var($_POST['wound_id'] ?? null, FILTER_VALIDATE_INT);
        $data = $this->validatedWound();
        if (!$characterId || !$woundId || $data === null) {
            Session::flash('error', 'Dados do ferimento inválidos.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        $updated = (new CampaignCharacter())->updateWound(
            (int) $campaign['id'],
            (int) $characterId,
            (int) $woundId,
            $data
        );
        Session::flash(
            $updated ? 'success' : 'error',
            $updated ? 'Ferimento crítico atualizado.' : 'Ferimento crítico não encontrado nesta mesa.'
        );
        $this->redirectModule('characters', (int) $campaign['id']);
    }

    public function removeWound(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $characterId = filter_var($_POST['character_id'] ?? null, FILTER_VALIDATE_INT);
        $woundId = filter_var($_POST['wound_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$characterId || !$woundId) {
            Session::flash('error', 'Ferimento inválido.');
            $this->redirectModule('characters', (int) $campaign['id']);
        }
        $removed = (new CampaignCharacter())->removeWound(
            (int) $campaign['id'],
            (int) $characterId,
            (int) $woundId
        );
        Session::flash(
            $removed ? 'success' : 'error',
            $removed ? 'Ferimento crítico removido.' : 'Ferimento crítico não encontrado nesta mesa.'
        );
        $this->redirectModule('characters', (int) $campaign['id']);
    }

    private function validatedWound(): ?array
    {
        $description = $this->textInput('description', 255, true);
        $effects = $this->textInput('effects', 2000);
        $severity = (string) ($_POST['severity'] ?? '');
        if ($description === null || $effects === null
            || !in_array($severity, ['leve', 'moderada', 'grave', 'critica'], true)) {
            return null;
        }
        return ['description' => $description, 'severity' => $severity, 'effects' => $effects ?? ''];
    }

    private function validatedCharacter(): ?array
    {
        $name = $this->textInput('name', 120, true);
        $playerId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $factionId = filter_var($_POST['faction_id'] ?? null, FILTER_VALIDATE_INT);
        $roleName = $this->textInput('role_name', 150, true);
        $status = (string) ($_POST['status'] ?? 'active');
        $numbers = [];
        foreach (['wound_points', 'corruption_points', 'experience_points'] as $field) {
            $numbers[$field] = filter_var($_POST[$field] ?? 0, FILTER_VALIDATE_INT);
            if ($numbers[$field] === false || $numbers[$field] < 0 || $numbers[$field] > 1000000) {
                return null;
            }
        }
        $vitalCurrent = [];
        foreach (['life_current', 'vigor_current'] as $field) {
            $rawValue = $_POST[$field] ?? '';
            if ($rawValue === '') {
                $vitalCurrent[$field] = null;
                continue;
            }
            if (!is_string($rawValue) && !is_int($rawValue)) {
                return null;
            }
            $value = filter_var($rawValue, FILTER_VALIDATE_INT);
            if ($value === false || $value < 0 || $value > 11000) {
                return null;
            }
            $vitalCurrent[$field] = (int) $value;
        }
        foreach (['life_max', 'vigor_max'] as $field) {
            $rawValue = $_POST[$field] ?? '';
            if ($rawValue === '') {
                $vitalCurrent[$field] = null;
                continue;
            }
            if (!is_string($rawValue) && !is_int($rawValue)) {
                return null;
            }
            $value = filter_var($rawValue, FILTER_VALIDATE_INT);
            if ($value === false || $value < 1 || $value > 11000) {
                return null;
            }
            $vitalCurrent[$field] = (int) $value;
        }
        foreach (['life', 'vigor'] as $vital) {
            $current = $vitalCurrent[$vital . '_current'];
            $maximum = $vitalCurrent[$vital . '_max'];
            if (($current !== null) !== ($maximum !== null)
                || ($current !== null && $current > $maximum)) {
                return null;
            }
        }
        $numericFields = [
            'strength', 'defense', 'accuracy', 'intelligence', 'perception', 'determination',
            'initiative', 'mobility', 'resistance', 'luck', 'stealth',
            'sanity_current', 'sanity_max', 'faith', 'fury_current', 'fury_max',
        ];
        foreach ($numericFields as $field) {
            $rawValue = $_POST[$field] ?? '0';
            if (!is_string($rawValue) && !is_int($rawValue)) {
                return null;
            }
            $value = filter_var($rawValue, FILTER_VALIDATE_INT);
            if ($value === false || $value < 0 || $value > 1000000) {
                return null;
            }
            $numbers[$field] = (int) $value;
        }
        if ($numbers['sanity_current'] > $numbers['sanity_max']
            || $numbers['fury_current'] > $numbers['fury_max']) {
            return null;
        }
        if (!$name || !$playerId || $factionId === false || $factionId < 1 || !$roleName) {
            return null;
        }
        if (!in_array($status, ['active', 'injured', 'missing', 'dead'], true)) {
            return null;
        }
        $campaignId = (int) ($_POST['campaign_id'] ?? 0);
        $playerCheck = Database::connection()->prepare(
            'SELECT 1 FROM campaign_players WHERE campaign_id = :campaign_id AND user_id = :user_id'
        );
        $playerCheck->execute(['campaign_id' => $campaignId, 'user_id' => $playerId]);
        if (!$playerCheck->fetchColumn()) {
            return null;
        }
        $factionCheck = Database::connection()->prepare(
            'SELECT name FROM factions WHERE id = :faction_id AND status IN ("available", "restricted")'
        );
        $factionCheck->execute(['faction_id' => $factionId]);
        $factionName = $factionCheck->fetchColumn();
        if (!is_string($factionName) || !FactionRoleCatalog::allows($factionName, $roleName)) {
            return null;
        }
        $settings = (new Campaign())->settings($campaignId);
        $allowedFactions = $settings['allowed_factions'] ?? [];
        if ($allowedFactions !== [] && !in_array((int) $factionId, array_map('intval', $allowedFactions), true)) {
            return null;
        }
        return [
            'name' => $name,
            'user_id' => (int) $playerId,
            'faction_id' => (int) $factionId,
            'origin' => $this->textInput('origin', 150) ?? '',
            'role_name' => $roleName,
            'rank_name' => $this->textInput('rank_name', 150) ?? '',
            'age' => $this->textInput('age', 30) ?? '',
            'backstory' => $this->textInput('backstory', 10000) ?? '',
            'personality' => $this->textInput('personality', 10000) ?? '',
            'objectives' => $this->textInput('objectives', 10000) ?? '',
            'status' => $status,
        ] + $numbers + $vitalCurrent;
    }
}
