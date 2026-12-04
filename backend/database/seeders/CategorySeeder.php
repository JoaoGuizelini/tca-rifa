<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Esporte', 'Música', 'Fotografia'] as $name) {
            DB::table('categories')->insert(['name' => $name]);
        }
    }
}
