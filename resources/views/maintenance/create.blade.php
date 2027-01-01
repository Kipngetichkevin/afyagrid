@extends('layouts.app')

@section('title', 'New Maintenance Request')

@section('content')
<div class="mb-6">
    <a href="{{ route('maintenance.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Back to Maintenance</a>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">New Maintenance Request</h1>
    <p class="mt-1 text-sm text-ink-500">Report an electrical, plumbing, HVAC, or facility issue.</p>
</div>

<div class="rounded-lg border border-ink-200 bg-white p-6">
    @if ($errors->any())
        <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('maintenance.store') }}" class="space-y-5">
        @csrf

        <div>
            <label class="mb-1.5 block text-sm font-medium text-ink-700">Issue title</label>
            <input name="title" type="text" required value="{{ old('title') }}"
                   placeholder="e.g. Ward B bathroom leaking tap"
                   class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Department / Ward</label>
                <select name="department_id" required class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    <option value="">Select department</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}" @selected(old('department_id') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Category</label>
                <select name="category" required class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    @foreach (['Electrical', 'Plumbing', 'HVAC', 'Civil / Building', 'Furniture', 'Medical Equipment', 'Other'] as $c)
                        <option value="{{ $c }}" @selected(old('category') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Priority</label>
                <select name="priority" required class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    @foreach (['Low', 'Medium', 'High', 'Critical'] as $p)
                        <option value="{{ $p }}" @selected(old('priority', 'Medium') === $p)>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-ink-700">Preferred schedule (optional)</label>
            <input type="date" name="scheduled_for" value="{{ old('scheduled_for') }}"
                   class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm sm:w-64">
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-ink-700">Description</label>
            <textarea name="description" rows="4"
                      placeholder="Describe the problem, location, and impact..."
                      class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">{{ old('description') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-ink-100 pt-4">
            <a href="{{ route('maintenance.index') }}" class="rounded-md border border-ink-200 px-4 py-2.5 text-sm text-ink-600 hover:bg-ink-50">Cancel</a>
            <button type="submit" class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Submit Request</button>
        </div>
    </form>
</div>
@endsection
