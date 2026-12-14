<?php

declare(strict_types=1);

final class AuthController extends Controller
{
    private User $users;

    public function __construct()
    {
        $this->users = new User();
    }

    public function loginForm(): void
    {
        $this->view('auth/login');
    }

    public function login(): void
    {
        $this->validateCsrf();
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            Session::flash('error', 'Informe um e-mail válido e uma senha.');
            $this->redirect('/login');
        }

        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            Session::flash('error', 'Credenciais inválidas.');
            $this->redirect('/login');
        }
        if (!(bool) $user['active']) {
            Session::flash('error', 'Esta conta está desativada.');
            $this->redirect('/login');
        }

        Auth::login($user);
        Session::flash('success', 'Autenticação concluída.');
        $this->redirect(in_array($user['role_name'], ['admin', 'mestre'], true) ? '/admin' : '/player');
    }

    public function registerForm(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::hasRole('admin', 'mestre') ? '/admin' : '/player');
        }
        $this->view('auth/register');
    }

    public function register(): void
    {
        error_log('REGISTER: entrou no controller');
        error_log('REGISTER: antes da validacao');
        $this->validateCsrf();

        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        $nameLength = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
        if ($nameLength < 3 || $nameLength > 100) {
            Session::flash('error', 'O nome deve ter entre 3 e 100 caracteres.');
            $this->redirect('/register');
        }
        $emailLength = function_exists('mb_strlen') ? mb_strlen($email) : strlen($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $emailLength > 180) {
            Session::flash('error', 'Informe um e-mail válido.');
            $this->redirect('/register');
        }
        if (!User::passwordMeetsPolicy($password)) {
            Session::flash('error', 'A senha precisa ter pelo menos 8 caracteres, uma letra maiúscula, uma minúscula e um número.');
            $this->redirect('/register');
        }
        if ($this->users->emailExists($email)) {
            Session::flash('error', 'Este e-mail já está cadastrado. Os e-mails são únicos no sistema.');
            $this->redirect('/register');
        }

        $emailDomainValue = substr(strrchr($email, '@') ?: '', 1);
        $emailDomain = function_exists('mb_strtolower')
            ? mb_strtolower($emailDomainValue, 'UTF-8')
            : strtolower($emailDomainValue);
        $roleName = $emailDomain === 'mestre.com' ? 'mestre' : 'player';
        try {
            $roleId = $this->users->ensureRoleId($roleName);
        } catch (Throwable $exception) {
            error_log('REGISTER: erro ao resolver perfil: ' . $exception->getMessage());
            Session::flash('error', 'Não foi possível preparar a conta. Tente novamente.');
            $this->redirect('/register');
        }
        if ($roleId === null) {
            error_log('REGISTER: perfil não disponível no banco');
            Session::flash('error', 'Não foi possível preparar a conta. Tente novamente.');
            $this->redirect('/register');
        }
        try {
            error_log('REGISTER: antes de salvar no banco');
            $userId = $this->users->create($name, $email, $password, $roleId);
        } catch (Throwable $exception) {
            error_log('REGISTER: erro ao salvar no banco: ' . $exception->getMessage());
            if ($exception instanceof PDOException
                && (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062)) {
                Session::flash('error', 'Este e-mail já está cadastrado. Os e-mails são únicos no sistema.');
                $this->redirect('/register');
            }
            Session::flash('error', 'Não foi possível criar a conta. Tente novamente.');
            $this->redirect('/register');
        }
        error_log('REGISTER: cadastro realizado');
        try {
            $user = $this->users->find($userId);
        } catch (Throwable $exception) {
            error_log('REGISTER: conta criada, falha ao recarregar usuário: ' . $exception->getMessage());
            Session::flash('error', 'Conta criada, mas ocorreu uma falha ao iniciar a sessão. Entre novamente.');
            $this->redirect('/login');
        }
        if ($user === null) {
            error_log('REGISTER: conta criada, usuário não encontrado: ' . $userId);
            Session::flash('error', 'Conta criada, mas ocorreu uma falha ao iniciar a sessão. Entre novamente.');
            $this->redirect('/login');
        }
        Auth::login($user);
        if ($roleName === 'mestre') {
            Session::flash('success', 'Conta de mestre criada. Crie sua mesa no Painel do Mestre.');
            $this->redirect('/admin');
        }
        Session::flash('success', 'Conta de jogador criada. Entre em uma campanha usando o convite do mestre.');
        $this->redirect('/player');
    }

    public function logout(): void
    {
        $this->validateCsrf();
        Auth::logout();
        $this->redirect('/');
    }

    public function profile(): void
    {
        $this->requireAuth();
        $user = $this->users->find((int) Auth::id());
        $this->view('auth/profile', ['profileUser' => $user]);
    }

    public function changePassword(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $current = (string) ($_POST['current_password'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $user = $this->users->find((int) Auth::id());

        if ($user === null || !password_verify($current, $user['password_hash'])) {
            Session::flash('error', 'Senha atual incorreta.');
            $this->redirect('/profile');
        }
        $passwordLength = function_exists('mb_strlen') ? mb_strlen($password) : strlen($password);
        if ($passwordLength < 8 || $password !== $confirmation) {
            Session::flash('error', 'A nova senha deve ter pelo menos 8 caracteres e coincidir com a confirmação.');
            $this->redirect('/profile');
        }

        $this->users->updatePassword((int) Auth::id(), $password);
        Session::flash('success', 'Senha alterada.');
        $this->redirect('/profile');
    }
}
