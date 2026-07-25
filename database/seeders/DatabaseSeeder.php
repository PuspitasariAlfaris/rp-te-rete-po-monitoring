<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Procurement;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure Admin (Procurement Buyer) exists
        User::updateOrCreate(
            ['email' => 'admin@outlook.com'],
            [
                'name'     => 'Admin KMI Bontang',
                'password' => bcrypt('adminkmi123'),
                'role'     => User::ROLE_ADMIN,
            ]
        );

        // 2. Ensure Verifier (Director) exists
        User::updateOrCreate(
            ['email' => 'director@outlook.com'],
            [
                'name'     => 'Director KMI Bontang',
                'password' => bcrypt('directorkmi123'),
                'role'     => User::ROLE_VERIFIER,
            ]
        );

        // 3. Clear out other records to ensure a clean starting point
        Schema::disableForeignKeyConstraints();
        Procurement::truncate();
        Schema::enableForeignKeyConstraints();

        // 4. Call the master ProcurementSeeder
        $this->call([
            ProcurementSeeder::class,
        ]);
    }
}
