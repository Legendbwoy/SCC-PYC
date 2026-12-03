<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Notifications\Services\BirthdayGreetingService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendBirthdayWishesCommand extends Command
{
    protected $signature = 'pyc:send-birthday-wishes {--date= : Optional YYYY-MM-DD date override in Africa/Accra}';

    protected $description = 'Dispatches automated SMS and email birthday wishes to active PYC members celebrating their birthday today';

    public function handle(BirthdayGreetingService $birthdayService): int
    {
        $dateOption = $this->option('date');
        $targetDate = is_string($dateOption) && trim($dateOption) !== ''
            ? Carbon::parse($dateOption, 'Africa/Accra')
            : now('Africa/Accra');

        $result = $birthdayService->sendForDate($targetDate);

        $this->info(sprintf(
            'Birthday greetings (%s): %d matched, %d SMS queued, %d Email queued, %d skipped.',
            $targetDate->toDateString(),
            $result['matched'],
            $result['sms_queued'],
            $result['email_queued'],
            $result['skipped'],
        ));

        return self::SUCCESS;
    }
}
