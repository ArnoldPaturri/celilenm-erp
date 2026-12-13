<?php

namespace Webkul\Protectores\Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Protectores\Models\Adicional;

class AdicionalSeeder extends Seeder
{
    public function run(): void
    {
        $adicionales = [
            'Mica de vidrio',
            'MagSafe',
            'Cadena',
            'Protector de cámara',
            'PopSocket',
            'Anillo',
        ];

        foreach ($adicionales as $nombre) {
            Adicional::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
