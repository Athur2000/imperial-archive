<?php

declare(strict_types=1);

final class AdminDiceController extends AdminCampaignController
{
    public function index(): void
    {
        $campaign = $this->campaignContext();
        $this->renderModule('admin/dice', [
            'history' => (new DiceRoll())->recentForCampaign((int) $campaign['id'], (int) Auth::id(), true),
        ], $campaign, 'dice');
    }
}
