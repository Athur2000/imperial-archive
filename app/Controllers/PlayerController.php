<?php

declare(strict_types=1);

final class PlayerController extends Controller
{
    public function index(): void
    {
        $this->requireRole('player');
        $userId = (int) Auth::id();
        $charactersByCampaign = [];
        foreach ((new CampaignMember())->charactersForPlayer($userId) as $character) {
            $charactersByCampaign[(int) $character['campaign_id']][] = $character;
        }
        $this->view('player/dashboard', [
            'campaigns' => (new CampaignMember())->campaignsForPlayer($userId),
            'charactersByCampaign' => $charactersByCampaign,
        ]);
    }

    public function campaign(): void
    {
        $this->requireRole('player');
        $campaignId = filter_var($_GET['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        $campaign = $campaignId && $campaignId > 0
            ? (new CampaignMember())->findForPlayer((int) $campaignId, (int) Auth::id())
            : null;
        if ($campaign === null) {
            http_response_code(404);
            $this->view('errors/404', [], null);
            return;
        }

        $characterModel = new CampaignCharacter();
        $settings = (new Campaign())->settings((int) $campaign['id']);
        $factions = (new CampaignCharacter())->factions();
        if ($factions === []) {
            $factions = StaticFactionCatalog::all();
        }
        $allowedFactionIds = $settings['allowed_factions'] ?? [];
        if (is_array($allowedFactionIds) && $allowedFactionIds !== []) {
            $allowedFactionIds = array_map('intval', $allowedFactionIds);
            $factions = array_values(array_filter(
                $factions,
                static fn(array $faction): bool => in_array((int) $faction['id'], $allowedFactionIds, true)
            ));
        }
        foreach ($factions as &$faction) {
            $faction['roles'] = FactionRoleCatalog::forFaction($faction['name']);
        }
        unset($faction);
        $character = $characterModel->forPlayerInCampaign((int) $campaign['id'], (int) Auth::id());
        $this->view('player/campaign', [
            'campaign' => $campaign,
            'character' => $character,
            'factions' => $factions,
            'wounds' => $character === null
                ? []
                : $characterModel->wounds((int) $campaign['id'], (int) $character['id']),
            'secretMessages' => (new CampaignSecretMessage())->receivedForPlayer(
                (int) $campaign['id'],
                (int) Auth::id()
            ),
        ]);
    }

    public function characterStatus(): void
    {
        $this->requireRole('player');
        $campaignId = filter_var($_GET['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        $campaign = $campaignId && $campaignId > 0
            ? (new CampaignMember())->findForPlayer((int) $campaignId, (int) Auth::id())
            : null;
        if ($campaign === null) {
            $this->json(['error' => 'Campanha não encontrada.'], 404);
        }
        $character = (new CampaignCharacter())->forPlayerInCampaign(
            (int) $campaign['id'],
            (int) Auth::id()
        );
        if ($character === null) {
            $this->json(['error' => 'Ficha não encontrada.'], 404);
        }
        $wounds = (new CampaignCharacter())->wounds(
            (int) $campaign['id'],
            (int) $character['id']
        );
        $playerCharacter = [
            'id' => (int) $character['id'],
            'name' => $character['name'],
            'portrait' => $character['portrait'],
            'origin' => $character['origin'],
            'role_name' => $character['role_name'],
            'rank_name' => $character['rank_name'],
            'age' => $character['age'],
            'backstory' => $character['backstory'],
            'personality' => $character['personality'],
            'objectives' => $character['objectives'],
            'status' => $character['status'],
            'faction_id' => $character['faction_id'] !== null ? (int) $character['faction_id'] : null,
            'faction_name' => $character['faction_name'],
            'wound_points' => (int) $character['wound_points'],
            'corruption_points' => (int) $character['corruption_points'],
            'experience_points' => (int) $character['experience_points'],
            'life_current' => $character['life_current'],
            'life_max' => $character['life_max'],
            'vigor_current' => $character['vigor_current'],
            'vigor_max' => $character['vigor_max'],
            'strength' => (int) $character['strength'],
            'defense' => (int) $character['defense'],
            'accuracy' => (int) $character['accuracy'],
            'intelligence' => (int) $character['intelligence'],
            'perception' => (int) $character['perception'],
            'determination' => (int) $character['determination'],
            'initiative' => (int) $character['initiative'],
            'mobility' => (int) $character['mobility'],
            'resistance' => (int) $character['resistance'],
            'luck' => (int) $character['luck'],
            'stealth' => (int) $character['stealth'],
            'sanity_current' => (int) $character['sanity_current'],
            'sanity_max' => (int) $character['sanity_max'],
            'faith' => (int) $character['faith'],
            'fury_current' => (int) $character['fury_current'],
            'fury_max' => (int) $character['fury_max'],
            'approval_status' => $character['approval_status'],
            'updated_at' => $character['updated_at'],
        ];
        $this->json([
            'character' => $playerCharacter,
            'revision' => md5(json_encode($playerCharacter, JSON_UNESCAPED_UNICODE)),
            'secret_messages' => (new CampaignSecretMessage())->receivedForPlayer(
                (int) $campaign['id'],
                (int) Auth::id()
            ),
            'wounds' => $wounds,
            'wound_revision' => md5(json_encode($wounds, JSON_UNESCAPED_UNICODE)),
            'dice_revision' => md5(json_encode(
                (new DiceRoll())->recentForCampaign((int) $campaign['id'], (int) Auth::id(), false),
                JSON_UNESCAPED_UNICODE
            )),
        ]);
    }

    public function rollVital(): void
    {
        http_response_code(403);
        $this->view('errors/403', [], null);
    }

    public function createCharacter(): void
    {
        $this->requireRole('player');
        $this->validateCsrf();
        $campaignId = filter_var($_POST['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        $campaign = $campaignId && $campaignId > 0
            ? (new CampaignMember())->findForPlayer((int) $campaignId, (int) Auth::id())
            : null;
        if ($campaign === null) {
            http_response_code(404);
            $this->view('errors/404', [], null);
            return;
        }

        $campaignId = (int) $campaign['id'];
        $characterModel = new CampaignCharacter();
        if ($characterModel->forPlayerInCampaign($campaignId, (int) Auth::id()) !== null) {
            Session::flash('error', 'Você já possui sua ficha única nesta mesa.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }

        $fields = $this->validatedCharacterFields($campaignId);
        if ($fields === null) {
            Session::flash('error', 'Confira os dados, escolha uma facção permitida e uma classe/função compatível.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }
        try {
            $portrait = $this->storePortraitUpload($campaignId);
        } catch (Throwable $exception) {
            error_log('Character portrait upload failed: ' . $exception::class . ': ' . $exception->getMessage());
            Session::flash('error', 'Não foi possível salvar a foto da ficha. Tente novamente sem a foto ou com uma imagem menor.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }
        if ($portrait === false) {
            Session::flash('error', 'A foto deve ser JPG, PNG ou WEBP, com no máximo 5 MB.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }
        $fields['portrait'] = $portrait;

        try {
            $characterModel->create($campaignId, $fields + [
                'user_id' => (int) Auth::id(),
                'status' => 'active',
                'wound_points' => 0,
                'corruption_points' => 0,
                'experience_points' => 0,
            ]);
        } catch (DomainException $exception) {
            Session::flash('error', $exception->getMessage());
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        } catch (PDOException $exception) {
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($driverCode === 1062) {
                Session::flash('error', 'Você já possui uma ficha nesta mesa.');
                $this->redirect('/player/campaign?campaign_id=' . $campaignId);
            }
            if ($driverCode === 1452) {
                error_log('Character creation foreign-key error: ' . $exception->getMessage());
                Session::flash('error', 'Não foi possível vincular a ficha à mesa ou facção. Atualize a página e selecione a facção novamente.');
                $this->redirect('/player/campaign?campaign_id=' . $campaignId);
            }
            if ($driverCode === 1048) {
                error_log('Character creation required-column error: ' . $exception->getMessage());
                Session::flash('error', 'Faltam dados obrigatórios da ficha. Reabra o formulário e confira os campos.');
                $this->redirect('/player/campaign?campaign_id=' . $campaignId);
            }
            error_log('Character creation database error: ' . $exception->getMessage());
            $sqlState = is_string($exception->getCode()) ? $exception->getCode() : 'unknown';
            Session::flash('error', 'Não foi possível salvar a ficha no banco agora. Código SQLSTATE: ' . $sqlState . ' / erro MySQL: ' . $driverCode);
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        } catch (Throwable $exception) {
            error_log('Character creation error: ' . $exception::class . ': ' . $exception->getMessage());
            Session::flash('error', 'Não foi possível concluir a ficha. Confira os dados e tente novamente.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }

        Session::flash('success', 'Ficha criada. Você pode jogar enquanto o mestre analisa a aprovação.');
        $this->redirect('/player/campaign?campaign_id=' . $campaignId);
    }

    public function updateRejectedCharacter(): void
    {
        $this->requireRole('player');
        $this->validateCsrf();
        $campaignId = filter_var($_POST['campaign_id'] ?? null, FILTER_VALIDATE_INT);
        $campaign = $campaignId && $campaignId > 0
            ? (new CampaignMember())->findForPlayer((int) $campaignId, (int) Auth::id())
            : null;
        if ($campaign === null) {
            http_response_code(404);
            $this->view('errors/404', [], null);
            return;
        }

        $campaignId = (int) $campaign['id'];
        $characterModel = new CampaignCharacter();
        $character = $characterModel->forPlayerInCampaign($campaignId, (int) Auth::id());
        if ($character === null || $character['approval_status'] !== 'rejected') {
            Session::flash('error', 'Só é possível editar uma ficha que o mestre reprovou.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }
        $fields = $this->validatedCharacterFields($campaignId);
        if ($fields === null) {
            Session::flash('error', 'Confira os dados, escolha uma facção permitida e uma classe/função compatível.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }
        $portrait = $this->storePortraitUpload($campaignId);
        if ($portrait === false) {
            Session::flash('error', 'A foto deve ser JPG, PNG ou WEBP, com no máximo 5 MB.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }
        if ($portrait !== null) {
            $fields['portrait'] = $portrait;
        }
        if (!$characterModel->updateRejectedPlayerCharacter(
            $campaignId,
            (int) $character['id'],
            (int) Auth::id(),
            $fields
        )) {
            Session::flash('error', 'A ficha não pôde ser atualizada. Recarregue a mesa e tente novamente.');
            $this->redirect('/player/campaign?campaign_id=' . $campaignId);
        }

        Session::flash('success', 'Ficha atualizada e reenviada para aprovação.');
        $this->redirect('/player/campaign?campaign_id=' . $campaignId);
    }

    private function storePortraitUpload(int $campaignId): string|false|null
    {
        if (!isset($_FILES['portrait']) || !is_array($_FILES['portrait'])) {
            return null;
        }
        $file = $_FILES['portrait'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!isset($file['error'], $file['tmp_name'], $file['size'])
            || !is_string($file['tmp_name']) || !is_numeric($file['size'])
            || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > 5 * 1024 * 1024) {
            return false;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $extensionByMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $mime = $finfo->file($file['tmp_name']);
        if (!is_string($mime) || !isset($extensionByMime[$mime])) {
            return false;
        }
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false || (int) ($imageInfo[0] ?? 0) < 1 || (int) ($imageInfo[1] ?? 0) < 1
            || (int) $imageInfo[0] > 8000 || (int) $imageInfo[1] > 8000) {
            return false;
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extensionByMime[$mime];
        $directory = BASE_PATH . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'characters';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Não foi possível preparar o armazenamento da foto.');
        }
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Não foi possível armazenar a foto.');
        }
        return APP_BASE . '/assets/uploads/characters/' . $filename;
    }


    private function validatedCharacterFields(int $campaignId): ?array
    {
        $fields = [];
        foreach ([
            'name' => 120,
            'origin' => 150,
            'rank_name' => 150,
            'age' => 30,
            'backstory' => 10000,
            'personality' => 10000,
            'objectives' => 10000,
        ] as $field => $maxLength) {
            $value = $_POST[$field] ?? '';
            if (!is_string($value)) {
                return null;
            }
            $value = trim($value);
            if (mb_strlen($value) > $maxLength || ($field === 'name' && mb_strlen($value) < 3)) {
                return null;
            }
            $fields[$field] = $value;
        }

        $factionInput = $_POST['faction_id'] ?? '';
        if (!is_string($factionInput) && !is_int($factionInput)) {
            return null;
        }
        $validatedFactionId = filter_var($factionInput, FILTER_VALIDATE_INT);
        $settings = (new Campaign())->settings($campaignId);
        $allowedFactionIds = $settings['allowed_factions'] ?? [];
        $factions = (new CampaignCharacter())->factions();
        $selectedFaction = null;
        foreach ($factions as $faction) {
            if ((int) $faction['id'] === (int) $validatedFactionId) {
                $selectedFaction = $faction;
                break;
            }
        }
        if ($validatedFactionId === false || $validatedFactionId < 1 || $selectedFaction === null
            || (is_array($allowedFactionIds) && $allowedFactionIds !== []
                && !in_array((int) $validatedFactionId, array_map('intval', $allowedFactionIds), true))) {
            return null;
        }
        $roleInput = $_POST['role_name'] ?? '';
        if (!is_string($roleInput)) {
            return null;
        }
        $roleName = trim($roleInput);
        if (!FactionRoleCatalog::allows($selectedFaction['name'], $roleName)) {
            return null;
        }
        $fields['faction_id'] = (int) $validatedFactionId;
        $fields['faction_name'] = (string) $selectedFaction['name'];
        $fields['role_name'] = $roleName;
        return $fields;
    }
}
