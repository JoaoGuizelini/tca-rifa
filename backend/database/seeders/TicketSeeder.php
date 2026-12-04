<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'aurora@bilhete.test')->firstOrFail();
        foreach (Campaign::where('owner_id', $owner->id)->get() as $campaign) {
            $rows = [];
            for ($number = 1; $number <= $campaign->quantity; $number++) {
                $rows[] = ['campaign_id' => $campaign->id, 'number' => $number];
            }
            DB::table('tickets')->insert($rows);
        }
    }
}
