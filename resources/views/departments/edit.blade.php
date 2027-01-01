@extends('layouts.app')

@section('title', 'Edit Department')

@section('content')
<div class="mb-6">
    <a href="{{ route('departments.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Back to Departments</a>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">Edit Department</h1>
</div>

<div class="max-w-xl rounded-lg border border-ink-200 bg-white p-6">
    @if ($errors->any())
        <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('departments.update', $department) }}" class="space-y-5">
        @csrf
        @method('PATCH')

        <div>
            <label class="mb-1.5 block text-sm font-medium text-ink-700">Department name</label>
            <input name="name" type="text" required value="{{ old('name', $department->name) }}"
                   class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-ink-700">Short code</label>
            <input name="code" value="{{ old('code', $department->code) }}"
                   class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm uppercase">
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-ink-700">Description</label>
            <textarea name="description" rows="3"
                      class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">{{ old('description', $department->description) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-ink-100 pt-4">
            <a href="{{ route('departments.index') }}" class="rounded-md border border-ink-200 px-4 py-2.5 text-sm text-ink-600 hover:bg-ink-50">Cancel</a>
            <button type="submit" class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Save Changes</button>
        </div>
    </form>
</div>
@endsection
