<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelEnrollment;
use App\Actions\EnrollInClass;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class EnrollmentController extends Controller
{
    /** Sin userId, inscribe a quien lo pide. Sin cupos, queda en la lista de espera. */
    public function store(StoreEnrollmentRequest $request, ClassSession $session, #[CurrentUser] User $user, EnrollInClass $enrollInClass): JsonResponse
    {
        $userId = $request->filled('userId') ? $request->string('userId')->lower()->toString() : $user->id;

        Gate::authorize('manageFor', [Enrollment::class, $userId]);

        $enrollment = $enrollInClass->handle($session, $userId);

        return EnrollmentResource::make($this->withSession()->findOrFail($enrollment->id))
            ->response()
            ->setStatusCode(201);
    }

    /** De la más reciente a la más antigua, sin las que canceló. */
    public function mine(#[CurrentUser] User $user): AnonymousResourceCollection
    {
        return EnrollmentResource::collection(
            $this->withSession()->current()->where('user_id', $user->id)->get()
                ->sortByDesc(fn (Enrollment $enrollment) => $enrollment->session->starts_at)
                ->values(),
        );
    }

    public function destroy(Enrollment $enrollment, CancelEnrollment $cancelEnrollment): Response
    {
        Gate::authorize('cancel', $enrollment);

        $cancelEnrollment->handle($enrollment);

        return response()->noContent();
    }

    /** @return Builder<Enrollment> */
    private function withSession(): Builder
    {
        return Enrollment::withWaitlistPosition()->with([
            'session' => fn ($query) => $query->withEnrollmentCounts()->with(['classType', 'space', 'instructor']),
        ]);
    }
}
