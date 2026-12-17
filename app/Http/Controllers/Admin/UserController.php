<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\CreateStaffUser;
use App\Actions\Users\UpdateStaffUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $role = UserRole::tryFrom($request->string('role')->toString());
        $status = $request->string('status')->toString();
        $search = $request->string('search')->trim()->toString();

        $users = User::query()
            ->with('store')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%");
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $staffSummary = User::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active')
            ->selectRaw('SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS inactive')
            ->selectRaw('SUM(CASE WHEN role IN (?, ?) THEN 1 ELSE 0 END) AS cashiers', [
                UserRole::CashierStoreOne->value,
                UserRole::CashierStoreTwo->value,
            ])
            ->first();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'staffSummary' => $staffSummary,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', $this->formOptions());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request, CreateStaffUser $createStaffUser): RedirectResponse
    {
        $user = $createStaffUser->handle($request->validated(), $request->user(), $request);

        return redirect()->route('admin.users.edit', $user)
            ->with('success', 'Staff account created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.edit', [...$this->formOptions(), 'staffUser' => $user]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateUserRequest $request,
        User $user,
        UpdateStaffUser $updateStaffUser,
    ): RedirectResponse {
        $updateStaffUser->handle($user, $request->validated(), $request->user(), $request);

        return redirect()->route('admin.users.edit', $user)
            ->with('success', 'Staff account updated successfully.');
    }

    /** @return array{roles: list<UserRole>, stores: Collection<int, Store>} */
    private function formOptions(): array
    {
        return [
            'roles' => UserRole::cases(),
            'stores' => Store::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
