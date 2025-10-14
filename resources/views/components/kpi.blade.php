@props([
    'label' => '',
    'valor' => 0,
    'prefixo' => '',
    'sufixo' => '',
    'delta' => null,  {{-- variação (+ ou -) --}}
])

<div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm flex flex-col justify-between hover:shadow-md transition">
    <div>
        <h3 class="text-sm text-gray-500 font-medium">{{ $label }}</h3>
        <div class="mt-2 flex items-end justify-between">
            {{-- Valor principal --}}
            <div class="text-2xl font-semibold text-gray-800">
                {{ $prefixo }}
                @if(is_numeric($valor))
                    {{ number_format($valor, 2, ',', '.') }}
                @else
                    {{ $valor }}
                @endif
                {{ $sufixo }}
            </div>

            {{-- Delta (variação) --}}
            @if(!is_null($delta))
                <div class="flex items-center text-sm font-medium
                    {{ $delta >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    @if($delta >= 0)
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                        </svg>
                        +{{ number_format($delta, 1, ',', '.') }}%
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                        {{ number_format($delta, 1, ',', '.') }}%
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
