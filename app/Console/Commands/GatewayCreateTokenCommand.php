<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GatewayCreateTokenCommand extends Command
{
    protected $signature = 'gateway:token {name : Ime klijentske aplikacije (npr. dotnet, android, laravel-1)} {--abilities=sms:send,sms:read,sms:health}';
    protected $description = 'Kreira Sanctum Bearer token za klijentsku aplikaciju.';

    public function handle(): int
    {
        $user = User::query()->first();
        if (! $user) {
            $this->error('Nema admin korisnika. Pokreni prvo: php artisan db:seed');

            return self::FAILURE;
        }

        $abilities = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('abilities')))));
        $token = $user->createToken((string) $this->argument('name'), $abilities);

        $this->info('Token kreiran za: '.$this->argument('name'));
        $this->line('Abilities: '.implode(', ', $abilities));
        $this->warn($token->plainTextToken);

        return self::SUCCESS;
    }
}
