<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoriaRequest;
use App\Http\Requests\UpdateCategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoriaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $categorias = Categoria::query()
            ->where('activo', true)
            ->when($request->filled('search'), fn ($query) => $query
                ->where('categoria', 'like', '%'.$request->string('search')->trim().'%'))
            ->orderBy('categoria')
            ->paginate((int) min(max($request->integer('per_page', 15), 1), 100));

        return CategoriaResource::collection($categorias);
    }

    public function store(StoreCategoriaRequest $request): JsonResponse
    {
        $categoria = Categoria::query()->create(array_merge(
            $request->validated(),
            ['id_usuario_creador' => $request->user('api')->id],
        ));

        return (new CategoriaResource($categoria))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $categoria): CategoriaResource
    {
        return new CategoriaResource(
            Categoria::query()->where('activo', true)->findOrFail($categoria),
        );
    }

    public function update(UpdateCategoriaRequest $request, int $categoria): CategoriaResource
    {
        $model = Categoria::query()->where('activo', true)->findOrFail($categoria);
        $model->update(array_merge(
            $request->validated(),
            ['id_usuario_editor' => $request->user('api')->id],
        ));

        return new CategoriaResource($model->refresh());
    }

    public function destroy(Request $request, int $categoria): JsonResponse
    {
        $model = Categoria::query()->where('activo', true)->findOrFail($categoria);
        $model->update([
            'activo' => false,
            'id_usuario_editor' => $request->user('api')->id,
        ]);

        return response()->json(status: 204);
    }
}
