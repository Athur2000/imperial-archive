<?php

declare(strict_types=1);

final class AdminRecordController extends AdminCampaignController
{
    public function index(): void
    {
        $campaign = $this->campaignContext();
        $this->renderModule('admin/records', [
            'records' => (new CampaignRecord())->records((int) $campaign['id']),
            'sessions' => (new CampaignRecord())->sessions((int) $campaign['id']),
            'logs' => (new CampaignRecord())->sessionLogs((int) $campaign['id']),
        ], $campaign, 'records');
    }

    public function createRecord(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $title = $this->textInput('title', 180, true);
        $category = $this->textInput('category', 50, true);
        $content = $this->textInput('content', 20000, true);
        $visibility = (string) ($_POST['visibility'] ?? 'participants');
        if (!$title || !$category || !$content || $this->inputInvalid || !in_array($visibility, ['public', 'participants', 'gm'], true)) {
            Session::flash('error', 'Confira título, categoria, conteúdo e visibilidade.');
            $this->redirectModule('records', (int) $campaign['id']);
        }
        $attachmentPath = null;
        try {
            $attachmentPath = $this->storeAttachment((int) $campaign['id']);
            (new CampaignRecord())->create((int) $campaign['id'], (int) Auth::id(), [
                'title' => $title,
                'category' => $category,
                'content' => $content,
                'visibility' => $visibility,
                'attachment_path' => $attachmentPath,
            ]);
        } catch (DomainException $exception) {
            if ($attachmentPath !== null) {
                $this->deleteStoredAttachment($attachmentPath);
            }
            Session::flash('error', $exception->getMessage());
            $this->redirectModule('records', (int) $campaign['id']);
        } catch (PDOException $exception) {
            if ($attachmentPath !== null) {
                $this->deleteStoredAttachment($attachmentPath);
            }
            Session::flash('error', 'Não foi possível salvar o registro. Tente novamente.');
            $this->redirectModule('records', (int) $campaign['id']);
        } catch (RuntimeException $exception) {
            if ($attachmentPath !== null) {
                $this->deleteStoredAttachment($attachmentPath);
            }
            Session::flash('error', $exception->getMessage());
            $this->redirectModule('records', (int) $campaign['id']);
        }
        Session::flash('success', 'Registro adicionado à cronologia.');
        $this->redirectModule('records', (int) $campaign['id']);
    }

    public function download(): void
    {
        $campaign = $this->campaignContext();
        $recordId = filter_var($_GET['record_id'] ?? null, FILTER_VALIDATE_INT);
        $record = $recordId && $recordId > 0
            ? (new CampaignRecord())->attachment((int) $campaign['id'], (int) $recordId)
            : null;
        if ($record === null || !preg_match('/^' . (int) $campaign['id'] . '\/[a-f0-9]{32}\.(pdf|jpg|png|webp|txt)$/', $record['attachment_path'])) {
            http_response_code(404);
            $this->view('errors/404', [], null);
            return;
        }

        $path = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private'
            . DIRECTORY_SEPARATOR . 'records' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $record['attachment_path']);
        if (!is_file($path) || !is_readable($path)) {
            http_response_code(404);
            $this->view('errors/404', [], null);
            return;
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $contentTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'txt' => 'text/plain; charset=UTF-8',
        ];
        header('Content-Type: ' . $contentTypes[$extension]);
        header('Content-Disposition: attachment; filename="campaign-record-' . (int) $record['id'] . '.' . $extension . '"');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    public function createSession(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $title = $this->textInput('title', 150, true);
        $date = trim((string) ($_POST['session_date'] ?? ''));
        $summary = $this->textInput('summary', 10000) ?? '';
        $parsedDate = $date === '' ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $dateValid = $date === '' || ($parsedDate instanceof DateTimeImmutable && $parsedDate->format('Y-m-d') === $date);
        if (!$title || $this->inputInvalid || !$dateValid) {
            Session::flash('error', 'Informe o nome da sessão e uma data válida.');
            $this->redirectModule('sessions', (int) $campaign['id']);
        }
        (new CampaignRecord())->createSession(
            (int) $campaign['id'],
            $title,
            $date === '' ? null : $date,
            $summary
        );
        Session::flash('success', 'Sessão registrada no calendário.');
        $this->redirectModule('sessions', (int) $campaign['id']);
    }

    public function createLog(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        $type = $this->textInput('log_type', 50, true);
        $description = $this->textInput('description', 10000, true);
        $visibility = (string) ($_POST['visibility'] ?? 'participants');
        if (!$sessionId || !$type || !$description || $this->inputInvalid || !in_array($visibility, ['public', 'participants', 'gm'], true)) {
            Session::flash('error', 'Confira sessão, tipo, descrição e visibilidade do acontecimento.');
            $this->redirectModule('sessions', (int) $campaign['id']);
        }
        try {
            (new CampaignRecord())->addSessionLog(
                (int) $campaign['id'],
                (int) $sessionId,
                (int) Auth::id(),
                $type,
                $description,
                $visibility
            );
            Session::flash('success', 'Acontecimento registrado.');
        } catch (DomainException $exception) {
            Session::flash('error', $exception->getMessage());
        }
        $this->redirectModule('sessions', (int) $campaign['id']);
    }

    public function sessions(): void
    {
        $campaign = $this->campaignContext();
        $this->renderModule('admin/sessions', [
            'sessions' => (new CampaignRecord())->sessions((int) $campaign['id']),
            'logs' => (new CampaignRecord())->sessionLogs((int) $campaign['id']),
        ], $campaign, 'sessions');
    }

    public function secrets(): void
    {
        $campaign = $this->campaignContext();
        $messages = new CampaignSecretMessage();
        $this->renderModule('admin/secrets', [
            'records' => (new CampaignRecord())->records((int) $campaign['id'], true),
            'players' => $messages->playersInCampaign((int) $campaign['id']),
            'messages' => $messages->sentInCampaign((int) $campaign['id']),
        ], $campaign, 'secrets');
    }

    public function createSecret(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $title = $this->textInput('title', 180, true);
        $category = $this->textInput('category', 50, true);
        $content = $this->textInput('content', 20000, true);
        if (!$title || !$category || !$content || $this->inputInvalid) {
            Session::flash('error', 'Título, categoria e conteúdo são obrigatórios.');
            $this->redirectModule('secrets', (int) $campaign['id']);
        }
        (new CampaignRecord())->create((int) $campaign['id'], (int) Auth::id(), [
            'title' => $title,
            'category' => $category,
            'content' => $content,
            'visibility' => 'gm',
        ]);
        Session::flash('success', 'Documento confidencial arquivado.');
        $this->redirectModule('secrets', (int) $campaign['id']);
    }

    public function createSecretMessage(): void
    {
        $campaign = $this->campaignContext(true);
        $this->validateCsrf();
        $this->beginInputValidation();
        $recipientInput = $_POST['recipient_id'] ?? null;
        $recipientId = filter_var(
            is_string($recipientInput) || is_int($recipientInput) ? $recipientInput : null,
            FILTER_VALIDATE_INT
        );
        $title = $this->textInput('title', 180, true);
        $content = $this->textInput('content', 20000, true);
        if (!$recipientId || $recipientId < 1 || !$title || !$content || $this->inputInvalid) {
            Session::flash('error', 'Selecione um jogador e informe o título e o conteúdo da mensagem.');
            $this->redirectModule('secrets', (int) $campaign['id']);
        }

        try {
            (new CampaignSecretMessage())->create(
                (int) $campaign['id'],
                (int) Auth::id(),
                (int) $recipientId,
                $title,
                $content
            );
        } catch (DomainException $exception) {
            Session::flash('error', $exception->getMessage());
            $this->redirectModule('secrets', (int) $campaign['id']);
        } catch (PDOException $exception) {
            Session::flash('error', 'Não foi possível enviar a mensagem. Tente novamente.');
            $this->redirectModule('secrets', (int) $campaign['id']);
        }

        Session::flash('success', 'Mensagem secreta enviada ao jogador.');
        $this->redirectModule('secrets', (int) $campaign['id']);
    }

    private function storeAttachment(int $campaignId): ?string
    {
        $file = $_FILES['attachment'] ?? null;
        if ($file === null) {
            return null;
        }
        if (!is_array($file)) {
            throw new DomainException('O anexo enviado é inválido.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (is_array($file) && in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new DomainException('O anexo excede o limite de tamanho permitido pelo servidor.');
        }
        if (!isset($file['error'], $file['tmp_name'], $file['size'])
            || !is_string($file['tmp_name']) || !is_numeric($file['size'])
            || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new DomainException('O anexo não foi recebido corretamente. Selecione-o novamente.');
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > 10 * 1024 * 1024) {
            throw new DomainException('O anexo deve ter no máximo 10 MB.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $extensionByMime = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'text/plain' => 'txt',
        ];
        $mime = $finfo->file($file['tmp_name']);
        if (!is_string($mime) || !isset($extensionByMime[$mime])) {
            throw new DomainException('Formato de anexo não permitido. Use PDF, JPG, PNG, WEBP ou TXT.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extensionByMime[$mime];
        $relativePath = $campaignId . '/' . $filename;
        $directory = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private'
            . DIRECTORY_SEPARATOR . 'records' . DIRECTORY_SEPARATOR . $campaignId;
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Não foi possível preparar o armazenamento privado para anexos.');
        }
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Não foi possível armazenar o anexo.');
        }
        return $relativePath;
    }

    private function deleteStoredAttachment(string $relativePath): void
    {
        if (!preg_match('/^\d+\/[a-f0-9]{32}\.(pdf|jpg|png|webp|txt)$/', $relativePath)) {
            return;
        }
        $path = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private'
            . DIRECTORY_SEPARATOR . 'records' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
