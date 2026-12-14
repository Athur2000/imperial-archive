<?php

declare(strict_types=1);

abstract class AdminCampaignController extends Controller
{
    protected bool $inputInvalid = false;

    protected function beginInputValidation(): void
    {
        $this->inputInvalid = false;
    }

    protected function campaignContext(bool $fromPost = false): array
    {
        $this->requireRole('admin', 'mestre');
        $rawId = $fromPost ? ($_POST['campaign_id'] ?? null) : ($_GET['campaign_id'] ?? null);
        $campaignId = filter_var($rawId, FILTER_VALIDATE_INT);
        if ($campaignId === false || $campaignId === null || $campaignId < 1) {
            $this->redirect('/admin');
        }

        $campaign = (new Campaign())->findManaged(
            (int) $campaignId,
            (int) Auth::id(),
            Auth::hasRole('admin')
        );
        if ($campaign === null) {
            http_response_code(404);
            $this->view('errors/404', [], null);
            exit;
        }

        return $campaign;
    }

    protected function renderModule(string $view, array $data, array $campaign, string $module): void
    {
        $this->view($view, $data + [
            'selectedCampaign' => $campaign,
            'activeModule' => $module,
        ], 'command-center');
    }

    protected function redirectModule(string $module, int $campaignId): never
    {
        $this->redirect('/admin/' . $module . '?campaign_id=' . $campaignId);
    }

    protected function textInput(string $key, int $maxLength, bool $required = false): ?string
    {
        $rawValue = $_POST[$key] ?? '';
        if (!is_string($rawValue) && !is_numeric($rawValue)) {
            $this->inputInvalid = true;
            return null;
        }
        $value = trim((string) $rawValue);
        if (($required && $value === '') || mb_strlen($value) > $maxLength) {
            $this->inputInvalid = true;
            return null;
        }
        return $value;
    }

    protected function factionInput(string $key): int|null|false
    {
        $rawId = $_POST[$key] ?? '';
        if ($rawId === '') {
            return null;
        }
        if (!is_string($rawId) && !is_int($rawId)) {
            return false;
        }
        $factionId = filter_var($rawId, FILTER_VALIDATE_INT);
        if ($factionId === false || $factionId < 1) {
            return false;
        }
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM factions WHERE id = :faction_id AND status IN ("available", "restricted")'
        );
        $statement->execute(['faction_id' => $factionId]);
        return $statement->fetchColumn() ? (int) $factionId : false;
    }
}
