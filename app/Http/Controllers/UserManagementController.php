<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Support\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function index(): Response
    {
        $users = User::query()
            ->withCount(['purchases', 'sales', 'stockMovements', 'expenses', 'activityLogs'])
            ->latest()
            ->paginate(AppSettings::tablePerPage())
            ->through(fn (User $user): array => $this->serializeUser($user));

        return Inertia::render('Users/Index', [
            'users' => $users,
            'roles' => $this->roles(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Users/Create', [
            'roles' => $this->roles(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_active' => $data['is_active'],
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna berhasil dibuat.');
    }

    public function edit(User $user): Response
    {
        $user->loadCount(['purchases', 'sales', 'stockMovements', 'expenses', 'activityLogs']);

        return Inertia::render('Users/Edit', [
            'managedUser' => $this->serializeUser($user),
            'roles' => $this->roles(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if ($this->wouldRemoveOnlyActiveSuperAdmin($user, $data)) {
            throw ValidationException::withMessages([
                'is_active' => 'Super Admin aktif terakhir tidak boleh dinonaktifkan atau diubah rolenya.',
            ]);
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $data['is_active'],
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($this->wouldDeleteOnlyActiveSuperAdmin($user)) {
            throw ValidationException::withMessages([
                'user' => 'Super Admin aktif terakhir tidak boleh dihapus.',
            ]);
        }

        $user->loadCount(['purchases', 'sales', 'stockMovements', 'expenses', 'activityLogs']);

        if (! $this->canDelete($user)) {
            throw ValidationException::withMessages([
                'user' => 'Pengguna yang sudah memiliki data operasional tidak dapat dihapus.',
            ]);
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $this->roles()[$user->role] ?? $user->role,
            'is_active' => $user->is_active,
            'created_at' => $user->created_at?->format('d M Y'),
            'operational_count' => $this->operationalCount($user),
            'can_delete' => $this->canDelete($user),
        ];
    }

    private function roles(): array
    {
        return [
            User::ROLE_SUPER_ADMIN => 'Super Admin',
            User::ROLE_CASHIER => 'Admin / Kasir',
            User::ROLE_EMPLOYEE => 'Karyawan',
        ];
    }

    private function wouldRemoveOnlyActiveSuperAdmin(User $user, array $data): bool
    {
        return $user->isSuperAdmin()
            && $user->is_active
            && (int) User::where('role', User::ROLE_SUPER_ADMIN)->where('is_active', true)->count() === 1
            && ((bool) $data['is_active'] === false || $data['role'] !== User::ROLE_SUPER_ADMIN);
    }

    private function wouldDeleteOnlyActiveSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            && $user->is_active
            && (int) User::where('role', User::ROLE_SUPER_ADMIN)->where('is_active', true)->count() === 1;
    }

    private function operationalCount(User $user): int
    {
        return (int) $user->purchases_count
            + (int) $user->sales_count
            + (int) $user->stock_movements_count
            + (int) $user->expenses_count
            + (int) $user->activity_logs_count;
    }

    private function canDelete(User $user): bool
    {
        return $this->operationalCount($user) === 0;
    }
}
