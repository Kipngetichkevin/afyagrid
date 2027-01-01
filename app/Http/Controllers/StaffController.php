<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $facilityId = auth()->user()->facility_id;

        $query = User::with(['department', 'roles'])
            ->where('facility_id', $facilityId)
            ->latest();

        if ($request->filled('department')) {
            $query->where('department_id', $request->integer('department'));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->string('role'))
                  ->where('guard_name', 'web');
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        $staff = $query->paginate(10)->withQueryString();

        $stats = [
            'total'      => User::where('facility_id', $facilityId)->count(),
            'active'     => User::where('facility_id', $facilityId)->where('is_active', true)->count(),
            'inactive'   => User::where('facility_id', $facilityId)->where('is_active', false)->count(),
            'ict_admins' => User::where('facility_id', $facilityId)
                ->whereHas('roles', function ($q) {
                    $q->where('guard_name', 'web')
                      ->whereIn('name', ['facility_admin', 'ict_officer']);
                })->count(),
        ];

        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();

        $roles = Role::where('guard_name', 'web')
            ->where('name', '!=', 'platform_admin')
            ->orderBy('name')
            ->pluck('name');

        return view('staff.index', compact('staff', 'stats', 'departments', 'roles'));
    }

    public function create(): View
    {
        $facilityId = auth()->user()->facility_id;

        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();

        $roles = Role::where('guard_name', 'web')
            ->where('name', '!=', 'platform_admin')
            ->orderBy('name')
            ->pluck('name');

        return view('staff.create', compact('departments', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'      => ['required', 'string', 'min:8'],
            'phone'         => ['nullable', 'string', 'max:30'],
            'job_title'     => ['nullable', 'string', 'max:120'],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where('facility_id', $facilityId),
            ],
            'roles'         => ['nullable', 'array'],
            'roles.*'       => [
                'string',
                'not_in:platform_admin',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
            'is_active'     => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name'          => $validated['name'],
            'email'         => $validated['email'],
            'password'      => Hash::make($validated['password']),
            'phone'         => $validated['phone'] ?? null,
            'job_title'     => $validated['job_title'] ?? null,
            'facility_id'   => $facilityId,
            'department_id' => $validated['department_id'] ?? null,
            'is_active'     => $request->boolean('is_active'),
        ]);

        $rolesToAssign = array_values(array_filter(
            $validated['roles'] ?? [],
            fn ($role) => $role !== 'platform_admin'
        ));

        $user->syncRoles($rolesToAssign ?: ['staff']);

        return redirect()
            ->route('staff.index')
            ->with('success', "Staff account for {$user->name} created.");
    }

    public function edit(User $staff): View
    {
        $this->ensureSameFacility($staff);

        $facilityId = auth()->user()->facility_id;

        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();

        $roles = Role::where('guard_name', 'web')
            ->where('name', '!=', 'platform_admin')
            ->orderBy('name')
            ->pluck('name');

        return view('staff.edit', compact('staff', 'departments', 'roles'));
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $this->ensureSameFacility($staff);

        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff->id),
            ],
            'password'      => ['nullable', 'string', 'min:8'],
            'phone'         => ['nullable', 'string', 'max:30'],
            'job_title'     => ['nullable', 'string', 'max:120'],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')->where('facility_id', $facilityId),
            ],
            'roles'         => ['nullable', 'array'],
            'roles.*'       => [
                'string',
                'not_in:platform_admin',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
            'is_active'     => ['nullable', 'boolean'],
        ]);

        $isActive = $staff->id === auth()->id()
            ? true
            : $request->boolean('is_active');

        $data = [
            'name'          => $validated['name'],
            'email'         => $validated['email'],
            'phone'         => $validated['phone'] ?? null,
            'job_title'     => $validated['job_title'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'is_active'     => $isActive,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $staff->update($data);

        $rolesToAssign = array_values(array_filter(
            $validated['roles'] ?? [],
            fn ($role) => $role !== 'platform_admin'
        ));

        // Keep your own admin role, so a facility cannot lock itself out
        if ($staff->id === auth()->id()) {
            $rolesToAssign = array_values(array_unique([...$rolesToAssign, 'facility_admin']));
        }

        $staff->syncRoles($rolesToAssign ?: ['staff']);

        return redirect()
            ->route('staff.index')
            ->with('success', "Staff account for {$staff->name} updated.");
    }

    public function toggle(User $staff): RedirectResponse
    {
        $this->ensureSameFacility($staff);

        if ($staff->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $staff->update(['is_active' => ! $staff->is_active]);

        return back()->with('success', $staff->is_active
            ? "{$staff->name} activated."
            : "{$staff->name} deactivated.");
    }

    private function ensureSameFacility(User $staff): void
    {
        if ((int) $staff->facility_id !== (int) auth()->user()->facility_id) {
            abort(403, 'Unauthorized facility access.');
        }

        if ($staff->hasRole('platform_admin')) {
            abort(403, 'Platform administrators cannot be managed here.');
        }
    }
}