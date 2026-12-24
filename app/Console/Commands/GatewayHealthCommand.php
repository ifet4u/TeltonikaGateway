<?php

namespace App\Console\Commands;

use App\Services\TeltonikaSmsClient;
use Illuminate\Console\Command;

class GatewayHealthCommand extends Command
{
    protected $signature = 'gateway:health';
    protected $description = 'Proverava status Teltonika rutera i osvežava keš.';

    public function handle(TeltonikaSmsClient $client): int
    {
        $snapshot = $client->refreshHealthCache();

        if (! $snapshot['reachable']) {
            $this->error('Teltonika nije dostupna: '.$snapshot['error']);

            return self::FAILURE;
        }

        $this->info('Teltonika dostupna: '.($snapshot['device']['model'] ?? 'RUT').' @ '.$snapshot['base_url']);
        $this->line('Operater: '.($snapshot['modem']['operator'] ?? 'N/A').' | Mreža: '.($snapshot['modem']['conntype'] ?? 'N/A').' | Signal: '.($snapshot['modem']['signal'] ?? 'N/A').' dBm');
        $this->line('RAM: '.($snapshot['usage']['ram_percentage'] ?? 'N/A').'% | Flash: '.($snapshot['usage']['flash_percentage'] ?? 'N/A').'% | Token izvor: '.$snapshot['token_source']);

        return self::SUCCESS;
    }
}
