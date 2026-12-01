<?php

namespace Tests\Feature;

use Database\Seeders\InventarioDemostracionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventarioDemostracionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_inventory_records_without_labels_or_duplicates(): void
    {
        $this->seed(InventarioDemostracionSeeder::class);
        $this->seed(InventarioDemostracionSeeder::class);

        $this->assertSame(
            3,
            DB::table('proveedor')->whereIn('registro_tributario', [
                'DEMO-SUP-001',
                'DEMO-SUP-002',
                'DEMO-SUP-003',
            ])->where('nombre', 'not like', '[DEMO] %')->count()
        );

        $this->assertSame(
            6,
            DB::table('producto')
                ->whereIn('nombre', [
                    'Esmalte semipermanente 15 ml',
                    'Base rubber 15 ml',
                    'Gel constructor Polygel 30 g',
                    'Removedor de esmalte 1 L',
                    'Lima 100/180 (paquete x10)',
                    'Guantes de nitrilo (caja x100)',
                ])
                ->whereNull('deleted_at')
                ->count()
        );

        $this->assertSame(
            12,
            DB::table('movimientoinventario')
                ->whereIn('motivo', ['Compra inicial de demostración', 'Consumo de demostración'])
                ->count()
        );

        $this->assertDatabaseHas('producto', [
            'nombre' => 'Esmalte semipermanente 15 ml',
            'cantidad' => 24,
            'precio' => 18000,
        ]);

        $this->assertDatabaseMissing('producto', [
            'nombre' => '[DEMO] Esmalte semipermanente 15 ml',
        ]);
    }
}
