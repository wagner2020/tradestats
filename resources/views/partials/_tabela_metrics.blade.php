<div class="overflow-x-auto">
    <div class="max-h-[550px] overflow-y-auto">
        <table class="w-full text-sm text-left border-collapse">
            <thead class="text-gray-500 border-b sticky top-0 bg-white z-10">
            <tr>
                <th class="py-2">Ação ⬍</th>
                <th class="py-2">Ganhos ⬍</th>
                <th class="py-2">Ganho (%) ⬍</th>
                <th class="py-2">Perdas ⬍</th>
                <th class="py-2">Perda (%) ⬍</th>
                <th class="py-2">Trades ⬍</th>
                <th class="py-2">Resultado (%) ⬍</th>
                <th class="py-2">Perda Máx (%) ⬍</th>
                <th class="py-2">Ganho Máx (%) ⬍</th>
                <th class="py-2">Ganho Médio (%) ⬍</th>
                <th class="py-2">Volume Médio ⬍</th>
            </tr>
            </thead>
            <tbody>
            @forelse($metricas as $m)
                <tr class="border-t hover:bg-gray-50">
                    <td class="py-2 font-semibold">{{ $m->ticker }}</td>
                    <td class="py-2">{{ $m->ganhos }}</td>
                    <td class="py-2 text-green-600">{{ number_format($m->ganhoPercent, 2) }}%</td>
                    <td class="py-2">{{ $m->perdas }}</td>
                    <td class="py-2 text-red-600">{{ number_format($m->perdaPercent, 2) }}%</td>
                    <td class="py-2">{{ $m->trades }}</td>
                    <td class="py-2">{{ number_format($m->resultadoPercent, 2) }}%</td>
                    <td class="py-2 text-red-600">{{ number_format($m->perdaMax, 2) }}%</td>
                    <td class="py-2 text-green-600">{{ number_format($m->ganhoMax, 2) }}%</td>
                    <td class="py-2">{{ number_format($m->ganhoMedio, 2) }}%</td>
                    <td class="py-2">{{ number_format($m->volumeMedio, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="py-6 text-center text-gray-500">Sem resultados para os filtros informados.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
