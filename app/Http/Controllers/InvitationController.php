<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\AcceptInvitation;
use App\Actions\InviteStaff;
use App\Http\Requests\StoreInvitationRequest;
use App\Http\Resources\InvitationResource;
use App\Http\Resources\MembershipResource;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

class InvitationController extends Controller
{
    public function store(StoreInvitationRequest $request, InviteStaff $inviteStaff): InvitationResource
    {
        return InvitationResource::make($inviteStaff->handle($request->email(), $request->role()));
    }

    /** Sin sesión: quien tiene el enlace ve de qué gimnasio es antes de entrar o crear su cuenta. */
    public function show(string $token): InvitationResource
    {
        return InvitationResource::make(Invitation::forToken($token)->with('gym')->firstOrFail());
    }

    public function accept(string $token, #[CurrentUser] User $user, AcceptInvitation $acceptInvitation): MembershipResource
    {
        return MembershipResource::make($acceptInvitation->handle($token, $user)->load('gym'));
    }
}
