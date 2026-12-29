<?php

declare(strict_types=1);

namespace Medox\Sendit\Console;

use Illuminate\Console\Command;
use Medox\Sendit\Exceptions\SenditException;
use Medox\Sendit\Sendit;

class CheckCommand extends Command
{
    protected $signature = 'sendit:check';

    protected $description = 'Check that the Sendit keys work (reads only, creates nothing)';

    public function handle(Sendit $sendit): int
    {
        try {
            $sendit->client()->login();
            $cities = $sendit->districts()->pickupCities();
        } catch (SenditException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Signed in to Sendit. '.count($cities).' pickup cities available.');
        if (config('sendit.webhook.enabled')) {
            $this->line('Webhook address to give Sendit: '.route('sendit.webhook'));
        }

        return self::SUCCESS;
    }
}
