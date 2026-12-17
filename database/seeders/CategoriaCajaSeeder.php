<?php

namespace Database\Seeders;

use App\Models\CategoriaCaja;
use Illuminate\Database\Seeder;

class CategoriaCajaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categorias = [
            // Categorías de Ingreso
            [
                'nombre' => 'Extra General',
                'tipo' => CategoriaCaja::TIPO_INGRESO,
                'descripcion' => 'Ingresos extraordinarios varios en caja.',
            ],
            [
                'nombre' => 'Certificados Médicos',
                'tipo' => CategoriaCaja::TIPO_INGRESO,
                'descripcion' => 'Cobros por emisión de certificados e informes médicos.',
            ],
            [
                'nombre' => 'Fotocopias / Trámites',
                'tipo' => CategoriaCaja::TIPO_INGRESO,
                'descripcion' => 'Ingresos por fotocopias, legalizaciones y trámites administrativos.',
            ],
            [
                'nombre' => 'Donación',
                'tipo' => CategoriaCaja::TIPO_INGRESO,
                'descripcion' => 'Aportes o donaciones recibidas en caja.',
            ],
            [
                'nombre' => 'Otro Ingreso',
                'tipo' => CategoriaCaja::TIPO_INGRESO,
                'descripcion' => 'Otros conceptos de ingreso extraordinario.',
            ],

            // Categorías de Salida
            [
                'nombre' => 'Gasto Operativo',
                'tipo' => CategoriaCaja::TIPO_SALIDA,
                'descripcion' => 'Gastos corrientes de operación diaria del centro.',
            ],
            [
                'nombre' => 'Servicio Básico',
                'tipo' => CategoriaCaja::TIPO_SALIDA,
                'descripcion' => 'Pagos de agua, electricidad, gas, internet o telefonía.',
            ],
            [
                'nombre' => 'Insumos de Limpieza/Aseo',
                'tipo' => CategoriaCaja::TIPO_SALIDA,
                'descripcion' => 'Compra de materiales de limpieza, desinfección y aseo.',
            ],
            [
                'nombre' => 'Transporte / Encomienda',
                'tipo' => CategoriaCaja::TIPO_SALIDA,
                'descripcion' => 'Gastos de movilidad, pasajes, mensajería y encomiendas.',
            ],
            [
                'nombre' => 'Adelanto / Sueldo',
                'tipo' => CategoriaCaja::TIPO_SALIDA,
                'descripcion' => 'Pagos o adelantos de haberes al personal.',
            ],
            [
                'nombre' => 'Honorario Médico',
                'tipo' => CategoriaCaja::TIPO_SALIDA,
                'descripcion' => 'Pagos de honorarios a médicos y especialistas.',
            ],
            [
                'nombre' => 'Otro Gasto',
                'tipo' => CategoriaCaja::TIPO_SALIDA,
                'descripcion' => 'Otros egresos extraordinarios de caja.',
            ],
        ];

        foreach ($categorias as $categoria) {
            CategoriaCaja::withTrashed()->firstOrCreate(
                [
                    'nombre' => $categoria['nombre'],
                    'tipo' => $categoria['tipo'],
                ],
                [
                    'descripcion' => $categoria['descripcion'],
                    'estado' => true,
                ]
            );
        }
    }
}
