@extends('layouts.app')

@section('title', 'Staff & Departments')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-ink-900">Staff Directory</h1>
        <p class="mt-1 text-sm text-ink-500">Manage hospital staff accounts, departments, roles, and access.</p>
    </div>

    <div class="flex items-center gap-3">
        <a href="{{ route('departments.index') }}"
           class="inline-flex items-center gap-2 rounded-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-medium text-ink-700 hover:bg-ink-50">
            Departments
        </a>
        <a href="{{ route('staff.create') }}"
           class="inline-flex items-center gap-2 rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Add Staff
        </a>
    </div>
</div>

{{-- Module tabs --}}
<div class="mb-6 flex items-center gap-2 border-b border-ink-200">
    <a href="{{ route('staff.index') }}"
       class="border-b-2 border-brand-600 px-4 py-2.5 text-sm font-semibold text-brand-700">
        Staff Directory
    </a>
    <a href="{{ route('departments.index') }}"
       class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-ink-500 hover:text-ink-800">
        Departments &amp; Wards
    </a>
</div>

@if (session('success'))
    <div class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
        {{ session('error') }}
    </div>
@endif

{{-- Stats --}}
<x-stats>
    <x-stat label="Total Staff" tone="plain">
        {{ $stats['total'] }}
        <x-slot:hint>Registered accounts in this facility</x-slot:hint>
    </x-stat>
    <x-stat label="Active" tone="plain">
        {{ $stats['active'] }}
        <x-slot:hint>Able to log in</x-slot:hint>
    </x-stat>
    <x-stat label="Inactive" tone="warn">
        {{ $stats['inactive'] }}
        <x-slot:hint>Suspended or left hospital</x-slot:hint>
    </x-stat>
    <x-stat label="ICT / Admins" tone="plain">
        {{ $stats['ict_admins'] }}
        <x-slot:hint>Facility admins &amp; ICT officers</x-slot:hint>
    </x-stat>
</x-stats>

{{-- Filters --}}
<div class="mb-5 rounded-lg border border-ink-200 bg-white p-4">
    <form method="GET" action="{{ route('staff.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Search name, email, phone..."
               class="rounded-md border border-ink-300 px-3.5 py-2 text-sm lg:col-span-2">

        <select name="department" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All departments</option>
            @foreach ($departments as $d)
                <option value="{{ $d->id }}" @selected((string) request('department') === (string) $d->id)>
                    {{ $d->name }}
                </option>
            @endforeach
        </select>

        <select name="role" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All roles</option>
            @foreach ($roles as $role)
                <option value="{{ $role }}" @selected(request('role') === $role)>{{ $role }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Filter</button>
            <a href="{{ route('staff.index') }}" class="rounded-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50">Reset</a>
        </div>
    </form>
</div>

{{-- Staff table --}}
<div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-ink-50 text-xs text-ink-600">
                <tr>
                    <th class="px-6 py-3.5 font-semibold">Staff Member</th>
                    <th class="px-6 py-3.5 font-semibold">Contact</th>
                    <th class="px-6 py-3.5 font-semibold">Department</th>
                    <th class="px-6 py-3.5 font-semibold">Roles</th>
                    <th class="px-6 py-3.5 font-semibold">Status</th>
                    <th class="px-6 py-3.5 font-semibold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($staff as $member)
                    <tr class="transition hover:bg-ink-50/70">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700">
                                    {{ strtoupper(substr($member->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="font-medium text-ink-900">{{ $member->name }}</div>
                                    <div class="text-xs text-ink-500">{{ $member->job_title ?? 'Staff' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-ink-700">{{ $member->email }}</div>
                            <div class="text-xs text-ink-500">{{ $member->phone ?? '—' }}</div>
                        </td>
                        <td class="px-6 py-4 text-ink-600">{{ $member->department?->name ?? '—' }}</td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($member->roles as $role)
                                    <span class="rounded-full bg-ink-100 px-2.5 py-0.5 text-[11px] font-semibold text-ink-700">
                                        {{ $role->name }}
                                    </span>
                                @empty
                                    <span class="text-xs text-ink-500">No role</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @if ($member->is_active)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span> Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-ink-100 px-2.5 py-0.5 text-xs font-semibold text-ink-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-ink-400"></span> Inactive
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('staff.edit', $member) }}"
                                   class="rounded-lg border border-ink-200 px-3 py-1.5 text-xs font-medium text-ink-600 hover:bg-ink-50">
                                    Edit
                                </a>
                                @if ($member->id !== auth()->id())
                                    <form method="POST" action="{{ route('staff.toggle', $member) }}">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-lg border px-3 py-1.5 text-xs font-medium {{ $member->is_active ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-brand-200 text-brand-700 hover:bg-brand-50' }}">
                                            {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-sm text-ink-500">
                            No staff found.
                            <a href="{{ route('staff.create') }}" class="font-semibold text-brand-600 hover:underline">Add first staff member</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($staff->hasPages())
        <div class="border-t border-ink-200 px-6 py-4">{{ $staff->links() }}</div>
    @endif
</div>
@endsection
