<?php

declare(strict_types=1);

namespace Callcocam\Visitas;

use Callcocam\Visitas\Models\Visita;
use Callcocam\Visitas\Models\VisitaDiaria;
use Callcocam\Visitas\Models\VisitaTotal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Str;

/**
 * Soma as visitas brutas em contagens diárias e apaga as brutas antigas.
 *
 * Idempotente: recalcula do zero cada dia que processa, a partir das brutas.
 * Reprocessa sempre hoje e ontem (as visitas chegam durante o dia, e jobs de
 * fila podem atrasar) e qualquer dia bruto que ainda não tenha sido somado.
 * Só apaga dias inteiros, e só depois de somá-los.
 */
final class Agregador
{
    public function __construct(private readonly Repository $config) {}

    /**
     * @return array{dias: int, linhas: int, removidas: int}
     */
    public function agregar(?int $reterDias = null, bool $limpar = true): array
    {
        $hoje = CarbonImmutable::instance(now())->startOfDay();
        $recentes = [$hoje->format('Y-m-d'), $hoje->subDay()->format('Y-m-d')];

        /** @var list<string> $diasBrutos */
        $diasBrutos = Visita::query()->toBase()->distinct()->orderBy('dia')->pluck('dia')
            ->map(fn ($dia): string => substr((string) $dia, 0, 10))->all();

        /** @var list<string> $jaSomados */
        $jaSomados = VisitaTotal::query()->toBase()->distinct()->pluck('dia')
            ->map(fn ($dia): string => substr((string) $dia, 0, 10))->all();

        $linhas = 0;
        $dias = 0;

        foreach ($diasBrutos as $dia) {
            if (! in_array($dia, $recentes, true) && in_array($dia, $jaSomados, true)) {
                continue;
            }

            $linhas += $this->agregarDia($dia);
            $dias++;
        }

        $removidas = 0;

        if ($limpar) {
            $reter = max(1, $reterDias ?? (int) $this->config->get('visitas.retencao_dias', 30));
            $limite = $hoje->subDays($reter)->format('Y-m-d');
            $removidas = Visita::query()->where('dia', '<', $limite)->delete();
        }

        return ['dias' => $dias, 'linhas' => $linhas, 'removidas' => $removidas];
    }

    private function agregarDia(string $dia): int
    {
        $diarias = Visita::query()->toBase()
            ->where('dia', $dia)
            ->selectRaw('site_key, caminho, origem, dispositivo, pais, regiao, cidade, count(*) as visualizacoes, count(distinct visitante) as visitantes_unicos')
            ->groupBy('site_key', 'caminho', 'origem', 'dispositivo', 'pais', 'regiao', 'cidade')
            ->get();

        $totais = Visita::query()->toBase()
            ->where('dia', $dia)
            ->selectRaw('site_key, count(*) as visualizacoes, count(distinct visitante) as visitantes_unicos')
            ->groupBy('site_key')
            ->get();

        $modelo = new VisitaDiaria;

        $modelo->getConnection()->transaction(function () use ($dia, $diarias, $totais): void {
            VisitaDiaria::query()->where('dia', $dia)->delete();
            VisitaTotal::query()->where('dia', $dia)->delete();

            foreach ($diarias->chunk(500) as $grupo) {
                VisitaDiaria::query()->insert($grupo->map(fn ($linha): array => [
                    'id' => (string) Str::ulid(),
                    'dia' => $dia,
                    'site_key' => $linha->site_key,
                    'caminho' => $linha->caminho,
                    'origem' => $linha->origem ?? '(direto)',
                    'dispositivo' => $linha->dispositivo,
                    'pais' => $linha->pais ?: 'desconhecido',
                    'regiao' => $linha->regiao ?? '',
                    'cidade' => $linha->cidade ?? '',
                    'visualizacoes' => (int) $linha->visualizacoes,
                    'visitantes_unicos' => (int) $linha->visitantes_unicos,
                ])->all());
            }

            VisitaTotal::query()->insert($totais->map(fn ($linha): array => [
                'id' => (string) Str::ulid(),
                'dia' => $dia,
                'site_key' => $linha->site_key,
                'visualizacoes' => (int) $linha->visualizacoes,
                'visitantes_unicos' => (int) $linha->visitantes_unicos,
            ])->all());
        });

        return $diarias->count();
    }
}
