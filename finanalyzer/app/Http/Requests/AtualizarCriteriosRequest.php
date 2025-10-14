<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AtualizarCriteriosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ganho_min_percent'        => ['required','numeric','min:0','max:100'],
            'trades_min'               => ['required','integer','min:1'],
            'exigir_resultado_positivo'=> ['required','boolean'],
            'perda_max_percent'        => ['required','numeric','min:0','max:100'],
            'ganho_medio_min_percent'  => ['required','numeric','min:0','max:100'],
            'volume_medio_min'         => ['required','integer','min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'ganho_min_percent.*'       => 'Ganho mínimo (%) deve estar entre 0 e 100.',
            'perda_max_percent.*'       => 'Perda máxima (%) deve estar entre 0 e 100.',
            'ganho_medio_min_percent.*' => 'Ganho médio mínimo (%) deve estar entre 0 e 100.',
            'trades_min.min'            => 'Trades mínimos deve ser ao menos 1.',
            'volume_medio_min.min'      => 'Volume médio mínimo não pode ser negativo.',
        ];
    }
}
