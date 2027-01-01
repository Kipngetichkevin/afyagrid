@extends('layouts.app')

@section('title', 'Register Asset')

@section('content')
<div class="mb-6">
    <a href="{{ route('assets.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Back to Assets</a>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">Register Asset</h1>
    <p class="mt-1 text-sm text-ink-500">An asset code and QR label will be generated automatically.</p>
</div>

<div class="rounded-lg border border-ink-200 bg-white p-6">
    @if ($errors->any())
        <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('assets.store') }}" class="space-y-5">
        @csrf

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Asset name</label>
                <input name="name" type="text" required value="{{ old('name') }}"
                       placeholder="e.g. OPD Reception Printer"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/10">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Category</label>
                <select name="category" required class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    @foreach (['Computer', 'Printer', 'Scanner', 'Network', 'Biometric', 'Medical', 'Power', 'Other'] as $c)
                        <option value="{{ $c }}" @selected(old('category') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Brand</label>
                <input name="brand" value="{{ old('brand') }}" class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Model</label>
                <input name="model" value="{{ old('model') }}" class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Serial number</label>
                <input name="serial_number" value="{{ old('serial_number') }}" class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Department</label>
                <select name="department_id" class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    <option value="">— Select —</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}" @selected(old('department_id') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Assigned to</label>
                <select name="assigned_to_id" class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    <option value="">— Unassigned —</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(old('assigned_to_id') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Status</label>
                <select name="status" required class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    @foreach (['Active', 'Under Repair', 'Retired', 'Lost'] as $s)
                        <option value="{{ $s }}" @selected(old('status', 'Active') === $s)>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Condition</label>
                <select name="condition" required class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    @foreach (['Good', 'Fair', 'Poor'] as $cond)
                        <option value="{{ $cond }}" @selected(old('condition', 'Good') === $cond)>{{ $cond }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Purchased at</label>
                <input type="date" name="purchased_at" value="{{ old('purchased_at') }}" class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Warranty expires</label>
                <input type="date" name="warranty_expires_at" value="{{ old('warranty_expires_at') }}" class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Purchase cost</label>
                <input type="number" step="0.01" name="purchase_cost" value="{{ old('purchase_cost') }}" class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-ink-700">Notes</label>
            <textarea name="notes" rows="3" class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-ink-100 pt-4">
            <a href="{{ route('assets.index') }}" class="rounded-md border border-ink-200 px-4 py-2.5 text-sm font-medium text-ink-600 hover:bg-ink-50">Cancel</a>
            <button type="submit" class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Register Asset</button>
        </div>
    </form>
</div>
@endsection
