<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\ChangeMemberRole;
use App\Actions\JoinGym;
use App\Actions\SuspendMember;
use App\Http\Requests\UpdateMemberRoleRequest;
use App\Http\Resources\MemberResource;
use App\Http\Resources\MembershipResource;
use App\Models\GymMember;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class MemberController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', GymMember::class);

        return MemberResource::collection(GymMember::with('user')->get()->sortBy('user.name')->values());
    }

    public function join(#[CurrentUser] User $user, JoinGym $joinGym): MembershipResource
    {
        return MembershipResource::make($joinGym->handle($user)->load('gym'));
    }

    public function updateRole(UpdateMemberRoleRequest $request, GymMember $member, ChangeMemberRole $changeMemberRole): MemberResource
    {
        $changeMemberRole->handle($member, $request->role());

        return MemberResource::make($member->load('user'));
    }

    public function suspend(GymMember $member, SuspendMember $suspendMember): MemberResource
    {
        Gate::authorize('suspend', $member);
        $suspendMember->handle($member);

        return MemberResource::make($member->load('user'));
    }

    public function reactivate(GymMember $member): MemberResource
    {
        Gate::authorize('suspend', $member);
        $member->update(['suspended_at' => null]);

        return MemberResource::make($member->load('user'));
    }
}
