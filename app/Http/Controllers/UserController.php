<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->where('activo', true)
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->trim().'%';
                $query->where(function ($query) use ($search) {
                    $query->where('nombre', 'like', $search)
                        ->orWhere('apellido', 'like', $search)
                        ->orWhere('correo', 'like', $search);
                });
            })
            ->latest('id')
            ->paginate((int) min(max($request->integer('per_page', 15), 1), 100));

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::query()->create(array_merge(
            $request->validated(),
            ['id_usuario_creador' => $request->user('api')->id],
        ));

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $usuario): UserResource
    {
        return new UserResource(
            User::query()->where('activo', true)->findOrFail($usuario),
        );
    }

    public function update(UpdateUserRequest $request, int $usuario): UserResource
    {
        $user = User::query()->where('activo', true)->findOrFail($usuario);
        $user->update(array_merge(
            $request->validated(),
            ['id_usuario_editor' => $request->user('api')->id],
        ));

        return new UserResource($user->refresh());
    }

    public function destroy(Request $request, int $usuario): JsonResponse
    {
        $user = User::query()->where('activo', true)->findOrFail($usuario);
        $user->update([
            'activo' => false,
            'id_usuario_editor' => $request->user('api')->id,
        ]);

        return response()->json(status: 204);
    }
}
