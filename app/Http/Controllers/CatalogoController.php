<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoriaResource;
use App\Http\Resources\ColoniaResource;
use App\Models\Categoria;
use App\Models\Colonia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogoController extends Controller
{
    public function categorias(Request $request): AnonymousResourceCollection
    {
        $categorias = Categoria::query()
            ->where('activo', true)
            ->when($request->filled('search'), fn ($query) => $query
                ->where('categoria', 'like', '%'.$request->string('search')->trim().'%'))
            ->orderBy('categoria')
            ->paginate((int) min(max($request->integer('per_page', 100), 1), 100));

        return CategoriaResource::collection($categorias);
    }

    public function colonias(Request $request): AnonymousResourceCollection
    {
        $colonias = Colonia::query()
            ->where('activo', true)
            ->when($request->filled('search'), fn ($query) => $query
                ->where('colonia', 'like', '%'.$request->string('search')->trim().'%'))
            ->orderBy('colonia')
            ->paginate((int) min(max($request->integer('per_page', 30), 1), 100));

        return ColoniaResource::collection($colonias);
    }
}
