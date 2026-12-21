<?php

namespace App\Services;

use App\Exceptions\YouCamApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class YouCamVirtualTryOnService
{
    private const API_URL = 'https://yce-api-01.makeupar.com';

    public function isConfigured(): bool
    {
        $apiKey = config('services.perfectcorp.api_key');

        return is_string($apiKey) && trim($apiKey) !== '';
    }

    public function hairTemplates(?string $startingToken = null): array
    {
        $query = ['page_size' => 20];

        if ($startingToken !== null) {
            $query['starting_token'] = $startingToken;
        }

        $data = $this->apiRequest('GET', '/s2s/v2.1/task/template/hair-transfer', $query)
            ->json('data');

        if (! is_array($data) || ! is_array($data['templates'] ?? null)) {
            throw new YouCamApiException('YouCam devolvió una lista de cortes no válida.');
        }

        $templates = [];

        foreach ($data['templates'] as $template) {
            if (! is_array($template) || ! is_string($template['id'] ?? null) || ! is_string($template['title'] ?? null)) {
                throw new YouCamApiException('YouCam devolvió una lista de cortes no válida.');
            }

            $templates[] = [
                'id' => $template['id'],
                'title' => $template['title'],
                'category' => is_string($template['category_name'] ?? null) ? $template['category_name'] : null,
                'thumbnail' => is_string($template['thumb'] ?? null) ? $template['thumb'] : null,
            ];
        }

        $nextToken = $data['next_token'] ?? null;
        if ($nextToken !== null && ! is_string($nextToken)) {
            throw new YouCamApiException('YouCam devolvió una lista de cortes no válida.');
        }

        return ['templates' => $templates, 'next_token' => $nextToken];
    }

    public function startTask(UploadedFile $photo, string $mode, array $options): string
    {
        $fileId = $this->uploadPhoto($photo);

        [$path, $payload] = match ($mode) {
            'hair-style' => [
                '/s2s/v2.1/task/hair-transfer',
                [
                    'src_file_id' => $fileId,
                    'template_id' => $options['template_id'],
                    'hair_color' => 'src',
                ],
            ],
            'hair-color' => [
                '/s2s/v2.0/task/hair-color',
                [
                    'src_file_id' => $fileId,
                    'preset' => $options['preset'],
                ],
            ],
            'makeup' => [
                '/s2s/v2.0/task/makeup-vto',
                [
                    'src_file_id' => $fileId,
                    'effects' => $this->makeupEffects($options['makeup_look']),
                    'version' => '1.0',
                ],
            ],
            default => throw new \InvalidArgumentException('El tipo de prueba virtual no es válido.'),
        };

        $taskId = $this->apiRequest('POST', $path, $payload)->json('data.task_id');

        if (! is_string($taskId) || $taskId === '') {
            throw new YouCamApiException('YouCam no devolvió el identificador de la tarea.');
        }

        return $taskId;
    }

    public function taskStatus(string $mode, string $taskId): array
    {
        $path = match ($mode) {
            'hair-style' => '/s2s/v2.1/task/hair-transfer/',
            'hair-color' => '/s2s/v2.0/task/hair-color/',
            'makeup' => '/s2s/v2.0/task/makeup-vto/',
            default => throw new \InvalidArgumentException('El tipo de prueba virtual no es válido.'),
        };

        $data = $this->apiRequest('GET', $path.rawurlencode($taskId))->json('data');
        $status = is_array($data) ? ($data['task_status'] ?? null) : null;

        if ($status === 'error') {
            $code = $data['error'] ?? $data['error_code'] ?? null;

            return [
                'status' => 'error',
                'message' => $this->messageForError(is_string($code) ? $code : null),
            ];
        }

        if (in_array($status, ['queued', 'processing', 'running', 'pending'], true)) {
            return ['status' => 'processing'];
        }

        if ($status !== 'success') {
            throw new YouCamApiException('YouCam devolvió un estado de tarea no válido.');
        }

        $results = $data['results'] ?? null;
        if (is_array($results) && isset($results[0]) && is_array($results[0])) {
            $results = $results[0];
        }

        $resultUrl = is_array($results)
            ? ($results['url'] ?? $results['download_url'] ?? null)
            : null;

        if (! is_string($resultUrl) || filter_var($resultUrl, FILTER_VALIDATE_URL) === false || parse_url($resultUrl, PHP_URL_SCHEME) !== 'https') {
            throw new YouCamApiException('YouCam completó la tarea, pero no devolvió una imagen válida.');
        }

        return ['status' => 'success', 'result_url' => $resultUrl];
    }

    private function uploadPhoto(UploadedFile $photo): string
    {
        $content = $this->apiRequest('POST', '/s2s/v2.0/file', [
            'files' => [[
                'content_type' => 'image/jpg',
                'file_name' => 'asha-'.Str::uuid().'.jpg',
                'file_size' => $photo->getSize(),
            ]],
        ])->json('data.files.0');

        if (! is_array($content) || ! is_string($content['file_id'] ?? null)) {
            throw new YouCamApiException('YouCam no aceptó la foto para procesarla.');
        }

        $upload = $content['requests'][0] ?? null;
        if (! is_array($upload) || ! is_string($upload['url'] ?? null) || strtoupper($upload['method'] ?? '') !== 'PUT') {
            throw new YouCamApiException('YouCam no proporcionó un destino válido para la foto.');
        }

        $url = $upload['url'];
        $host = parse_url($url, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! is_string($host) || ! str_ends_with($host, '.amazonaws.com')) {
            throw new YouCamApiException('YouCam no proporcionó un destino seguro para la foto.');
        }

        $headers = $upload['headers'] ?? [];
        if (! is_array($headers)) {
            throw new YouCamApiException('YouCam devolvió instrucciones de carga no válidas.');
        }

        try {
            $response = Http::withHeaders($headers)
                ->connectTimeout(10)
                ->timeout(30)
                ->withBody($photo->getContent(), 'image/jpg')
                ->send('PUT', $url);
        } catch (ConnectionException $exception) {
            throw new YouCamApiException('No fue posible enviar la foto a YouCam.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new YouCamApiException('YouCam no pudo recibir la foto.', $response->status());
        }

        return $content['file_id'];
    }

    private function apiRequest(string $method, string $path, array $data = []): Response
    {
        $apiKey = config('services.perfectcorp.api_key');
        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new YouCamApiException('Falta configurar la clave de YouCam API en el servidor.');
        }

        $request = Http::baseUrl(self::API_URL)
            ->acceptJson()
            ->withToken($apiKey)
            ->connectTimeout(10)
            ->timeout(30);

        try {
            $response = strtoupper($method) === 'GET'
                ? $request->get($path, $data)
                : $request->post($path, $data);
        } catch (ConnectionException $exception) {
            throw new YouCamApiException('No fue posible conectar con YouCam API.', previous: $exception);
        }

        if (! $response->successful()) {
            $code = $response->json('error_code');

            throw new YouCamApiException(
                $this->messageForError(is_string($code) ? $code : null),
                $response->status()
            );
        }

        return $response;
    }

    private function makeupEffects(string $look): array
    {
        $palette = match ($look) {
            'natural' => ['lip' => '#C76F72', 'eye' => '#9C7868', 'blush' => '#D98C8C'],
            'glam' => ['lip' => '#A61E45', 'eye' => '#5B3D55', 'blush' => '#C45C79'],
            default => throw new \InvalidArgumentException('El estilo de maquillaje no es válido.'),
        };

        return [
            ['category' => 'skin_smooth', 'skinSmoothStrength' => 0, 'skinSmoothColorIntensity' => 0],
            [
                'category' => 'eye_shadow',
                'pattern' => ['name' => '1color1'],
                'palettes' => [[
                    'color' => $palette['eye'],
                    'texture' => 'matte',
                    'colorIntensity' => 45,
                ]],
            ],
            [
                'category' => 'blush',
                'pattern' => ['name' => '1color1'],
                'palettes' => [[
                    'color' => $palette['blush'],
                    'texture' => 'matte',
                    'colorIntensity' => 40,
                ]],
            ],
            [
                'category' => 'lip_color',
                'shape' => ['name' => 'original'],
                'style' => ['type' => 'full'],
                'palettes' => [[
                    'color' => $palette['lip'],
                    'texture' => 'matte',
                    'colorIntensity' => 70,
                ]],
            ],
        ];
    }

    private function messageForError(?string $code): string
    {
        return match ($code) {
            'InvalidApiKey', 'InvalidAccessToken', 'InactiveApiKey', 'ExpiredApiKey' => 'La clave de YouCam API no es válida o está vencida.',
            'CreditInsufficiency' => 'La cuenta de YouCam API no tiene créditos disponibles para generar esta prueba.',
            'error_no_face', 'error_face_position_invalid', 'error_face_position_too_small' => 'No se detectó bien el rostro. Prueba con una foto frontal, clara y con el rostro visible.',
            'error_pose', 'error_face_pose', 'error_large_face_angle', 'error_face_angle_invalid' => 'La foto debe mostrar el rostro de frente y sin inclinación pronunciada.',
            'error_no_shoulder' => 'Para probar este corte, usa una foto donde también se vean los hombros.',
            'error_hair_too_short' => 'No se pudo aplicar ese estilo al cabello de la foto.',
            'error_below_min_image_size', 'error_exceed_max_image_size', 'error_exceed_max_filesize', 'exceed_max_filesize' => 'La foto no cumple con el tamaño admitido por el proveedor.',
            default => 'No se pudo generar la prueba. Revisa la foto e inténtalo de nuevo.',
        };
    }
}
