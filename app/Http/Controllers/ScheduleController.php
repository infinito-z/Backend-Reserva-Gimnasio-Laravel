<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\FindOccupiedPeriods;
use App\Http\Requests\ScheduleRequest;
use App\Http\Resources\ClassSessionResource;
use App\Http\Resources\EnrollmentResource;
use App\Http\Resources\SpaceResource;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Space;
use App\Models\User;
use App\Support\CurrentGym;
use App\Support\OccupiedPeriod;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

class ScheduleController extends Controller
{
    /**
     * Todo lo que necesita el calendario, en una respuesta: clases, inscripciones propias,
     * espacios y cuándo están ocupados. No dice quién ocupa un espacio.
     */
    public function __invoke(ScheduleRequest $request, #[CurrentUser] User $user, CurrentGym $currentGym, FindOccupiedPeriods $findOccupiedPeriods): JsonResponse
    {
        $timezone = $currentGym->get()->timezone;
        [$startsAt, $endsAt] = [$request->startsAt($timezone), $request->endsAt($timezone)];

        $sessions = ClassSession::with(['classType', 'space', 'instructor'])
            ->withEnrollmentCounts()
            ->where('starts_at', '>=', $startsAt)
            ->where('starts_at', '<', $endsAt)
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        $enrollments = Enrollment::current()
            ->withWaitlistPosition()
            ->where('user_id', $user->id)
            ->whereIn('class_session_id', $sessions->modelKeys())
            ->get();

        return response()->json([
            'sessions' => ClassSessionResource::collection($sessions),
            'enrollments' => EnrollmentResource::collection($enrollments),
            'spaces' => SpaceResource::collection(Space::active()->orderBy('name')->get()),
            'occupied' => $findOccupiedPeriods->handle($startsAt, $endsAt)->map(fn (OccupiedPeriod $period): array => [
                'spaceId' => $period->spaceId,
                'startDateTime' => $period->startsAt,
                'endDateTime' => $period->endsAt,
            ]),
        ]);
    }
}
