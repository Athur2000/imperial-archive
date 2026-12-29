<?php

declare(strict_types=1);

final class AdminSettingsController extends AdminCampaignController
{
    public function index(): void
    {
        $campaign = $this->campaignContext();
        $this->renderModule('admin/settings', [
            'settings' => (new Campaign())->settings((int) $campaign['id']),
            'factions' => (($settingsFactions = (new CampaignCharacter())->factions()) !== [])
                ? $settingsFactions
                : StaticFactionCatalog::all(),
        ], $campaign, 'settings');
    }

    public function update(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $name = $this->textInput('name', 150, true);
        $description = $this->textInput('description', 10000) ?? '';
        $status = (string) ($_POST['status'] ?? '');
        $privacy = (string) ($_POST['privacy'] ?? 'private');
        if (!$name || $this->inputInvalid || !in_array($status, ['active', 'paused', 'archived', 'completed'], true)
            || !in_array($privacy, ['private', 'participants'], true)) {
            Session::flash('error', 'Confira nome, status e privacidade da mesa.');
            $this->redirectModule('settings', (int) $campaign['id']);
        }

        $characterModel = new CampaignCharacter();
        $factions = $characterModel->factions();
        $allowedFactionIds = array_map('intval', array_column($factions, 'id'));
        $rawFactionIds = $_POST['allowed_factions'] ?? [];
        $rawEditableFields = $_POST['editable_fields'] ?? [];
        if (!is_array($rawFactionIds) || !is_array($rawEditableFields)) {
            Session::flash('error', 'A lista de facções ou campos editáveis está inválida.');
            $this->redirectModule('settings', (int) $campaign['id']);
        }
        $submittedIds = [];
        foreach ($rawFactionIds as $rawId) {
            if (!is_string($rawId) && !is_int($rawId)) {
                Session::flash('error', 'Uma das facções selecionadas não é válida.');
                $this->redirectModule('settings', (int) $campaign['id']);
            }
            $factionId = filter_var($rawId, FILTER_VALIDATE_INT);
            if ($factionId === false || !in_array((int) $factionId, $allowedFactionIds, true)) {
                Session::flash('error', 'Uma das facções selecionadas não está disponível.');
                $this->redirectModule('settings', (int) $campaign['id']);
            }
            $submittedIds[] = (int) $factionId;
        }
        $allowed = array_values(array_unique($submittedIds));
        $validEditableFields = ['backstory', 'personality', 'objectives', 'inventory'];
        foreach ($rawEditableFields as $field) {
            if (!is_string($field) || !in_array($field, $validEditableFields, true)) {
                Session::flash('error', 'Um dos campos editáveis não é válido.');
                $this->redirectModule('settings', (int) $campaign['id']);
            }
        }
        $editable = array_values(array_unique($rawEditableFields));

        $db = Database::connection();
        $db->beginTransaction();
        try {
            (new Campaign())->updateSettings((int) $campaign['id'], [
                'name' => $name,
                'description' => $description,
                'status' => $status,
                'rules' => [
                    'privacy' => $privacy,
                    'allowed_factions' => $allowed,
                    'editable_fields' => $editable,
                ],
            ]);
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
        Session::flash('success', 'Configurações da mesa atualizadas.');
        $this->redirectModule('settings', (int) $campaign['id']);
    }

    public function deleteCampaign(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $confirmation = $_POST['delete_confirmation'] ?? '';
        if (!is_string($confirmation) || trim(mb_strtoupper($confirmation)) !== 'EXCLUIR') {
            Session::flash('error', 'Digite EXCLUIR para confirmar a exclusão da mesa.');
            $this->redirectModule('settings', (int) $campaign['id']);
        }

        $deleted = (new Campaign())->deleteOwned(
            (int) $campaign['id'],
            (int) Auth::id(),
            Auth::hasRole('admin')
        );
        if (!$deleted) {
            Session::flash('error', 'Não foi possível excluir esta mesa.');
            $this->redirectModule('settings', (int) $campaign['id']);
        }

        Session::flash('success', 'Mesa excluída permanentemente.');
        $this->redirect('/admin');
    }
}
