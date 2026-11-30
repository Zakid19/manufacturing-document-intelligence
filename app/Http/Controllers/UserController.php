<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\User;
use App\Modules\Identity\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService
    ) {}

    /**
     * Display users.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->role($request->input('role'), 'web');
            })
            ->when($request->input('status') === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($request->input('status') === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $roles = \Spatie\Permission\Models\Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users', 'roles'));
    }

    /**
     * Show create user form.
     */
    public function create(): View
    {
        $this->authorize('create', User::class);

        $roles = \Spatie\Permission\Models\Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return view('users.create', compact('roles'));
    }

    /**
     * Store a new user.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->userManagementService->create(
            $request->validated()
        );

        return redirect()
            ->route('users.index')
            ->with('success', "User {$user->name} berhasil dibuat.");
    }

    /**
     * Show edit user form.
     */
    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $roles = \Spatie\Permission\Models\Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $user->load('roles');

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update user.
     */
    public function update(
        UpdateUserRequest $request,
        User $user
    ): RedirectResponse {
        $updatedUser = $this->userManagementService->update(
            $request->user(),
            $user,
            $request->validated()
        );

        return redirect()
            ->route('users.index')
            ->with('success', "User {$updatedUser->name} berhasil diperbarui.");
    }

    /**
     * Deactivate user.
     */
    public function deactivate(User $user): RedirectResponse
    {
        $this->authorize('deactivate', $user);

        $this->userManagementService->deactivate(
            request()->user(),
            $user
        );

        return redirect()
            ->route('users.index')
            ->with('success', "Akun {$user->name} berhasil dinonaktifkan.");
    }

    /**
     * Reactivate user.
     */
    public function activate(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $this->userManagementService->activate($user);

        return redirect()
            ->route('users.index')
            ->with('success', "Akun {$user->name} berhasil diaktifkan kembali.");
    }
}
