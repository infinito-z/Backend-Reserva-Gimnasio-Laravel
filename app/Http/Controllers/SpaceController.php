<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateSpace;
use App\Enums\SpaceType;
use App\Http\Requests\StoreSpaceRequest;
use App\Http\Resources\SpaceResource;
use App\Models\Space;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SpaceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return SpaceResource::collection(Space::active()->orderBy('name')->get());
    }

    public function store(StoreSpaceRequest $request, CreateSpace $createSpace): JsonResponse
    {
        $space = $createSpace->handle(
            name: $request->string('name')->toString(),
            description: $request->string('description')->toString(),
            capacity: $request->integer('capacity'),
            type: SpaceType::from($request->integer('type')),
        );

        return SpaceResource::make($space)
            ->response()
            ->setStatusCode(201)
            ->header('Location', url("/api/spaces/{$space->id}"));
    }

    public function show(Space $space): SpaceResource
    {
        return SpaceResource::make($space);
    }

    /** No borra el espacio: lo desactiva para conservar sus reservas. */
    public function destroy(Space $space): Response
    {
        $space->deactivate();

        return response()->noContent();
    }
}
