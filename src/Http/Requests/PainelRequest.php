<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Requests;

use Callcocam\Visitas\Painel\Filtros;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Valida os parâmetros da API: periodo, inicio, fim, site e blocos.
 */
final class PainelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a autorização é do middleware AutorizarPainel e do PainelDados
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'periodo' => ['nullable', 'string', 'in:'.implode(',', Filtros::PERIODOS)],
            'inicio' => ['nullable', 'required_if:periodo,personalizado', 'date_format:Y-m-d'],
            'fim' => ['nullable', 'required_if:periodo,personalizado', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'site' => ['nullable', 'string', 'max:100'],
            'blocos' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            try {
                $this->filtros();
            } catch (\InvalidArgumentException $e) {
                $validator->errors()->add('periodo', $e->getMessage());
            }
        }];
    }

    public function filtros(): Filtros
    {
        /** @var array<string, mixed> $dados */
        $dados = $this->only(['periodo', 'inicio', 'fim', 'site', 'blocos']);

        return Filtros::deArray($dados, (string) config('visitas.painel.periodo_padrao', '7'));
    }
}
