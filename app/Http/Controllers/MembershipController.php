<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\MembershipPlanResource;
use App\Http\Resources\MembershipResource;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Solo consulta. Los pagos se registran en el panel del gimnasio. */
class MembershipController extends Controller
{
    /** De la más reciente a la más antigua, sin las anuladas. */
    public function mine(#[CurrentUser] User $user): AnonymousResourceCollection
    {
        return MembershipResource::collection(
            Membership::notCancelled()->with(['plan', 'freezes'])->where('user_id', $user->id)->orderByDesc('starts_on')->get(),
        );
    }

    /** Los planes a la venta, del más barato al más caro. */
    public function plans(): AnonymousResourceCollection
    {
        return MembershipPlanResource::collection(MembershipPlan::active()->orderBy('price_cents')->orderBy('name')->get());
    }
}
