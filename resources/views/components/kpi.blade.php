<div {{ $attributes->merge(['class' => 'bg-white p-4 rounded-2xl border shadow-sm']) }}>
    <div class="text-xs text-slate-500">{{ $title ?? '' }}</div>
    <div class="flex items-center justify-between">
        <div class="text-2xl font-semibold text-slate-800">{{ $value ?? '' }}</div>
        @isset($diff)
            <span class="text-xs text-emerald-600 font-medium">{{ $diff }}</span>
        @endisset
    </div>
</div>
