<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório Financeiro - FinAnalyzer</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 30px;
        }

        h2 {
            text-align: center;
            margin-bottom: 10px;
        }

        .subtitulo {
            text-align: center;
            font-size: 11px;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 6px;
            text-align: center;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #fafafa;
        }

        .kpi-container {
            margin-top: 15px;
            width: 100%;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 10px;
            font-size: 12px;
        }

        .kpi {
            display: inline-block;
            width: 24%;
            text-align: center;
        }

        .kpi strong {
            display: block;
            font-size: 14px;
            color: #111;
        }

        footer {
            text-align: center;
            margin-top: 40px;
            font-size: 10px;
            color: #777;
        }
    </style>
</head>
<body>

<h2>Relatório Financeiro - FinAnalyzer</h2>
<p class="subtitulo">Gerado em {{ now()->format('d/m/Y H:i') }}</p>

{{-- KPIs resumo --}}
@if(!empty($kpis))
    <div class="kpi-container">
        <div class="kpi">
            <strong>{{ $kpis['aprovados'] ?? 0 }}</strong>
            Ativos Aprovados
        </div>
        <div class="kpi">
            <strong>{{ number_format($kpis['taxa_aprovacao'] ?? 0, 2, ',', '.') }}%</strong>
            Taxa de Aprovação
        </div>
        <div class="kpi">
            <strong>{{ number_format($kpis['melhor_ganho'] ?? 0, 2, ',', '.') }}%</strong>
            Melhor Ganho
        </div>
        <div class="kpi">
            <strong>{{ number_format($kpis['pior_perda'] ?? 0, 2, ',', '.') }}%</strong>
            Pior Perda
        </div>
    </div>
@endif

{{-- Tabela principal --}}
<table>
    <thead>
    <tr>
        <th>Ação</th>
        <th>Ganhos</th>
        <th>Ganho (%)</th>
        <th>Perdas</th>
        <th>Perda (%)</th>
        <th>Trades</th>
        <th>Resultado (%)</th>
        <th>Ganho Médio (%)</th>
        <th>Volume Médio</th>
    </tr>
    </thead>
    <tbody>
    @forelse($metricas as $m)
        <tr>
            <td>{{ $m->ticker ?? '-' }}</td>
            <td>{{ $m->ganhos ?? 0 }}</td>
            <td>{{ number_format($m->ganhoPercent ?? 0, 2, ',', '.') }}%</td>
            <td>{{ $m->perdas ?? 0 }}</td>
            <td>{{ number_format($m->perdaPercent ?? 0, 2, ',', '.') }}%</td>
            <td>{{ $m->trades ?? 0 }}</td>
            <td>{{ number_format($m->resultadoPercent ?? 0, 2, ',', '.') }}%</td>
            <td>{{ number_format($m->ganhoMedio ?? 0, 2, ',', '.') }}%</td>
            <td>{{ number_format($m->volumeMedio ?? 0, 0, ',', '.') }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="9">Nenhum dado disponível.</td>
        </tr>
    @endforelse
    </tbody>
</table>

<footer>
    FinAnalyzer © {{ date('Y') }} — Relatório gerado automaticamente.
</footer>

</body>
</html>
