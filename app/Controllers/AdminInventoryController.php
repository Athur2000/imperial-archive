<?php

declare(strict_types=1);

final class AdminInventoryController extends AdminCampaignController
{
    public function index(): void
    {
        $campaign = $this->campaignContext();
        $model = new CampaignInventory();
        $this->renderModule('admin/inventory', [
            'items' => $model->items(),
            'characters' => $model->characters((int) $campaign['id']),
            'inventory' => $model->inventory((int) $campaign['id']),
            'history' => $model->history((int) $campaign['id']),
        ], $campaign, 'inventory');
    }

    public function createItem(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $name = $this->textInput('name', 150, true);
        $category = $this->textInput('category', 50, true);
        $weightRaw = trim((string) ($_POST['weight'] ?? ''));
        $weight = $weightRaw === '' ? null : filter_var($weightRaw, FILTER_VALIDATE_FLOAT);
        $data = [
            'name' => $name,
            'category' => $category,
            'description' => $this->textInput('description', 10000) ?? '',
            'weight' => $weight,
            'effects' => $this->textInput('effects', 10000) ?? '',
            'modifiers' => $this->textInput('modifiers', 10000) ?? '',
            'requirements' => $this->textInput('requirements', 10000) ?? '',
        ];
        if (!$name || !$category || $this->inputInvalid
            || ($weightRaw !== '' && ($weight === false || $weight < 0 || $weight > 999999.99
                || !preg_match('/^\d{1,6}(?:\.\d{1,2})?$/', $weightRaw)))) {
            Session::flash('error', 'Confira nome, categoria e peso do equipamento.');
            $this->redirectModule('inventory', (int) $campaign['id']);
        }
        (new CampaignInventory())->createItem($data);
        Session::flash('success', 'Item adicionado ao catálogo compartilhado.');
        $this->redirectModule('inventory', (int) $campaign['id']);
    }

    public function grant(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $characterId = filter_var($_POST['character_id'] ?? null, FILTER_VALIDATE_INT);
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$characterId || !$itemId || !$quantity || $quantity < 1 || $quantity > 10000) {
            Session::flash('error', 'Personagem, equipamento ou quantidade inválida.');
            $this->redirectModule('inventory', (int) $campaign['id']);
        }
        try {
            (new CampaignInventory())->grant(
                (int) $campaign['id'],
                (int) $characterId,
                (int) $itemId,
                (int) $quantity,
                (int) Auth::id()
            );
            Session::flash('success', 'Equipamento distribuído e registrado no histórico.');
        } catch (DomainException $exception) {
            Session::flash('error', $exception->getMessage());
        }
        $this->redirectModule('inventory', (int) $campaign['id']);
    }

    public function update(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $characterId = filter_var($_POST['character_id'] ?? null, FILTER_VALIDATE_INT);
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $equippedRaw = $_POST['equipped'] ?? '';
        $equipped = $equippedRaw === '1';
        if (!$characterId || !$itemId || $quantity === false || $quantity < 1 || $quantity > 10000
            || !in_array($equippedRaw, ['0', '1'], true)) {
            Session::flash('error', 'Quantidade inválida.');
            $this->redirectModule('inventory', (int) $campaign['id']);
        }
        (new CampaignInventory())->update(
            (int) $campaign['id'],
            (int) $characterId,
            (int) $itemId,
            (int) $quantity,
            $equipped,
            (int) Auth::id()
        );
        Session::flash('success', 'Inventário atualizado.');
        $this->redirectModule('inventory', (int) $campaign['id']);
    }

    public function remove(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $characterId = filter_var($_POST['character_id'] ?? null, FILTER_VALIDATE_INT);
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$characterId || !$itemId) {
            Session::flash('error', 'Selecione um item válido.');
            $this->redirectModule('inventory', (int) $campaign['id']);
        }
        $removed = (new CampaignInventory())->remove(
            (int) $campaign['id'],
            (int) $characterId,
            (int) $itemId,
            (int) Auth::id()
        );
        Session::flash($removed ? 'success' : 'error', $removed ? 'Item removido e alteração registrada.' : 'Item não encontrado neste inventário.');
        $this->redirectModule('inventory', (int) $campaign['id']);
    }
}
