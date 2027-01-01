@extends('layouts.app')

@section('title', 'Departments & Wards')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-ink-900">Departments &amp; Wards</h1>
        <p class="mt-1 text-sm text-ink-500">Manage clinical wards and administrative offices for this hospital.</p>
    </div>

    <a href="{{ route('staff.index') }}"
       class="inline-flex items-center gap-2 rounded-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-medium text-ink-700 hover:bg-ink-50">
        View Staff Directory
    </a>
</div>

{{-- Module tabs --}}
<div class="mb-6 flex items-center gap-2 border-b border-ink-200">
    <a href="{{ route('staff.index') }}"
       class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-ink-500 hover:text-ink-800">
        Staff Directory
    </a>
    <a href="{{ route('departments.index') }}"
       class="border-b-2 border-brand-600 px-4 py-2.5 text-sm font-semibold text-brand-700">
        Departments &amp; Wards
    </a>
</div>

@if (session('success'))
    <div class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">
        {{ session('success') }}
    </div>
@endif

<x-stats>
    <x-stat label="Total Departments" tone="plain">
        {{ $stats['total'] }}
        <x-slot:hint></x-slot:hint>
    </x-stat>
    <x-stat label="With Staff Assigned" tone="plain">
        {{ $stats['with_staff'] }}
        <x-slot:hint></x-slot:hint>
    </x-stat>
    <x-stat label="No Staff Yet" tone="warn">
        {{ $stats['empty'] }}
        <x-slot:hint></x-slot:hint>
    </x-stat>
</x-stats>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    {{-- Departments table --}}
    <div class="overflow-hidden rounded-lg border border-ink-200 bg-white lg:col-span-2">
        <div class="border-b border-ink-200 px-6 py-4">
            <h2 class="text-sm font-semibold text-ink-900">All Departments ({{ $departments->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-ink-50 text-xs text-ink-600">
                    <tr>
                        <th class="px-6 py-3.5 font-semibold">Code</th>
                        <th class="px-6 py-3.5 font-semibold">Department</th>
                        <th class="px-6 py-3.5 font-semibold">Staff</th>
                        <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @forelse ($departments as $department)
                        <tr class="transition hover:bg-ink-50/70">
                            <td class="px-6 py-3.5">
                                <span class="rounded-md bg-ink-100 px-2 py-0.5 tabular-nums text-xs font-semibold text-ink-600">
                                    {{ $department->code ?: '—' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5">
                                <div class="font-medium text-ink-900">{{ $department->name }}</div>
                                @if ($department->description)
                                    <div class="text-xs text-ink-500">{{ $department->description }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-3.5">
                                <span class="rounded-full {{ $department->users_count > 0 ? 'bg-brand-50 text-brand-700' : 'bg-ink-100 text-ink-500' }} px-2.5 py-0.5 text-xs font-semibold">
                                    {{ $department->users_count }} {{ Str::plural('staff', $department->users_count) }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('departments.edit', $department) }}"
                                       class="rounded-lg border border-ink-200 px-2.5 py-1 text-xs font-medium text-ink-600 hover:bg-ink-50">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('departments.destroy', $department) }}"
                                          onsubmit="return confirm('Delete department {{ $department->name }}? Staff will remain but become unassigned.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-ink-500">
                                No departments yet. Add one using the form on the right.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add department form --}}
    <div class="rounded-lg border border-ink-200 bg-white p-6">
        <h2 class="text-sm font-semibold text-ink-900">Add Department / Ward</h2>
        <p class="mt-1 text-xs text-ink-500">New departments appear immediately in ticket, asset, and staff dropdowns.</p>

        <form method="POST" action="{{ route('departments.store') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Department name</label>
                <input name="name" type="text" required value="{{ old('name') }}"
                       placeholder="e.g. New Born Unit"
                       class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Short code (optional)</label>
                <input name="code" value="{{ old('code') }}" placeholder="e.g. NBU"
                       class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm uppercase">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Description (optional)</label>
                <textarea name="description" rows="2" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
            </div>

            <button type="submit"
                    class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                Add Department
            </button>
        </form>
    </div>
</div>
@endsection
