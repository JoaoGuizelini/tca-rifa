<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CampaignSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'aurora@bilhete.test')->firstOrFail();
        $samples = [
            [
                'Esporte',
                'Bicicleta de passeio',
                'Bicicleta urbana com quadro de aço',
                'bike',
                500,
            ],
            ['Música', 'Som de estúdio', 'Fones de ouvido de alta fidelidade', 'sound', 350],
            ['Fotografia', 'Câmera analógica', 'Câmera de filme 35 mm', 'camera', 750],
            ['Esporte', 'Pedal no parque', 'Bicicleta para passeios no parque', 'bike', 450],
            ['Esporte', 'Bicicleta para a cidade', 'Bicicleta urbana para o dia a dia', 'bike', 600],
            ['Esporte', 'Passeio sobre rodas', 'Bicicleta de lazer com cesta', 'bike', 500],
            ['Música', 'Música em casa', 'Fones de ouvido para ouvir música em casa', 'sound', 300],
            ['Música', 'Som para criar', 'Fones de ouvido para produção musical', 'sound', 550],
            ['Música', 'Ritmos do bairro', 'Fones de ouvido de alta fidelidade', 'sound', 400],
            ['Fotografia', 'Memórias em filme', 'Câmera analógica para registrar memórias', 'camera', 650],
            ['Fotografia', 'Olhares da cidade', 'Câmera de filme para fotografia urbana', 'camera', 700],
            ['Fotografia', 'Retratos do cotidiano', 'Câmera analógica de filme 35 mm', 'camera', 800],
        ];
        foreach ($samples as [$category, $title, $prize, $art, $price]) {
            $k = Category::where('name', $category)->firstOrFail()->id;
            DB::table('campaigns')->insert([
                'owner_id' => $owner->id,
                'category_id' => $k,
                'title' => $title,
                'description' =>
                    'Campanha da Oficina Aurora para equipar o espaço de oficinas abertas do bairro. O item desta edição é ' .
                    mb_strtolower($prize) .
                    '.',
                'prize' => $prize,
                'rules' =>
                    'Escolha seus números e confirme a reserva em 15 minutos. O organizador publicará o número contemplado após o encerramento. Demonstração acadêmica, sem cobrança.',
                'quantity' => 100,
                'price' => $price,
                'starts' => now('America/Sao_Paulo')->subDay()->toDateString(),
                'ends' => now('America/Sao_Paulo')->addDays(30)->toDateString(),
                'status' => 'ativa',
                'photos' => json_encode(['/art/' . $art . '.svg']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
