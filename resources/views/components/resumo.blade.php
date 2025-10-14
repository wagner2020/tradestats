<div class="bg-slate-50 rounded-lg p-3">
    <div class="text-xs text-slate-500">{{ $label ?? '' }}</div>
    {{-- $value deve ser uma string JS (ex.: "resumo.trades" ou "fmtPct(resumo.ganhoPercent)") --}}
    <div class="text-lg font-semibold" x-text="{{ $value ?? 'null' }}"></div>
</div>
