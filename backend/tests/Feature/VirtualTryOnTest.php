<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VirtualTryOnTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->cliente = $this->crearCliente('cliente@prueba.test');
    }

    public function test_cliente_puede_abrir_la_prueba_virtual_sin_exponer_claves(): void
    {
        config(['services.perfectcorp.api_key' => 'clave-privada-de-prueba']);

        $this->actingAs($this->cliente)
            ->get('/vista-previa')
            ->assertOk()
            ->assertSee('Tómate una foto o sube una')
            ->assertDontSee('clave-privada-de-prueba')
            ->assertSee('YouCam API');
    }

    public function test_la_pagina_informa_si_falta_configurar_la_api(): void
    {
        config(['services.perfectcorp.api_key' => null]);
        Http::preventStrayRequests();

        $this->actingAs($this->cliente)
            ->get('/vista-previa/plantillas')
            ->assertStatus(503)
            ->assertJsonPath('message', 'Falta configurar YouCam API en el servidor.');
    }

    public function test_cliente_puede_generar_y_consultar_una_prueba_de_color(): void
    {
        config(['services.perfectcorp.api_key' => 'test-api-key']);
        $this->fakePhotoUpload([
            'https://yce-api-01.makeupar.com/s2s/v2.0/task/hair-color' => Http::response([
                'status' => 200,
                'data' => ['task_id' => 'task-color-1234'],
            ]),
            'https://yce-api-01.makeupar.com/s2s/v2.0/task/hair-color/*' => Http::response([
                'status' => 200,
                'data' => [
                    'task_status' => 'success',
                    'results' => ['url' => 'https://results.example.test/hair-color.jpg'],
                ],
            ]),
        ]);

        $response = $this->actingAs($this->cliente)
            ->withHeader('Accept', 'application/json')
            ->post('/vista-previa/generar', [
                'photo' => UploadedFile::fake()->image('foto.jpg', 400, 400),
                'mode' => 'hair-color',
                'preset' => 'Burgundy',
                'consent' => '1',
            ]);

        $response->assertAccepted()
            ->assertJsonPath('task_id', 'task-color-1234');

        Http::assertSent(fn (ClientRequest $request) => str_ends_with($request->url(), '/s2s/v2.0/task/hair-color')
            && ($request->data()['preset'] ?? null) === 'Burgundy'
            && $request->hasHeader('Authorization', 'Bearer test-api-key'));

        $this->actingAs($this->cliente)
            ->get('/vista-previa/tareas/task-color-1234')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('result_url', 'https://results.example.test/hair-color.jpg');
    }

    public function test_prueba_de_corte_envia_la_plantilla_seleccionada(): void
    {
        config(['services.perfectcorp.api_key' => 'test-api-key']);
        $this->fakePhotoUpload([
            'https://yce-api-01.makeupar.com/s2s/v2.1/task/hair-transfer' => Http::response([
                'status' => 200,
                'data' => ['task_id' => 'task-hair-1234'],
            ]),
        ]);

        $this->actingAs($this->cliente)
            ->withHeader('Accept', 'application/json')
            ->post('/vista-previa/generar', [
                'photo' => UploadedFile::fake()->image('foto.jpg', 400, 400),
                'mode' => 'hair-style',
                'template_id' => 'template-1234',
                'consent' => '1',
            ])
            ->assertAccepted()
            ->assertJsonPath('task_id', 'task-hair-1234');

        Http::assertSent(fn (ClientRequest $request) => str_ends_with($request->url(), '/s2s/v2.1/task/hair-transfer')
            && ($request->data()['template_id'] ?? null) === 'template-1234'
            && ($request->data()['hair_color'] ?? null) === 'src');
    }

    public function test_prueba_de_maquillaje_envia_efectos_validos_al_proveedor(): void
    {
        config(['services.perfectcorp.api_key' => 'test-api-key']);
        $this->fakePhotoUpload([
            'https://yce-api-01.makeupar.com/s2s/v2.0/task/makeup-vto' => Http::response([
                'status' => 200,
                'data' => ['task_id' => 'task-makeup-1234'],
            ]),
        ]);

        $this->actingAs($this->cliente)
            ->withHeader('Accept', 'application/json')
            ->post('/vista-previa/generar', [
                'photo' => UploadedFile::fake()->image('foto.jpg', 400, 400),
                'mode' => 'makeup',
                'makeup_look' => 'natural',
                'consent' => '1',
            ])
            ->assertAccepted()
            ->assertJsonPath('task_id', 'task-makeup-1234');

        Http::assertSent(fn (ClientRequest $request) => str_ends_with($request->url(), '/s2s/v2.0/task/makeup-vto')
            && ($request->data()['version'] ?? null) === '1.0'
            && count($request->data()['effects'] ?? []) === 4);
    }

    public function test_no_envia_la_foto_sin_consentimiento(): void
    {
        Http::preventStrayRequests();

        $this->actingAs($this->cliente)
            ->withHeader('Accept', 'application/json')
            ->post('/vista-previa/generar', [
                'photo' => UploadedFile::fake()->image('foto.jpg', 400, 400),
                'mode' => 'hair-color',
                'preset' => 'Burgundy',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('consent');

        Http::assertNothingSent();
    }

    public function test_solo_el_cliente_que_inicio_la_tarea_puede_consultar_el_resultado(): void
    {
        config(['services.perfectcorp.api_key' => 'test-api-key']);
        $this->fakePhotoUpload([
            'https://yce-api-01.makeupar.com/s2s/v2.0/task/hair-color' => Http::response([
                'status' => 200,
                'data' => ['task_id' => 'task-private-1234'],
            ]),
        ]);

        $this->actingAs($this->cliente)
            ->withHeader('Accept', 'application/json')
            ->post('/vista-previa/generar', [
                'photo' => UploadedFile::fake()->image('foto.jpg', 400, 400),
                'mode' => 'hair-color',
                'preset' => 'Burgundy',
                'consent' => '1',
            ])
            ->assertAccepted();

        $otroCliente = $this->crearCliente('otro-cliente@prueba.test');

        $this->actingAs($otroCliente)
            ->get('/vista-previa/tareas/task-private-1234')
            ->assertNotFound();
    }

    private function fakePhotoUpload(array $extraResponses = []): void
    {
        Http::fake(array_merge([
            'https://yce-api-01.makeupar.com/s2s/v2.0/file' => Http::response([
                'status' => 200,
                'data' => [
                    'files' => [[
                        'file_id' => 'uploaded-file-id',
                        'requests' => [[
                            'method' => 'PUT',
                            'url' => 'https://yce-us.s3-accelerate.amazonaws.com/demo/upload.jpg',
                            'headers' => ['Content-Type' => 'image/jpg'],
                        ]],
                    ]],
                ],
            ]),
            'https://yce-us.s3-accelerate.amazonaws.com/*' => Http::response('', 200),
        ], $extraResponses));
    }

    private function crearCliente(string $email): Usuario
    {
        $usuario = Usuario::create([
            'rol_id' => Rol::where('nombre', 'Cliente')->value('rol_id'),
            'nombre' => 'Cliente',
            'apellido' => 'Prueba',
            'documento' => (string) random_int(10000000, 99999999),
            'email' => $email,
            'password' => 'Clave1234',
            'estado' => true,
        ]);

        Cliente::create(['usuario_id' => $usuario->usuario_id]);

        return $usuario;
    }
}
