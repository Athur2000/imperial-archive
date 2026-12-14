<?php

declare(strict_types=1);

final class AdminMissionController extends AdminCampaignController
{
    public function index(): void
    {
        $campaign = $this->campaignContext();
        $model = new CampaignMission();
        $this->renderModule('admin/missions', [
            'missions' => $model->all((int) $campaign['id']),
            'factions' => $model->factions(),
            'npcs' => (new CampaignNpc())->all((int) $campaign['id']),
            'characters' => (new CampaignCharacter())->approvedForMission((int) $campaign['id']),
        ], $campaign, 'missions');
    }

    public function create(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $data = $this->validatedMission((int) $campaign['id']);
        if ($data === null || $this->inputInvalid) {
            Session::flash('error', 'Confira os dados e as opções da operação.');
            $this->redirectModule('missions', (int) $campaign['id']);
        }
        (new CampaignMission())->create((int) $campaign['id'], $data);
        Session::flash('success', 'Operação registrada.');
        $this->redirectModule('missions', (int) $campaign['id']);
    }

    public function update(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $missionId = filter_var($_POST['mission_id'] ?? null, FILTER_VALIDATE_INT);
        $data = $this->validatedMission((int) $campaign['id']);
        if (!$missionId || $data === null || $this->inputInvalid) {
            Session::flash('error', 'Atualização de operação inválida.');
            $this->redirectModule('missions', (int) $campaign['id']);
        }
        $data['result'] = $this->textInput('result', 10000) ?? '';
        if ($this->inputInvalid) {
            Session::flash('error', 'O resultado excede o limite permitido.');
            $this->redirectModule('missions', (int) $campaign['id']);
        }
        if (!(new CampaignMission())->update((int) $campaign['id'], (int) $missionId, $data)) {
            Session::flash('error', 'Operação não encontrada nesta mesa.');
            $this->redirectModule('missions', (int) $campaign['id']);
        }
        Session::flash('success', 'Operação atualizada.');
        $this->redirectModule('missions', (int) $campaign['id']);
    }

    private function validatedMission(int $campaignId): ?array
    {
        $name = $this->textInput('name', 150, true);
        $status = (string) ($_POST['status'] ?? 'pending');
        $visibility = (string) ($_POST['visibility'] ?? 'participants');
        $faction = $this->factionInput('enemy_faction_id');
        $npcIds = $this->relatedIds('npc_ids', 'npcs', $campaignId);
        $characterIds = $this->relatedIds('character_ids', 'characters', $campaignId);
        if (!$name || !in_array($status, ['pending', 'active', 'completed', 'failed', 'archived'], true)
            || !in_array($visibility, ['public', 'participants', 'gm'], true)
            || ($faction !== null && $faction === false)
            || $npcIds === false || $characterIds === false) {
            return null;
        }
        return [
            'name' => $name,
            'code' => $this->textInput('code', 50) ?? '',
            'description' => $this->textInput('description', 10000) ?? '',
            'objective' => $this->textInput('objective', 10000) ?? '',
            'secondary_objectives' => $this->textInput('secondary_objectives', 10000) ?? '',
            'location' => $this->textInput('location', 200) ?? '',
            'threat_level' => $this->textInput('threat_level', 40) ?? '',
            'enemy_faction_id' => $faction === null ? null : (int) $faction,
            'rewards' => $this->textInput('rewards', 10000) ?? '',
            'consequences' => $this->textInput('consequences', 10000) ?? '',
            'status' => $status,
            'visibility' => $visibility,
            'npc_ids' => $npcIds,
            'character_ids' => $characterIds,
        ];
    }

    private function relatedIds(string $field, string $table, int $campaignId): array|false
    {
        $rawIds = $_POST[$field] ?? [];
        if (!is_array($rawIds) || !in_array($table, ['npcs', 'characters'], true)) {
            return false;
        }
        $ids = [];
        foreach ($rawIds as $rawId) {
            if (!is_string($rawId) && !is_int($rawId)) {
                return false;
            }
            $id = filter_var($rawId, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                return false;
            }
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }
        $placeholders = [];
        $params = ['campaign_id' => $campaignId];
        foreach ($ids as $index => $id) {
            $placeholder = 'related_id_' . $index;
            $placeholders[] = ':' . $placeholder;
            $params[$placeholder] = $id;
        }
        $sql = 'SELECT COUNT(*) FROM ' . $table . ' WHERE campaign_id = :campaign_id'
            . ' AND id IN (' . implode(', ', $placeholders) . ')';
        if ($table === 'characters') {
            $sql .= ' AND approval_status = "approved"';
        }
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn() === count($ids) ? $ids : false;
    }
}
