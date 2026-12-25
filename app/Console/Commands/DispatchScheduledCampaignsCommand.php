<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Notifications\Services\NotificationOrchestrator;
use Illuminate\Console\Command;

class DispatchScheduledCampaignsCommand extends Command
{
    protected $signature = 'pyc:dispatch-scheduled-campaigns';

    protected $description = 'Dispatches scheduled bulk communication campaigns whose scheduled_at time has arrived';

    public function handle(NotificationOrchestrator $orchestrator): int
    {
        $count = $orchestrator->dispatchDueScheduledCampaigns();
        $this->info("Dispatched {$count} scheduled campaign(s).");

        return self::SUCCESS;
    }
}
