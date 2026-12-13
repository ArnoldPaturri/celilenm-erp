<?php

namespace Webkul\Protectores\Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Protectores\Models\Material;

class MaterialSeeder extends Seeder
{
    public function run(): void
    {
        $materiales = [
            'Goma',
            'Silicón',
            'TPU',
            'Policarbonato',
            'Vidrio',
            'Vidrio templado',
            'Film PET',
        ];

        foreach ($materiales as $nombre) {
            Material::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
