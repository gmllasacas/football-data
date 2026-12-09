<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\ClientRepository;

class EnsurePassportClient extends Command
{
    protected $signature = 'app:ensure-passport-client';

    protected $description = 'Crea el cliente Personal Access de Passport si aún no existe';

    public function handle(ClientRepository $clients): int
    {
        $exists = DB::table('oauth_clients')
            ->where('grant_types', 'like', '%personal_access%')
            ->where('revoked', false)
            ->exists();

        if ($exists) {
            $this->info('El cliente Personal Access de Passport ya existe.');

            return self::SUCCESS;
        }

        $clients->createPersonalAccessGrantClient('Football Data SPA', 'users');
        $this->info('Cliente Personal Access de Passport creado correctamente.');

        return self::SUCCESS;
    }
}
