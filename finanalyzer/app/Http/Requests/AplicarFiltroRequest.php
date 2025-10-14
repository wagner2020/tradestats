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
    }

    /**
     * Regras de validação.
     */
    public function rules(): array
    {
        return [
            'lado'        => ['required', Rule::in(['COMPRA', 'VENDA'])],
            'data_inicio' => ['required', 'date'],
            'data_fim'    => ['required', 'date', 'after_or_equal:data_inicio'],
            'x_percent'   => ['required', 'numeric', 'min:0', 'max:100'], // variação %
            'tickers'     => ['required', 'array', 'min:1', 'max:10'],
            'tickers.*'   => ['string', 'max:20', 'regex:/^[A-Z0-9.]+$/'],
        ];
    }

    /**
     * Mensagens personalizadas.
     */
    public function messages(): array
    {
        return [
            'lado.required'        => 'O campo lado é obrigatório.',
            'data_inicio.required' => 'Informe a data inicial.',
            'data_fim.required'    => 'Informe a data final.',
            'data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
            'x_percent.required'   => 'Informe a variação percentual.',
            'tickers.required'     => 'Informe ao menos um ticker.',
            'tickers.*.regex'      => 'Cada ticker deve conter apenas letras, números ou ponto.',
        ];
    }
}
