@php
    $parentId = old('parent_id', $device?->parent_id);
    $chosen = array_map('intval', (array) old('areas', $device?->areas->pluck('id')->all() ?? []));
@endphp

<div>
    <label for="parent_id" class="mb-1.5 block text-sm font-medium text-ink-700">Gets its connection from</label>
    <select id="parent_id" name="parent_id" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
        <option value="">Not set</option>
        @foreach ($parents as $parent)
            <option value="{{ $parent->id }}" @selected((int) $parentId === $parent->id)>{{ $parent->name }}</option>
        @endforeach
    </select>
</div>

<fieldset>
    <legend class="mb-1.5 text-sm font-medium text-ink-700">Areas that lose internet if this device fails</legend>
    <input type="hidden" name="areas_shown" value="1">
    <div class="grid max-h-56 gap-x-4 gap-y-1.5 overflow-y-auto rounded-md border border-ink-300 p-3 {{ $device ? '' : 'sm:grid-cols-3' }}">
        @foreach ($departments as $department)
            <label class="flex items-center gap-2 text-sm text-ink-700">
                <input type="checkbox" name="areas[]" value="{{ $department->id }}" @checked(in_array($department->id, $chosen, true)) class="h-4 w-4 accent-brand-600">{{ $department->name }}
            </label>
        @endforeach
    </div>
</fieldset>
