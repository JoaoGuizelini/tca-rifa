<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganizerSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('organizers')->insert([
            'user_id' => User::where('email', 'aurora@bilhete.test')->firstOrFail()->id,
            'public_name' => 'Oficina Aurora',
            'bio' => 'Coletivo de bairro que reúne esporte, música e fotografia em projetos culturais.',
            'document' => '',
            'status' => 'aprovado',
        ]);
    }
}
