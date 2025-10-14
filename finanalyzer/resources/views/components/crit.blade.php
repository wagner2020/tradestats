@php
    $type = $type ?? 'number';
    $step = $step ?? '0.01';
@endphp

<div {{ $attributes->merge(['class' => '']) }}>
    <label class="text-xs text-slate-600">{{ $label ?? '' }}</label>
    <input
        name="{{ $name ?? '' }}"
        type="{{ $type }}"
        step="{{ $step }}"
        value="{{ old($name ?? '', $value ?? null) }}"
        class="w-full mt-1 border rounded-lg px-3 py-2 focus:ring-slate-400 focus:border-slate-400">
</div>
