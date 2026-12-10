<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventoRequest;
use App\Http\Requests\UpdateEventoRequest;
use App\Http\Resources\EventoResource;
use App\Models\Evento;
use App\Services\EventoImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Throwable;

class EventoController extends Controller
{
    public function __construct(private readonly EventoImageService $images) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $eventos = Evento::query()
            ->with(['colonia', 'categorias' => fn ($query) => $query->where('activo', true)])
            ->where('activo', true)
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->trim().'%';
                $query->where(function ($query) use ($search) {
                    $query->where('titulo', 'like', $search)
                        ->orWhere('subtitulo', 'like', $search)
                        ->orWhere('descripcion', 'like', $search)
                        ->orWhere('recinto', 'like', $search);
                });
            })
            ->when($request->filled('categoria'), fn ($query) => $query
                ->whereHas('categorias', fn ($categorias) => $categorias
                    ->whereKey($request->integer('categoria'))
                    ->where('activo', true)))
            ->when($request->filled('fecha_desde'), fn ($query) => $query
                ->whereDate('fecha_inicio', '>=', $request->date('fecha_desde')))
            ->latest('fecha_inicio')
            ->paginate((int) min(max($request->integer('per_page', 15), 1), 100));

        return EventoResource::collection($eventos);
    }

    public function store(StoreEventoRequest $request): JsonResponse
    {
        $data = $request->safe()->except(['categorias', 'imagen']);
        $categorias = $request->validated('categorias');
        $imagePath = $request->hasFile('imagen')
            ? $this->images->store($request->file('imagen'))
            : null;

        try {
            $evento = DB::transaction(function () use ($data, $categorias, $imagePath, $request) {
                $evento = Evento::query()->create(array_merge($data, [
                    'img_url' => $imagePath,
                    'id_usuario_creador' => $request->user('api')->id,
                ]));
                $evento->categorias()->sync($categorias);

                return $evento;
            });
        } catch (Throwable $exception) {
            $this->images->delete($imagePath);
            throw $exception;
        }

        return (new EventoResource($evento->load(['colonia', 'categorias'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $evento): EventoResource
    {
        return new EventoResource(
            Evento::query()
                ->with(['colonia', 'categorias' => fn ($query) => $query->where('activo', true)])
                ->where('activo', true)
                ->findOrFail($evento),
        );
    }

    public function update(UpdateEventoRequest $request, int $evento): EventoResource
    {
        $model = Evento::query()->where('activo', true)->findOrFail($evento);
        $data = $request->safe()->except(['categorias', 'imagen', 'remove_image']);
        $oldImagePath = $model->img_url;
        $newImagePath = $request->hasFile('imagen')
            ? $this->images->store($request->file('imagen'))
            : null;

        if ($newImagePath) {
            $data['img_url'] = $newImagePath;
        } elseif ($request->boolean('remove_image')) {
            $data['img_url'] = null;
        }

        $data['id_usuario_editor'] = $request->user('api')->id;

        try {
            DB::transaction(function () use ($model, $data, $request) {
                $model->update($data);

                if ($request->has('categorias')) {
                    $model->categorias()->sync($request->validated('categorias'));
                }
            });
        } catch (Throwable $exception) {
            $this->images->delete($newImagePath);
            throw $exception;
        }

        if ($newImagePath || $request->boolean('remove_image')) {
            $this->images->delete($oldImagePath);
        }

        return new EventoResource(
            $model->refresh()->load(['colonia', 'categorias' => fn ($query) => $query->where('activo', true)]),
        );
    }

    public function destroy(Request $request, int $evento): JsonResponse
    {
        $model = Evento::query()->where('activo', true)->findOrFail($evento);
        $oldImagePath = $model->img_url;

        $model->update([
            'activo' => false,
            'img_url' => null,
            'id_usuario_editor' => $request->user('api')->id,
        ]);
        $this->images->delete($oldImagePath);

        return response()->json(status: 204);
    }
}
