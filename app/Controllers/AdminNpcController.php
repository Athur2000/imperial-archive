<?php

declare(strict_types=1);

final class AdminNpcController extends AdminCampaignController
{
    public function index(): void
    {
        $campaign = $this->campaignContext();
        $model = new CampaignNpc();
        $this->renderModule('admin/npcs', [
            'npcs' => $model->all((int) $campaign['id']),
            'factions' => $model->factions(),
        ], $campaign, 'npcs');
    }

    public function create(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $name = $this->textInput('name', 120, true);
        $faction = $this->factionInput('faction_id');
        $visibility = (string) ($_POST['visibility'] ?? 'participants');
        $data = [
            'name' => $name,
            'faction_id' => $faction === null ? null : (int) $faction,
            'npc_type' => $this->textInput('npc_type', 50) ?? '',
            'description' => $this->textInput('description', 10000) ?? '',
            'history' => $this->textInput('history', 10000) ?? '',
            'personality' => $this->textInput('personality', 10000) ?? '',
            'objectives' => $this->textInput('objectives', 10000) ?? '',
            'skills' => $this->textInput('skills', 10000) ?? '',
            'equipment' => $this->textInput('equipment', 10000) ?? '',
            'status' => 'active',
            'visibility' => $visibility,
        ];
        if (!$name || $this->inputInvalid || ($faction !== null && $faction === false)
            || !in_array($visibility, ['public', 'participants', 'gm'], true)) {
            Session::flash('error', 'Confira o nome, a facção e a visibilidade do NPC.');
            $this->redirectModule('npcs', (int) $campaign['id']);
        }
        (new CampaignNpc())->create((int) $campaign['id'], $data);
        Session::flash('success', 'NPC cadastrado.');
        $this->redirectModule('npcs', (int) $campaign['id']);
    }

    public function status(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $npcId = filter_var($_POST['npc_id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? '');
        if (!$npcId || !in_array($status, ['active', 'inactive', 'dead', 'missing'], true)) {
            Session::flash('error', 'Estado de NPC inválido.');
            $this->redirectModule('npcs', (int) $campaign['id']);
        }
        if (!(new CampaignNpc())->setStatus((int) $campaign['id'], (int) $npcId, $status)) {
            Session::flash('error', 'NPC não encontrado nesta mesa.');
            $this->redirectModule('npcs', (int) $campaign['id']);
        }
        Session::flash('success', 'Estado do NPC atualizado.');
        $this->redirectModule('npcs', (int) $campaign['id']);
    }

    public function update(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $npcId = filter_var($_POST['npc_id'] ?? null, FILTER_VALIDATE_INT);
        $name = $this->textInput('name', 120, true);
        $faction = $this->factionInput('faction_id');
        $visibility = (string) ($_POST['visibility'] ?? '');
        $data = [
            'name' => $name,
            'faction_id' => $faction === null ? null : (int) $faction,
            'npc_type' => $this->textInput('npc_type', 50) ?? '',
            'description' => $this->textInput('description', 10000) ?? '',
            'history' => $this->textInput('history', 10000) ?? '',
            'personality' => $this->textInput('personality', 10000) ?? '',
            'objectives' => $this->textInput('objectives', 10000) ?? '',
            'skills' => $this->textInput('skills', 10000) ?? '',
            'equipment' => $this->textInput('equipment', 10000) ?? '',
            'visibility' => $visibility,
        ];
        if (!$npcId || !$name || $this->inputInvalid || ($faction !== null && $faction === false)
            || !in_array($visibility, ['public', 'participants', 'gm'], true)) {
            Session::flash('error', 'Dados de NPC inválidos.');
            $this->redirectModule('npcs', (int) $campaign['id']);
        }
        if (!(new CampaignNpc())->update((int) $campaign['id'], (int) $npcId, $data)) {
            Session::flash('error', 'NPC não encontrado nesta mesa.');
            $this->redirectModule('npcs', (int) $campaign['id']);
        }
        Session::flash('success', 'Dados do NPC atualizados.');
        $this->redirectModule('npcs', (int) $campaign['id']);
    }
}
