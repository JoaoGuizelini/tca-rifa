<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Administração', 'admin', 'administrador', '52998224725'],
            ['Oficina Aurora', 'aurora', 'organizador', '11144477735'],
            ['Alex Silva', 'alex', 'participante', '12345678909'],
        ];
        foreach ($accounts as [$name, $alias, $role, $cpf]) {
            $pw = 'Bilhete123!';
            DB::table('users')->insert([
                'name' => $name,
                'email' => $alias . '@bilhete.test',
                'cpf' => $cpf,
                'phone' => '11900000000',
                'role_id' => Role::where('name', $role)->firstOrFail()->id,
                'password' => Hash::make($pw),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->command->info($alias . '@bilhete.test  ' . $pw);
        }
    }
}
