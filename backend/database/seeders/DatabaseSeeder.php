<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionSeeder::class);
        if (DB::table('users')->exists()) {
            return;
        }

        DB::transaction(function () {
            $this->call([
                UserSeeder::class,
                OrganizerSeeder::class,
                CategorySeeder::class,
                CampaignSeeder::class,
                TicketSeeder::class,
            ]);
        });
    }
}
