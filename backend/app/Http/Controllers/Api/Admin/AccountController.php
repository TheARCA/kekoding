<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\Permission;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AccountRegistration;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

class AccountController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'q' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(['student', 'admin'])],
            'status' => ['nullable', Rule::in(['active', 'suspended'])],
        ]);
        $query = User::orderBy('id');
        foreach (['role', 'status'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }
        if (isset($filters['q'])) {
            $pattern = ContentInput::searchPattern($filters['q']);
            $query->where(fn ($users) => $users->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(email) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
        }

        return UserResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function store(Request $request, AccountRegistration $registration): JsonResponse
    {
        return (new UserResource($registration->create($request)))->response()->setStatusCode(201);
    }

    public function update(Request $request, User $user): UserResource
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $user = ContentWrite::transaction(function () use ($request, $user, $data) {
            $user = $this->lockedAccounts($request->user(), $user)->find($user->id);
            abort_unless($user, 404);
            $user->update($data);

            return $user;
        });

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user): Response
    {
        ContentWrite::transaction(function () use ($request, $user) {
            $user = $this->lockedAccounts($request->user(), $user)->find($user->id);
            abort_unless($user, 404);
            abort_unless($user->status === 'suspended', 409, 'Nonaktifkan akun sebelum menghapusnya.');
            $user->tokens()->delete();
            Password::getRepository()->delete($user);
            $user->delete();
        });

        return response()->noContent();
    }

    public function updateRole(Request $request, User $user): UserResource
    {
        $input = $request->validate(['role' => ['required', Rule::in(['student', 'admin'])]]);

        return $this->updateAccount($request->user(), $user, 'role', $input['role']);
    }

    public function updateStatus(Request $request, User $user): UserResource
    {
        $input = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);

        return $this->updateAccount($request->user(), $user, 'status', $input['status']);
    }

    public function permissions(): JsonResponse
    {
        $permissionsByRole = DB::table('role_permissions')->orderBy('permission')->get()->groupBy('role');
        $roles = [];

        foreach (['student', 'admin'] as $role) {
            $roles[] = $this->rolePermissions($role, $permissionsByRole->get($role, collect())->pluck('permission')->all());
        }

        return response()->json(['data' => $roles]);
    }

    public function updatePermissions(Request $request, string $role): JsonResponse
    {
        $input = $request->validate([
            'permissions' => ['present', 'array', 'list'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(Permission::assignableTo($role))],
        ]);

        return DB::transaction(function () use ($request, $role, $input) {
            $this->lockedAccounts($request->user());
            DB::table('role_permissions')->where('role', $role)->delete();

            $permissions = $input['permissions'];
            if ($permissions !== []) {
                DB::table('role_permissions')->insert(array_map(
                    fn (string $permission) => ['role' => $role, 'permission' => $permission], $permissions
                ));
            }

            return response()->json(['data' => $this->rolePermissions($role, $permissions)]);
        }, attempts: 3);
    }

    private function updateAccount(User $actor, User $target, string $field, string $value): UserResource
    {
        return DB::transaction(function () use ($actor, $target, $field, $value) {
            $accounts = $this->lockedAccounts($actor, $target);
            $target = $accounts->find($target->getKey());
            abort_unless($target, 404);

            if ($target->{$field} === $value) {
                return new UserResource($target);
            }

            $wasActiveAdmin = $target->hasPermission(Permission::ManageAccounts);
            $target->{$field} = $value;

            abort_if($wasActiveAdmin && !$target->hasPermission(Permission::ManageAccounts)
                && $accounts->where('role', 'admin')->where('status', 'active')->count() === 0,
                409, 'Minimal satu admin aktif harus tersedia.');

            $target->save();
            $target->tokens()->delete();
            Password::getRepository()->delete($target);

            return new UserResource($target);
        }, attempts: 3);
    }

    private function lockedAccounts(User $actor, ?User $target = null): Collection
    {
        $ids = $target ? [$actor->getKey(), $target->getKey()] : [$actor->getKey()];
        $accounts = User::where('role', 'admin')->orWhereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        abort_unless($accounts->find($actor->getKey())?->hasPermission(Permission::ManageAccounts), 403);

        return $accounts;
    }

    private function rolePermissions(string $role, array $permissions): array
    {
        $fixed = $role === 'admin' ? [Permission::ManageAccounts->value] : [];
        sort($permissions);

        return [
            'role' => $role,
            'permissions' => [...$fixed, ...$permissions],
            'fixed_permissions' => $fixed,
            'assignable_permissions' => Permission::assignableTo($role),
        ];
    }
}
