@extends('layouts.app')

@section('title', 'Edit Staff')

@section('content')
<div class="mb-6">
    <a href="{{ route('staff.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Back to Staff Directory</a>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">Edit Staff Account</h1>
    <p class="mt-1 text-sm text-ink-500">{{ $staff->name }} · {{ $staff->email }}</p>
</div>

<div class="rounded-lg border border-ink-200 bg-white p-6">
    @if ($errors->any())
        <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('staff.update', $staff) }}" class="space-y-5">
        @csrf
        @method('PATCH')

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Full name</label>
                <input name="name" type="text" required value="{{ old('name', $staff->name) }}"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Email address</label>
                <input name="email" type="email" required value="{{ old('email', $staff->email) }}"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">New password (leave blank to keep)</label>
                <input name="password" type="password" placeholder="Optional password reset"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Phone</label>
                <input name="phone" value="{{ old('phone', $staff->phone) }}"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Job title</label>
                <input name="job_title" value="{{ old('job_title', $staff->job_title) }}"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Department</label>
                <select name="department_id" class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    <option value="">— Select department —</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}" @selected(old('department_id', $staff->department_id) == $d->id)>
                            {{ $d->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-ink-700">System roles</label>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                @php
                    $currentRoles = old('roles', $staff->getRoleNames()->toArray());
                @endphp
                @foreach ($roles as $role)
                    <label class="flex items-center gap-2 rounded-md border border-ink-200 bg-ink-50 px-3 py-2 text-sm text-ink-700">
                        <input type="checkbox" name="roles[]" value="{{ $role }}"
                               @checked(in_array($role, $currentRoles))
                               class="rounded border-ink-300 text-brand-600">
                        <span>{{ $role }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-ink-600">
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $staff->is_active) class="rounded border-ink-300 text-brand-600">
            Account is active
        </label>

        <div class="flex items-center justify-end gap-3 border-t border-ink-100 pt-4">
            <a href="{{ route('staff.index') }}" class="rounded-md border border-ink-200 px-4 py-2.5 text-sm text-ink-600 hover:bg-ink-50">Cancel</a>
            <button type="submit" class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Save Changes</button>
        </div>
    </form>
</div>
@endsection
