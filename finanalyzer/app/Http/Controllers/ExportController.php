<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        $fileName = 'finanalyzer_dados.csv';

        $headers = [
            "Content-Type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
        ];

        $columns = [
            'Ação', 'Ganhos', 'Ganho (%)', 'Perdas', 'Perda (%)', 'Trades',
            'Resultado (%)', 'Perda Máx (%)', 'Ganho Máx (%)', 'Ganho Médio (%)', 'Volume Médio'
        ];

        $dados = [
            ['CCRO3', 12, '75,00%', 4, '25,00%', 16, '15,60%', '-1,90%', '6,06%', '0,97%', '8.291.363'],
            ['ELET3',  3, '80,00%', 3, '20,00%', 15, '8,14%', '-1,24%', '1,74%', '0,54%', '8.479.187'],
            ['RDOR3',  5, '76,19%', 5, '23,81%', 21, '18,98%', '-0,88%', '3,73%', '0,90%', '5.694.852'],
            ['SBSP3',  4, '73,33%', 4, '26,67%', 15, '8,45%', '-2,46%', '3,00%', '0,56%', '3.590.880'],
        ];

        $callback = function () use ($columns, $dados) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns, ';');
            foreach ($dados as $linha) {
                fputcsv($file, $linha, ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
