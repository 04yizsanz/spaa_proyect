<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiciosManicuristaSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $servicios = [
            [
                'Manicure semipermanente',
                65,
                55000,
                'Precio de referencia publicado en Bogotá por Sala de Belleza Gustavo Mora en Fresha; consultado el 1 de diciembre de 2026.',
            ],
            [
                'Manicure Rubber semipermanente',
                120,
                70000,
                'Precio de referencia publicado en Bogotá por The Romez Nails en Fresha; consultado el 1 de diciembre de 2026.',
            ],
            [
                'Manicure Polygel',
                150,
                100000,
                'Precio de referencia publicado en Bogotá por Londoño Barbería y Peluquería en Fresha; consultado el 1 de diciembre de 2026.',
            ],
            [
                'Retiro de semipermanente',
                20,
                15000,
                'Precio de referencia publicado en Bogotá por Londoño Barbería y Peluquería en Fresha; consultado el 1 de diciembre de 2026.',
            ],
        ];

        foreach ($servicios as [$nombre, $duracion, $precio, $descripcion]) {
            $existente = DB::table('servicios')
                ->where('nombre', $nombre)
                ->first(['servicio_id']);

            $datos = [
                'duracion_min' => $duracion,
                'precio' => $precio,
                'descripcion' => $descripcion,
                'activo' => true,
                'deleted_at' => null,
                'updated_at' => $now,
            ];

            if ($existente) {
                DB::table('servicios')
                    ->where('servicio_id', $existente->servicio_id)
                    ->update($datos);
                continue;
            }

            DB::table('servicios')->insert($datos + [
                'nombre' => $nombre,
                'created_at' => $now,
            ]);
        }
    }
}
