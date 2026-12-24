<?php

namespace App\Console\Commands;

use App\Jobs\PollTeltonikaSmsJob;
use App\Services\TeltonikaSmsClient;
use Illuminate\Console\Command;

class GatewayPollCommand extends Command
{
    protected $signature = 'gateway:poll {--keep : Ne briši poruke sa rutera nakon čitanja}';
    protected $description = 'Ručno očitava SMS poruke sa Teltonika rutera i čuva ih u bazi.';

    public function handle(TeltonikaSmsClient $client): int
    {
        $job = new PollTeltonikaSmsJob(deleteAfterStore: ! (bool) $this->option('keep'));
        $stats = $job->handle($client);

        $this->info("Očitano: {$stats['fetched']} | Sačuvano novih: {$stats['stored']} | Obrisano sa rutera: {$stats['deleted']}");

        return self::SUCCESS;
    }
}
