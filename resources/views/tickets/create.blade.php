@extends('layouts.app')

@section('title', 'Report Incident')

@section('content')
<div class="mb-6">
    <a href="{{ route('tickets.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">
        Back to ICT Helpdesk
    </a>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">Report ICT Incident</h1>
    <p class="mt-1 text-sm text-ink-500">A unique ticket number will be generated automatically.</p>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="rounded-lg border border-ink-200 bg-white p-6 lg:col-span-2">
        @if ($errors->any())
            <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('tickets.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium text-ink-700">Incident title</label>
                <input id="title" name="title" type="text" required
                       value="{{ old('title') }}"
                       placeholder="e.g. OPD printer not working"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/10">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="department_id" class="mb-1.5 block text-sm font-medium text-ink-700">Department</label>
                    <select id="department_id" name="department_id" required
                            class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                        <option value="">Select department</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category" class="mb-1.5 block text-sm font-medium text-ink-700">Category</label>
                    <select id="category" name="category" required
                            class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                        @foreach (['Hardware', 'Software', 'Network', 'Printer', 'Account / Access', 'Other'] as $category)
                            <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="priority" class="mb-1.5 block text-sm font-medium text-ink-700">Priority</label>
                    <select id="priority" name="priority" required
                            class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                        @foreach (['Low', 'Medium', 'High', 'Critical'] as $priority)
                            <option value="{{ $priority }}" @selected(old('priority', 'Medium') === $priority)>{{ $priority }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-ink-700">Description</label>
                <textarea id="description" name="description" rows="5"
                          placeholder="Describe what happened, where, and what you have already tried..."
                          class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/10">{{ old('description') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-ink-100 pt-4">
                <a href="{{ route('tickets.index') }}"
                   class="rounded-md border border-ink-200 px-4 py-2.5 text-sm font-medium text-ink-600 hover:bg-ink-50">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                    Submit Incident
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-4">
        <div class="rounded-lg border border-ink-200 bg-white p-5">
            <div class="text-xs font-medium text-ink-500">How it works</div>
            <ul class="mt-3 space-y-2.5 text-sm text-ink-600">
                <li>• Ticket number is auto-generated (e.g. <span class="tabular-nums text-xs">ICT-2026-0001</span>).</li>
                <li>• Your facility and department are recorded automatically.</li>
                <li>• ICT team will be able to assign an officer and update progress.</li>
                <li>• Resolved tickets keep their resolution notes for audit.</li>
            </ul>
        </div>

        <div class="rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
            <div class="font-semibold">Remember</div>
            <p class="mt-1 text-xs leading-relaxed text-amber-700">
                Do not include patient clinical details in ICT tickets. Keep operational issues separate from patient records.
            </p>
        </div>
    </div>
</div>
@endsection
