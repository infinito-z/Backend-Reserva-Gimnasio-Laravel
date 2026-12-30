<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateSpace;
use App\Actions\DeactivateSpace;
use App\Actions\FindAvailableSpaces;
use App\Enums\SpaceType;
use App\Http\Requests\AvailableSpacesRequest;
use App\Http\Requests\StoreSpaceRequest;
use App\Http\Resources\SpaceResource;
use App\Models\Space;
use App\Support\CurrentGym;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SpaceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return SpaceResource::collection(Space::active()->orderBy('name')->get());
    }

    public function available(AvailableSpacesRequest $request, FindAvailableSpaces $findAvailableSpaces): AnonymousResourceCollection
    {
        return SpaceResource::collection(
            $findAvailableSpaces->handle($request->startsAt(), $request->endsAt(), $request->type()),
        );
    }

    public function store(StoreSpaceRequest $request, CreateSpace $createSpace, CurrentGym $currentGym): JsonResponse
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
            ->header('Location', url("/api/gyms/{$currentGym->get()->slug}/spaces/{$space->id}"));
    }

    public function show(Space $space): SpaceResource
    {
        return SpaceResource::make($space);
    }

    /** No borra el espacio: lo desactiva para conservar sus reservas. */
    public function destroy(Space $space, DeactivateSpace $deactivateSpace): Response
    {
        Gate::authorize('delete', $space);
        $deactivateSpace->handle($space);

        return response()->noContent();
    }
}
