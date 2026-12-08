<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Demo\DemoDatabase;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(DemoDatabase $demo): void
    {
        $admin = User::updateOrCreate(
            ['email' => config('querybi.seed.admin_email')],
            [
                'name' => 'Administrador',
                'password' => Hash::make(config('querybi.seed.admin_password')),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        $analyst = User::updateOrCreate(
            ['email' => config('querybi.seed.analyst_email')],
            [
                'name' => 'Analista Demo',
                'password' => Hash::make(config('querybi.seed.analyst_password')),
                'role' => User::ROLE_ANALYST,
                'is_active' => true,
            ]
        );

        if (config('querybi.seed.install_demo')) {
            $demo->install();
            $source = $demo->registerSource($admin);
            $demo->createDemoExperiment($source, $admin);
            $analyst->dataSources()->syncWithoutDetaching([$source->id]);
        }
    }
}
