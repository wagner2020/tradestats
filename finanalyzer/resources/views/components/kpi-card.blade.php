{{-- resources/views/components/kpi-card.blade.php --}}
@props(['title', 'value', 'delta'])

<div class="bg-white shadow rounded-xl p-4 text-center">
    <h2 class="text-gray-500 text-sm font-medium">{{ $title }}</h2>
    <p class="text-2xl font-semibold text-gray-900">{{ $value }}</p>
    <p class="text-green-500 text-sm">{{ $delta }}</p>
</div>
