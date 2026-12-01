<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventarioDemostracionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $nombresProductos = [
            'Shampoo Profesional',
            'Acondicionador Profesional',
            'Esmalte Profesional',
            'Mascarilla Capilar',
            'Esmalte semipermanente 15 ml',
            'Base rubber 15 ml',
            'Gel constructor Polygel 30 g',
            'Removedor de esmalte 1 L',
            'Lima 100/180 (paquete x10)',
            'Guantes de nitrilo (caja x100)',
        ];

        foreach ($nombresProductos as $nombre) {
            DB::table('producto')
                ->where('nombre', '[DEMO] '.$nombre)
                ->update(['nombre' => $nombre, 'updated_at' => $now]);
        }

        $productoIds = DB::table('producto')
            ->whereIn('nombre', $nombresProductos)
            ->pluck('producto_id');

        $movimientosEtiquetados = DB::table('movimientoinventario')
            ->whereIn('producto_id', $productoIds)
            ->where('motivo', 'like', '[DEMO] %')
            ->get(['movimiento_id', 'motivo']);

        foreach ($movimientosEtiquetados as $movimiento) {
            DB::table('movimientoinventario')
                ->where('movimiento_id', $movimiento->movimiento_id)
                ->update([
                    'motivo' => substr($movimiento->motivo, strlen('[DEMO] ')),
                    'updated_at' => $now,
                ]);
        }

        $proveedores = [
            [
                'nombre' => 'Distribuciones Belleza S.A.S.',
                'contacto' => 'Contacto ficticio de demostración',
                'registro_tributario' => 'DEMO-SUP-001',
                'legacy_nit' => '900100100-1',
            ],
            [
                'nombre' => 'Productos Profesionales S.A.S.',
                'contacto' => 'Contacto ficticio de demostración',
                'registro_tributario' => 'DEMO-SUP-002',
                'legacy_nit' => '900200200-2',
            ],
            [
                'nombre' => 'Suministros de Manicure Bogotá S.A.S.',
                'contacto' => 'Contacto ficticio de demostración',
                'registro_tributario' => 'DEMO-SUP-003',
            ],
        ];

        $proveedorIds = [];

        foreach ($proveedores as $proveedor) {
            $existente = DB::table('proveedor')
                ->where('registro_tributario', $proveedor['registro_tributario'])
                ->first(['proveedor_id']);

            if (! $existente && isset($proveedor['legacy_nit'])) {
                $existente = DB::table('proveedor')
                    ->where('registro_tributario', $proveedor['legacy_nit'])
                    ->first(['proveedor_id']);
            }

            $datosProveedor = [
                'nombre' => $proveedor['nombre'],
                'contacto' => $proveedor['contacto'],
                'email' => null,
                'registro_tributario' => $proveedor['registro_tributario'],
                'updated_at' => $now,
            ];

            if ($existente) {
                DB::table('proveedor')
                    ->where('proveedor_id', $existente->proveedor_id)
                    ->update($datosProveedor);
                $proveedorIds[$proveedor['registro_tributario']] = $existente->proveedor_id;
            } else {
                $proveedorIds[$proveedor['registro_tributario']] = DB::table('proveedor')
                    ->insertGetId($datosProveedor + ['created_at' => $now]);
            }
        }

        $productos = [
            ['Esmalte semipermanente 15 ml', 24, 18000, 'DEMO-SUP-003', 6],
            ['Base rubber 15 ml', 8, 25000, 'DEMO-SUP-003', 2],
            ['Gel constructor Polygel 30 g', 6, 35000, 'DEMO-SUP-003', 2],
            ['Removedor de esmalte 1 L', 12, 18000, 'DEMO-SUP-002', 4],
            ['Lima 100/180 (paquete x10)', 20, 12000, 'DEMO-SUP-003', 5],
            ['Guantes de nitrilo (caja x100)', 5, 28000, 'DEMO-SUP-001', 5],
        ];

        foreach ($productos as [$nombre, $existencias, $costoUnitario, $nitProveedor, $salidas]) {
            $producto = DB::table('producto')
                ->where('nombre', $nombre)
                ->first(['producto_id']);

            $datosProducto = [
                'cantidad' => $existencias,
                'precio' => $costoUnitario,
                'fecha_registro' => $now->toDateString(),
                'proveedor_id' => $proveedorIds[$nitProveedor],
                'deleted_at' => null,
                'updated_at' => $now,
            ];

            if ($producto) {
                DB::table('producto')
                    ->where('producto_id', $producto->producto_id)
                    ->update($datosProducto);
                $productoId = $producto->producto_id;
            } else {
                $productoId = DB::table('producto')->insertGetId($datosProducto + [
                    'nombre' => $nombre,
                    'created_at' => $now,
                ]);
            }

            DB::table('movimientoinventario')->updateOrInsert(
                [
                    'producto_id' => $productoId,
                    'tipo' => 'entrada',
                        'motivo' => 'Compra inicial de demostración',
                ],
                [
                    'cantidad' => $existencias + $salidas,
                    'fecha_hora' => $now->copy()->subDays(30),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            DB::table('movimientoinventario')->updateOrInsert(
                [
                    'producto_id' => $productoId,
                    'tipo' => 'salida',
                        'motivo' => 'Consumo de demostración',
                ],
                [
                    'cantidad' => $salidas,
                    'fecha_hora' => $now->copy()->subDays(5),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
