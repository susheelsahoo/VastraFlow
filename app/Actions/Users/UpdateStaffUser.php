<?php

namespace App\Actions\Users;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateStaffUser
{
    /** @param array<string, mixed> $attributes */
    public function handle(User $user, array $attributes, User $actor, Request $request): User
    {
        return DB::transaction(function () use ($user, $attributes, $actor, $request): User {
            if (blank($attributes['password'] ?? null)) {
                unset($attributes['password']);
            }

            $trackedFields = ['name', 'email', 'role', 'store_id', 'is_active'];
            $oldValues = Arr::only($user->getAttributes(), $trackedFields);

            $user->update($attributes);

            $newValues = Arr::only($user->refresh()->getAttributes(), $trackedFields);

            AuditLog::record(
                event: 'staff_user.updated',
                actor: $actor,
                auditable: $user,
                oldValues: $oldValues,
                newValues: $newValues,
                request: $request,
            );

            if ($user->isNot($actor) && ($oldValues['role'] !== $newValues['role']
                || $oldValues['store_id'] !== $newValues['store_id']
                || $oldValues['is_active'] !== $newValues['is_active']
                || array_key_exists('password', $attributes))) {
                DB::table('sessions')->where('user_id', $user->getKey())->delete();
            }

            return $user;
        });
    }
}
