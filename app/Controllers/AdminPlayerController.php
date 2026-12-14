<?php

declare(strict_types=1);

final class AdminPlayerController extends AdminCampaignController
{
    public function index(): void
    {
        $campaign = $this->campaignContext();
        $this->renderModule('admin/players', [
            'players' => (new CampaignMember())->all((int) $campaign['id']),
        ], $campaign, 'players');
    }

    public function add(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $emailInput = $_POST['email'] ?? '';
        $email = is_string($emailInput) ? trim($emailInput) : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Informe um e-mail válido de jogador.');
            $this->redirectModule('players', (int) $campaign['id']);
        }
        try {
            (new CampaignMember())->addByEmail((int) $campaign['id'], $email);
            Session::flash('success', 'Jogador vinculado a esta mesa.');
        } catch (DomainException|PDOException $exception) {
            Session::flash('error', $exception instanceof DomainException ? $exception->getMessage() : 'Este jogador já participa da mesa.');
        }
        $this->redirectModule('players', (int) $campaign['id']);
    }

    public function createUser(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();

        $name = $this->postString('name');
        $email = mb_strtolower($this->postString('email'));
        $password = $this->postString('password');
        $role = $this->postString('role');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180
            || !User::passwordMeetsPolicy($password)
            || !in_array($role, ['player', 'mestre'], true)) {
            Session::flash('error', 'Confira nome, e-mail, senha e perfil. A senha precisa de 8 caracteres, maiúscula, minúscula e número.');
            $this->redirectModule('players', (int) $campaign['id']);
        }
        if ($role === 'mestre' && !Auth::hasRole('admin')) {
            Session::flash('error', 'Somente um administrador pode criar contas de mestre.');
            $this->redirectModule('players', (int) $campaign['id']);
        }

        $users = new User();
        if ($users->emailExists($email)) {
            Session::flash('error', 'Este e-mail já está cadastrado. Os e-mails são únicos no sistema.');
            $this->redirectModule('players', (int) $campaign['id']);
        }
        $roleId = $users->roleIdByName($role);
        if ($roleId === null) {
            throw new RuntimeException('O perfil solicitado não existe no banco de dados.');
        }

        $db = Database::connection();
        $db->beginTransaction();
        try {
            $userId = $users->create($name, $email, $password, $roleId);
            if ($role === 'player') {
                $db->prepare(
                    'INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)'
                )->execute(['campaign_id' => $campaign['id'], 'user_id' => $userId]);
            }
            $db->commit();
        } catch (PDOException $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if (($exception->errorInfo[1] ?? null) === 1062) {
                Session::flash('error', 'Este e-mail já está cadastrado. Os e-mails são únicos no sistema.');
                $this->redirectModule('players', (int) $campaign['id']);
            }
            throw $exception;
        }

        Session::flash('success', $role === 'player'
            ? 'Conta de jogador criada e vinculada a esta mesa.'
            : 'Conta de mestre criada.');
        $this->redirectModule('players', (int) $campaign['id']);
    }

    public function remove(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$userId) {
            Session::flash('error', 'Jogador inválido.');
            $this->redirectModule('players', (int) $campaign['id']);
        }
        $removed = (new CampaignMember())->remove((int) $campaign['id'], (int) $userId);
        Session::flash($removed ? 'success' : 'error', $removed ? 'Jogador removido desta mesa.' : 'Jogador não encontrado nesta mesa.');
        $this->redirectModule('players', (int) $campaign['id']);
    }

    public function invite(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $token = (new CampaignMember())->invite((int) $campaign['id'], (int) Auth::id());
        Session::flash('success', $token);
        $this->redirectModule('players', (int) $campaign['id']);
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }
}
