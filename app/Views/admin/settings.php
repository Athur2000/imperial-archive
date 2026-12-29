<header class="command-header"><div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'],4,'0',STR_PAD_LEFT) ?></p><h1>Configurações da mesa</h1><p class="command-intro">Regras, privacidade, facções permitidas e campos editáveis pelos jogadores.</p></div></header>

<section class="command-panel">
    <form method="post" action="<?= APP_BASE ?>/admin/settings" class="module-form">
        <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Nome<input name="name" required maxlength="150" value="<?= View::escape($selectedCampaign['name']) ?>"></label>
        <label>Status<select name="status"><?php foreach (['active'=>'Ativa','paused'=>'Pausada','archived'=>'Arquivada','completed'=>'Concluída'] as $value=>$label): ?><option value="<?= $value ?>" <?= $selectedCampaign['status']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label>
        <label>Privacidade<select name="privacy"><option value="private" <?= ($settings['privacy'] ?? 'private')==='private'?'selected':'' ?>>Privada</option><option value="participants" <?= ($settings['privacy'] ?? '')==='participants'?'selected':'' ?>>Participantes</option></select></label>
        <label class="wide">Descrição<textarea name="description" maxlength="10000"><?= View::escape($selectedCampaign['description']) ?></textarea></label>
        <fieldset class="settings-fieldset"><legend>Facções permitidas</legend><p>Sem seleção explícita, todas as facções disponíveis ou restritas podem ser usadas.</p>
            <div class="checkbox-grid"><?php foreach ($factions as $faction): ?><label class="checkbox-label"><input type="checkbox" name="allowed_factions[]" value="<?= (int) $faction['id'] ?>" <?= in_array((int) $faction['id'], array_map('intval', $settings['allowed_factions'] ?? []), true)?'checked':'' ?>><?= View::escape($faction['name']) ?></label><?php endforeach ?></div>
        </fieldset>
        <fieldset class="settings-fieldset"><legend>Campos que jogadores podem editar</legend>
            <div class="checkbox-grid"><?php foreach (['backstory'=>'História','personality'=>'Personalidade','objectives'=>'Objetivos','inventory'=>'Inventário'] as $field=>$label): ?><label class="checkbox-label"><input type="checkbox" name="editable_fields[]" value="<?= $field ?>" <?= in_array($field, $settings['editable_fields'] ?? [], true)?'checked':'' ?>><?= $label ?></label><?php endforeach ?></div>
        </fieldset>
        <button class="button button-gold" type="submit">Salvar configurações</button>
    </form>
</section>

<section class="command-panel danger-zone">
    <div class="command-panel-heading"><div><p class="eyebrow">Zona permanente</p><h2>Excluir mesa</h2></div></div>
    <p>Esta ação remove a mesa e seus dados vinculados. A operação não pode ser desfeita.</p>
    <form method="post" action="<?= APP_BASE ?>/admin/campaign/delete" class="module-form" onsubmit="return confirm('Excluir permanentemente esta mesa e todos os dados vinculados?')">
        <?= Csrf::field() ?>
        <input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Digite EXCLUIR para confirmar<input name="delete_confirmation" required maxlength="7" autocomplete="off"></label>
        <button class="button button-danger" type="submit">Excluir mesa</button>
    </form>
</section>
