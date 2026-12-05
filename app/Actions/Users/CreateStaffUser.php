<?php

namespace App\Actions\Users;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateStaffUser
{
    /** @param array<string, mixed> $attributes */
    public function handle(array $attributes, User $actor, Request $request): User
    {
        return DB::transaction(function () use ($attributes, $actor, $request): User {
            $user = User::query()->create($attributes);

            AuditLog::record(
                event: 'staff_user.created',
                actor: $actor,
                auditable: $user,
                newValues: Arr::except($user->getAttributes(), ['password', 'remember_token']),
                request: $request,
            );

            return $user;
        });
    }
}
