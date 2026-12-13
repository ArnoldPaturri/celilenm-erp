<?php

namespace Webkul\Peru\Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Peru\Models\Ubigeo;

class UbigeoSeeder extends Seeder
{
    public function run(): void
    {
        // UBIGEOS PRINCIPALES DE LIMA (para pruebas iniciales)
        // TODO: cargar el catálogo completo de ~1,900 distritos del INEI
        $ubigeos = [
            ['code' => '150101', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Lima'],
            ['code' => '150132', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Miraflores'],
            ['code' => '150135', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Isidro'],
            ['code' => '150102', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Ancón'],
            ['code' => '150103', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Ate'],
            ['code' => '150104', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Barranco'],
            ['code' => '150105', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Breña'],
            ['code' => '150106', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Carabayllo'],
            ['code' => '150107', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Chaclacayo'],
            ['code' => '150108', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Chorrillos'],
            ['code' => '150109', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Cieneguilla'],
            ['code' => '150110', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Comas'],
            ['code' => '150111', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'El Agustino'],
            ['code' => '150112', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Independencia'],
            ['code' => '150113', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Jesús María'],
            ['code' => '150114', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'La Molina'],
            ['code' => '150115', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'La Victoria'],
            ['code' => '150116', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Lima (Cercado)'],
            ['code' => '150117', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Lince'],
            ['code' => '150118', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Los Olivos'],
            ['code' => '150119', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Lurigancho'],
            ['code' => '150120', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Lurín'],
            ['code' => '150121', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Magdalena del Mar'],
            ['code' => '150122', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Miraflores'],
            ['code' => '150123', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Pachacámac'],
            ['code' => '150124', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Pucusana'],
            ['code' => '150125', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Pueblo Libre'],
            ['code' => '150126', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Puente Piedra'],
            ['code' => '150127', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Punta Hermosa'],
            ['code' => '150128', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Punta Negra'],
            ['code' => '150129', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Rímac'],
            ['code' => '150130', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Bartolo'],
            ['code' => '150131', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Borja'],
            ['code' => '150132', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Isidro'],
            ['code' => '150133', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Juan de Lurigancho'],
            ['code' => '150134', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Juan de Miraflores'],
            ['code' => '150136', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Luis'],
            ['code' => '150137', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Martín de Porres'],
            ['code' => '150138', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'San Miguel'],
            ['code' => '150139', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Santa Anita'],
            ['code' => '150140', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Santa María del Mar'],
            ['code' => '150141', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Santa Rosa'],
            ['code' => '150142', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Santiago de Surco'],
            ['code' => '150143', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Surquillo'],
            ['code' => '150144', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Villa El Salvador'],
            ['code' => '150145', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Villa María del Triunfo'],
            // Otras regiones principales (ejemplos)
            ['code' => '140101', 'department' => 'Callao',    'province' => 'Callao',    'district' => 'Callao'],
            ['code' => '140102', 'department' => 'Callao',    'province' => 'Callao',    'district' => 'Bellavista'],
            ['code' => '140103', 'department' => 'Callao',    'province' => 'Callao',    'district' => 'Carmen de la Legua Reynoso'],
            ['code' => '140104', 'department' => 'Callao',    'province' => 'Callao',    'district' => 'La Perla'],
            ['code' => '140105', 'department' => 'Callao',    'province' => 'Callao',    'district' => 'La Punta'],
            ['code' => '140106', 'department' => 'Callao',    'province' => 'Callao',    'district' => 'Mi Perú'],
            ['code' => '140107', 'department' => 'Callao',    'province' => 'Callao',    'district' => 'Ventanilla'],
            ['code' => '010101', 'department' => 'Amazonas',  'province' => 'Chachapoyas', 'district' => 'Chachapoyas'],
            ['code' => '020101', 'department' => 'Áncash',    'province' => 'Huaraz',    'district' => 'Huaraz'],
            ['code' => '030101', 'department' => 'Apurímac',  'province' => 'Abancay',   'district' => 'Abancay'],
            ['code' => '040101', 'department' => 'Arequipa',  'province' => 'Arequipa',  'district' => 'Arequipa'],
            ['code' => '050101', 'department' => 'Ayacucho',  'province' => 'Huamanga',  'district' => 'Huamanga'],
            ['code' => '060101', 'department' => 'Cajamarca', 'province' => 'Cajamarca', 'district' => 'Cajamarca'],
            ['code' => '070101', 'department' => 'Callao',    'province' => 'Callao',    'district' => 'Bellavista'],
            ['code' => '080101', 'department' => 'Cusco',     'province' => 'Cusco',     'district' => 'Cusco'],
            ['code' => '090101', 'department' => 'Huancavelica', 'province' => 'Huancavelica', 'district' => 'Huancavelica'],
            ['code' => '100101', 'department' => 'Huánuco',   'province' => 'Huánuco',   'district' => 'Huánuco'],
            ['code' => '110101', 'department' => 'Ica',       'province' => 'Ica',       'district' => 'Ica'],
            ['code' => '120101', 'department' => 'Junín',     'province' => 'Huancayo',  'district' => 'Huancayo'],
            ['code' => '130101', 'department' => 'La Libertad', 'province' => 'Trujillo', 'district' => 'Trujillo'],
            ['code' => '140101', 'department' => 'Lambayeque', 'province' => 'Chiclayo',  'district' => 'Chiclayo'],
            ['code' => '150101', 'department' => 'Lima',      'province' => 'Lima',      'district' => 'Lima'],
            ['code' => '160101', 'department' => 'Loreto',    'province' => 'Maynas',    'district' => 'Iquitos'],
            ['code' => '170101', 'department' => 'Madre de Dios', 'province' => 'Tambopata', 'district' => 'Puerto Maldonado'],
            ['code' => '180101', 'department' => 'Moquegua',  'province' => 'Mariscal Nieto', 'district' => 'Moquegua'],
            ['code' => '190101', 'department' => 'Pasco',     'province' => 'Pasco',     'district' => 'Cerro de Pasco'],
            ['code' => '200101', 'department' => 'Piura',     'province' => 'Piura',     'district' => 'Piura'],
            ['code' => '210101', 'department' => 'Puno',      'province' => 'Puno',      'district' => 'Puno'],
            ['code' => '220101', 'department' => 'San Martín', 'province' => 'Moyobamba', 'district' => 'Moyobamba'],
            ['code' => '230101', 'department' => 'Tacna',     'province' => 'Tacna',     'district' => 'Tacna'],
            ['code' => '240101', 'department' => 'Tumbes',    'province' => 'Tumbes',    'district' => 'Tumbes'],
            ['code' => '250101', 'department' => 'Ucayali',   'province' => 'Coronel Portillo', 'district' => 'Pucallpa'],
        ];

        foreach ($ubigeos as $ubigeo) {
            Ubigeo::firstOrCreate(['code' => $ubigeo['code']], $ubigeo);
        }
    }
}
