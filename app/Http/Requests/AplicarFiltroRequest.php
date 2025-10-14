<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AplicarFiltroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza os campos antes da validação.
     */
    protected function prepareForValidation(): void
    {
        // garantir lado em maiúsculas
        if ($this->has('lado')) {
            $this->merge(['lado' => strtoupper(trim((string) $this->input('lado')))]);
        }

        // aceitar tickers como "PETR4,VALE3" ou como array
        $tickers = $this->input('tickers');

        if (is_string($tickers)) {
            $tickers = array_map(
                fn ($t) => strtoupper(trim($t)),
                explode(',', $tickers)
            );
        }

        if (is_array($tickers)) {
            // limpar, upper, únicos e sem vazios
            $tickers = array_values(array_unique(array_filter(array_map(
                fn ($t) => strtoupper(trim((string) $t)),
                $tickers
            ))));
        }

        if (!empty($tickers)) {
            $this->merge(['tickers' => $tickers]);
        }

        // dentro de prepareForValidation(), ao final:
        if ($this->filled(['data_inicio','data_fim'])) {
            try {
                $ini = \Carbon\Carbon::parse($this->input('data_inicio'))->startOfDay();
                $fim = \Carbon\Carbon::parse($this->input('data_fim'))->endOfDay();
                $dias = $ini->diffInDays($fim);
                $this->merge(['_range_dias' => $dias]);
            } catch (\Throwable $e) {
                // ignora, regras de date já pegam erro
            }
        }
    }

    /**
     * Regras de validação.
     */
    public function rules(): array
    {
        return [
            'lado'        => ['required', Rule::in(['COMPRA','VENDA'])],
            'data_inicio' => ['required','date'],
            'data_fim'    => ['required','date','after_or_equal:data_inicio'],
            'x_percent'   => ['required','numeric','min:0','max:100'],
            'tickers'     => ['required','array','min:1','max:10'], // 👈 máx. 10
            'tickers.*'   => ['required','string','max:20','regex:/^[A-Z0-9.]+$/'],
            '_range_dias' => ['nullable','numeric','max:365'],       // 👈 ≤ 1 ano
        ];
    }

    public function messages(): array
    {
        return [
            'tickers.max'     => 'Selecione no máximo 10 ativos por vez.',
            '_range_dias.max' => 'O período não pode ultrapassar 365 dias.',
            'tickers.*.regex' => 'Cada ticker deve conter apenas A–Z, 0–9 e ponto.',
            'data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ];
    }

}
