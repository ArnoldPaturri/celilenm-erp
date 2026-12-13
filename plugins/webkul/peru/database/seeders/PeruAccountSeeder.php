<?php

namespace Webkul\Peru\Database\Seeders;

use Illuminate\Database\Seeder;
use Webkul\Account\Enums\AccountType;
use Webkul\Account\Models\Account;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Currency;

class PeruAccountSeeder extends Seeder
{
    public function run(): void
    {
        $pen = Currency::firstOrCreate(
            ['name' => 'PEN'],
            [
                'symbol'        => 'S/',
                'iso_numeric'   => 604,
                'decimal_places'=> 2,
                'full_name'     => 'Sol peruano',
                'rounding'      => 0.01,
                'active'        => true,
            ]
        );

        $company = Company::first();
        if ($company) {
            $company->update(['currency_id' => $pen->id]);
        }

        $cuentas = [
            // ==================== CLASE 1: ACTIVO ====================
            ['code' => '1',   'name' => 'ACTIVO',                                      'type' => AccountType::ASSET_CURRENT],
            ['code' => '11',  'name' => 'ACTIVO CORRIENTE',                            'type' => AccountType::ASSET_CURRENT],
            ['code' => '1101', 'name' => 'CAJA',                                        'type' => AccountType::ASSET_CASH],
            ['code' => '1102', 'name' => 'BANCOS',                                      'type' => AccountType::ASSET_CASH],
            ['code' => '1103', 'name' => 'DÍNERO EN TRÁNSITO',                          'type' => AccountType::ASSET_CURRENT],
            ['code' => '111', 'name' => 'INVERSIONES TEMPORALES',                      'type' => AccountType::ASSET_CURRENT],
            ['code' => '112', 'name' => 'CLIENTES',                                    'type' => AccountType::ASSET_RECEIVABLE],
            ['code' => '1121', 'name' => 'CLIENTES NACIONALES',                         'type' => AccountType::ASSET_RECEIVABLE],
            ['code' => '113', 'name' => 'DOCUMENTOS POR COBRAR',                       'type' => AccountType::ASSET_RECEIVABLE],
            ['code' => '114', 'name' => 'DOCUMENTOS POR COBRAR A CORTO PLAZO',         'type' => AccountType::ASSET_RECEIVABLE],
            ['code' => '115', 'name' => 'CONTRIBUCIONES POR COBRAR',                   'type' => AccountType::ASSET_CURRENT],
            ['code' => '116', 'name' => 'ANTICIPOS A PROVEEDORES',                     'type' => AccountType::ASSET_PREPAYMENTS],
            ['code' => '117', 'name' => 'ANTICIPOS A CLIENTES',                        'type' => AccountType::LIABILITY_CURRENT],
            ['code' => '118', 'name' => 'OTROS DEUDORES DIVERSOS',                     'type' => AccountType::ASSET_CURRENT],
            ['code' => '119', 'name' => 'CUENTAS POR COBRAR A TRABAJADORES',           'type' => AccountType::ASSET_CURRENT],
            ['code' => '12',  'name' => 'ACTIVO NO CORRIENTE',                         'type' => AccountType::ASSET_NON_CURRENT],
            ['code' => '1201', 'name' => 'INVENTARIO DE MERCANCÍAS',                    'type' => AccountType::ASSET_CURRENT],
            ['code' => '1202', 'name' => 'INVENTARIO DE PRODUCTOS TERMINADOS',          'type' => AccountType::ASSET_CURRENT],
            ['code' => '13',  'name' => 'ACTIVOS INTANGIBLES',                         'type' => AccountType::ASSET_NON_CURRENT],
            ['code' => '1301', 'name' => 'SOFTWARE',                                    'type' => AccountType::ASSET_NON_CURRENT],
            ['code' => '14',  'name' => 'ACTIVOS FIJOS',                               'type' => AccountType::ASSET_FIXED],
            ['code' => '1401', 'name' => 'TERRENOS',                                    'type' => AccountType::ASSET_FIXED],
            ['code' => '1402', 'name' => 'EDIFICACIONES',                               'type' => AccountType::ASSET_FIXED],
            ['code' => '1403', 'name' => 'MAQUINARIA Y EQUIPO',                         'type' => AccountType::ASSET_FIXED],
            ['code' => '1404', 'name' => 'MOBILIARIO Y ENSERES',                        'type' => AccountType::ASSET_FIXED],
            ['code' => '1405', 'name' => 'EQUIPO DE COMPUTACIÓN',                       'type' => AccountType::ASSET_FIXED],
            ['code' => '1406', 'name' => 'VEHÍCULOS',                                   'type' => AccountType::ASSET_FIXED],

            // ==================== CLASE 2: PASIVO ====================
            ['code' => '2',   'name' => 'PASIVO',                                      'type' => AccountType::LIABILITY_CURRENT],
            ['code' => '21',  'name' => 'PASIVO CORRIENTE',                            'type' => AccountType::LIABILITY_CURRENT],
            ['code' => '2101', 'name' => 'PROVEEDORES',                                 'type' => AccountType::LIABILITY_PAYABLE],
            ['code' => '2102', 'name' => 'DOCUMENTOS POR PAGAR',                        'type' => AccountType::LIABILITY_PAYABLE],
            ['code' => '2103', 'name' => 'ANTICIPOS DE CLIENTES',                       'type' => AccountType::LIABILITY_CURRENT],
            ['code' => '2104', 'name' => 'SUELDOS POR PAGAR',                           'type' => AccountType::LIABILITY_CURRENT],
            ['code' => '2105', 'name' => 'IGV PERCEBIDO POR PAGAR',                     'type' => AccountType::LIABILITY_CURRENT],
            ['code' => '2106', 'name' => 'OTROS IMPUESTOS POR PAGAR',                   'type' => AccountType::LIABILITY_CURRENT],
            ['code' => '2107', 'name' => 'OTRAS CUENTAS POR PAGAR',                     'type' => AccountType::LIABILITY_CURRENT],
            ['code' => '22',  'name' => 'PASIVO NO CORRIENTE',                         'type' => AccountType::LIABILITY_NON_CURRENT],
            ['code' => '2201', 'name' => 'DOCUMENTOS POR PAGAR A LARGO PLAZO',          'type' => AccountType::LIABILITY_NON_CURRENT],
            ['code' => '2202', 'name' => 'PRÉSTAMOS BANCARIOS A LARGO PLAZO',           'type' => AccountType::LIABILITY_NON_CURRENT],

            // ==================== CLASE 3: PATRIMONIO ====================
            ['code' => '3',   'name' => 'PATRIMONIO / CAPITAL',                        'type' => AccountType::EQUITY],
            ['code' => '31',  'name' => 'CAPITAL SOCIAL',                              'type' => AccountType::EQUITY],
            ['code' => '3101', 'name' => 'APORTES DE LOS SOCIOS',                       'type' => AccountType::EQUITY],
            ['code' => '32',  'name' => 'RESERVAS',                                    'type' => AccountType::EQUITY],
            ['code' => '3201', 'name' => 'RESERVA LEGAL',                               'type' => AccountType::EQUITY],
            ['code' => '33',  'name' => 'RESULTADOS DEL EJERCICIO',                    'type' => AccountType::EQUITY],
            ['code' => '3301', 'name' => 'UTILIDAD DEL EJERCICIO',                      'type' => AccountType::EQUITY],
            ['code' => '3302', 'name' => 'PÉRDIDA DEL EJERCICIO',                       'type' => AccountType::EQUITY],
            ['code' => '34',  'name' => 'RESULTADOS ACUMULADOS',                       'type' => AccountType::EQUITY],
            ['code' => '3401', 'name' => 'UTILIDADES RETAINADAS',                       'type' => AccountType::EQUITY],

            // ==================== CLASE 4: COSTOS ====================
            ['code' => '4',   'name' => 'COSTOS DE VENTAS',                            'type' => AccountType::EXPENSE_DIRECT_COST],
            ['code' => '41',  'name' => 'COSTO DE VENTAS DE MERCANCÍAS',               'type' => AccountType::EXPENSE_DIRECT_COST],
            ['code' => '4101', 'name' => 'COSTO DE VENTAS DE PRODUCTOS',                'type' => AccountType::EXPENSE_DIRECT_COST],
            ['code' => '42',  'name' => 'COSTOS DE PRODUCCIÓN',                        'type' => AccountType::EXPENSE_DIRECT_COST],
            ['code' => '4201', 'name' => 'MATERIAS PRIMAS',                            'type' => AccountType::EXPENSE_DIRECT_COST],
            ['code' => '4202', 'name' => 'MANO DE OBRA DIRECTA',                        'type' => AccountType::EXPENSE_DIRECT_COST],
            ['code' => '4203', 'name' => 'GASTOS INDUSTRIALES INDIRECTOS',              'type' => AccountType::EXPENSE_DIRECT_COST],

            // ==================== CLASE 5: GASTOS ====================
            ['code' => '5',   'name' => 'GASTOS',                                      'type' => AccountType::EXPENSE],
            ['code' => '51',  'name' => 'GASTOS DE VENTAS',                            'type' => AccountType::EXPENSE],
            ['code' => '5101', 'name' => 'GASTOS DE PUBLICIDAD',                        'type' => AccountType::EXPENSE],
            ['code' => '5102', 'name' => 'GASTOS DE TRANSPORTE DE VENTAS',              'type' => AccountType::EXPENSE],
            ['code' => '52',  'name' => 'GASTOS ADMINISTRATIVOS',                      'type' => AccountType::EXPENSE],
            ['code' => '5201', 'name' => 'ALQUILERES',                                  'type' => AccountType::EXPENSE],
            ['code' => '5202', 'name' => 'SERVICIOS PÚBLICOS',                          'type' => AccountType::EXPENSE],
            ['code' => '5203', 'name' => 'TELEFONÍA E INTERNET',                        'type' => AccountType::EXPENSE],
            ['code' => '5204', 'name' => 'IMPRESOS Y PAPELERÍA',                        'type' => AccountType::EXPENSE],
            ['code' => '5205', 'name' => 'MANTENIMIENTO Y REPARACIONES',                'type' => AccountType::EXPENSE],
            ['code' => '5206', 'name' => 'SEGUROS',                                     'type' => AccountType::EXPENSE],
            ['code' => '5207', 'name' => 'GASTOS BANCARIOS',                            'type' => AccountType::EXPENSE],
            ['code' => '5208', 'name' => 'DEPRECIACIÓN',                                'type' => AccountType::EXPENSE_DEPRECIATION],
            ['code' => '5209', 'name' => 'OTROS GASTOS ADMINISTRATIVOS',                'type' => AccountType::EXPENSE],
            ['code' => '53',  'name' => 'GASTOS FINANCIEROS',                          'type' => AccountType::EXPENSE],
            ['code' => '5301', 'name' => 'INTERESES BANCARIOS',                         'type' => AccountType::EXPENSE],
            ['code' => '54',  'name' => 'OTROS GASTOS',                                'type' => AccountType::EXPENSE],
            ['code' => '5401', 'name' => 'DONATIVOS',                                   'type' => AccountType::EXPENSE],
            ['code' => '5402', 'name' => 'MULTAS Y SANCIONES',                          'type' => AccountType::EXPENSE],

            // ==================== CLASE 6: INGRESOS ====================
            ['code' => '6',   'name' => 'INGRESOS',                                    'type' => AccountType::INCOME],
            ['code' => '61',  'name' => 'VENTAS',                                      'type' => AccountType::INCOME],
            ['code' => '6101', 'name' => 'VENTAS DE MERCANCÍAS',                        'type' => AccountType::INCOME],
            ['code' => '6102', 'name' => 'VENTAS DE PRODUCTOS',                         'type' => AccountType::INCOME],
            ['code' => '6103', 'name' => 'DEVOLUCIONES SOBRE VENTAS',                   'type' => AccountType::INCOME],
            ['code' => '62',  'name' => 'INGRESOS FINANCIEROS',                        'type' => AccountType::INCOME],
            ['code' => '6201', 'name' => 'INTERESES GANADOS',                           'type' => AccountType::INCOME],
            ['code' => '63',  'name' => 'OTROS INGRESOS',                              'type' => AccountType::INCOME],
            ['code' => '6301', 'name' => 'RENTAS RECIBIDAS',                            'type' => AccountType::INCOME],
            ['code' => '6302', 'name' => 'DONATIVOS RECIBIDOS',                         'type' => AccountType::INCOME],
        ];

        foreach ($cuentas as $cuenta) {
            Account::updateOrCreate(
                ['code' => $cuenta['code']],
                [
                    'name'        => $cuenta['name'],
                    'account_type'=> $cuenta['type'],
                    'currency_id' => $pen->id,
                ]
            );
        }
    }
}
