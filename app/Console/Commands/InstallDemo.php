<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Demo\DemoDatabase;
use Illuminate\Console\Command;

class InstallDemo extends Command
{
    protected $signature = 'querybi:install-demo';

    protected $description = 'Instala la base ventas_demo, la registra como fuente de datos y crea el experimento de demostración';

    public function handle(DemoDatabase $demo): int
    {
        $this->info('Creando base de datos de ejemplo...');
        foreach ($demo->install() as $table => $n) {
            $this->line("  {$table}: {$n} filas");
        }

        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $source = $demo->registerSource($admin);
        $this->info("Fuente registrada: {$source->name} (esquema sincronizado)");

        $experiment = $demo->createDemoExperiment($source, $admin);
        $this->info("Experimento demo #{$experiment->id} con {$experiment->cases()->count()} casos.");

        // Los analistas existentes reciben acceso a la fuente demo
        foreach (User::where('role', User::ROLE_ANALYST)->get() as $u) {
            $u->dataSources()->syncWithoutDetaching([$source->id]);
        }

        return self::SUCCESS;
    }
}
