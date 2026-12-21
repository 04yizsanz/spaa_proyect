<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\YouCamApiException;
use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Services\YouCamVirtualTryOnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class VirtualTryOnWebController extends Controller
{
    public function __construct(private readonly YouCamVirtualTryOnService $youCam) {}

    public function index(Request $request)
    {
        $this->cliente($request);

        return view('client.preview', [
            'apiConfigurada' => $this->youCam->isConfigured(),
        ]);
    }

    public function plantillas(Request $request)
    {
        $this->cliente($request);
        $data = $request->validate(['starting_token' => ['nullable', 'string', 'max:128']]);

        if (! $this->youCam->isConfigured()) {
            return response()->json(['message' => 'Falta configurar YouCam API en el servidor.'], 503);
        }

        $token = $data['starting_token'] ?? null;
        $cacheKey = 'youcam:hair-templates:'.hash('sha256', $token ?? 'first-page');

        try {
            $page = Cache::remember($cacheKey, now()->addHour(), fn () => $this->youCam->hairTemplates($token));
        } catch (YouCamApiException $exception) {
            Log::warning('YouCam template request failed.', ['provider_status' => $exception->providerStatus]);

            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json($page);
    }

    public function generar(Request $request)
    {
        $this->cliente($request);

        $modo = $request->input('mode');
        $dimensiones = $modo === 'hair-style'
            ? 'dimensions:min_width=320,min_height=320,max_width=1024,max_height=1024'
            : 'dimensions:min_width=320,min_height=320,max_width=1920,max_height=1080';

        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg', 'mimetypes:image/jpeg', 'max:10240', $dimensiones],
            'mode' => ['required', Rule::in(['hair-style', 'hair-color', 'makeup'])],
            'template_id' => ['nullable', 'required_if:mode,hair-style', 'string', 'max:100'],
            'preset' => ['nullable', 'required_if:mode,hair-color', Rule::in([
                'Jet Black', 'Chocolate Brown', 'Honey Blonde', 'Platinum Blonde', 'Ash Gray',
                'Rose Gold', 'Burgundy', 'Copper Red', 'Lavender', 'Teal Blue',
            ])],
            'makeup_look' => ['nullable', 'required_if:mode,makeup', Rule::in(['natural', 'glam'])],
            'consent' => ['accepted'],
        ]);

        if (! $this->youCam->isConfigured()) {
            return response()->json(['message' => 'Falta configurar YouCam API en el servidor.'], 503);
        }

        try {
            $taskId = $this->youCam->startTask($data['photo'], $data['mode'], $data);
        } catch (YouCamApiException $exception) {
            Log::warning('YouCam try-on task request failed.', ['provider_status' => $exception->providerStatus]);

            return response()->json(['message' => $exception->getMessage()], 502);
        }

        Cache::put($this->taskCacheKey($request, $taskId), $data['mode'], now()->addMinutes(30));

        return response()->json(['task_id' => $taskId, 'status' => 'processing'], 202);
    }

    public function estado(Request $request, string $taskId)
    {
        $this->cliente($request);

        if (preg_match('/^[A-Za-z0-9_+=.-]{1,256}$/', $taskId) !== 1) {
            abort(404);
        }

        $modo = Cache::get($this->taskCacheKey($request, $taskId));
        abort_unless(is_string($modo), 404);

        if (! $this->youCam->isConfigured()) {
            return response()->json(['message' => 'Falta configurar YouCam API en el servidor.'], 503);
        }

        try {
            return response()->json($this->youCam->taskStatus($modo, $taskId));
        } catch (YouCamApiException $exception) {
            Log::warning('YouCam task status request failed.', ['provider_status' => $exception->providerStatus]);

            return response()->json(['message' => $exception->getMessage()], 502);
        }
    }

    private function cliente(Request $request): Cliente
    {
        abort_unless($request->user()->esCliente() && $request->user()->cliente, 403);

        return $request->user()->cliente;
    }

    private function taskCacheKey(Request $request, string $taskId): string
    {
        return 'youcam:task:'.$request->user()->getAuthIdentifier().':'.$taskId;
    }
}
