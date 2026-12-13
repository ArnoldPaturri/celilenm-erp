<?php

namespace Webkul\Protectores\Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Product\Enums\AttributeType;
use Webkul\Product\Models\Attribute;
use Webkul\Product\Models\AttributeOption;

class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        $definiciones = [
            'Cobertura'         => ['Trasero', '360'],
            'Número de piezas'  => ['1 pieza', '2 piezas'],
            'Diseño'            => ['Color entero', 'Con diseño'],
            'Transparencia'     => ['Sí', 'No'],
        ];

        foreach ($definiciones as $nombre => $opciones) {
            $atributo = Attribute::firstOrCreate(
                ['name' => $nombre],
                ['type' => AttributeType::SELECT]
            );

            foreach ($opciones as $opcion) {
                AttributeOption::firstOrCreate([
                    'attribute_id' => $atributo->id,
                    'name'         => $opcion,
                ]);
            }
        }
    }
}
