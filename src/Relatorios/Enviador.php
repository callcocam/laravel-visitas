<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Relatorios;

use Callcocam\Visitas\Agregador;
use Callcocam\Visitas\Mail\RelatorioDeVisitas;
use Callcocam\Visitas\Models\VisitaRelatorioEnvio;
use Callcocam\Visitas\Support\Periodo;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Descobre os relatórios que venceram e enfileira os e-mails, uma vez por
 * período (a tabela de envios tem unicidade por agendamento + fim do período).
 */
final class Enviador
{
    public function __construct(
        private readonly FonteDeAgendamentos $fonte,
        private readonly Agregador $agregador,
    ) {}

    /**
     * @return list<array{nome: string, periodo: string, destinatarios: int}>
     */
    public function enviarVencidos(?CarbonInterface $agora = null): array
    {
        $agora ??= now();
        $enviados = [];
        $agregou = false;

        foreach ($this->fonte->todos() as $agendamento) {
            if (! $agendamento->ativo || $agendamento->destinatarios === []) {
                continue;
            }

            $vencimento = Vencimento::vencido($agendamento, $agora);

            if ($vencimento === null) {
                continue;
            }

            $periodo = $vencimento['periodo'];

            if (! $this->reservar($agendamento, $periodo, $agora)) {
                continue;
            }

            // Garante que as contagens do período estejam atualizadas antes de montar o e-mail.
            if (! $agregou) {
                $this->agregador->agregar(limpar: false);
                $agregou = true;
            }

            $enfileirados = 0;

            foreach ($agendamento->destinatarios as $destinatario) {
                try {
                    Mail::to($destinatario['email'])->send(new RelatorioDeVisitas(
                        $agendamento->nome,
                        $agendamento->site,
                        $periodo->inicio->format('Y-m-d'),
                        $periodo->fim->format('Y-m-d'),
                        $agendamento->frequencia->value,
                        $destinatario['token'],
                    ));
                    $enfileirados++;
                } catch (Throwable $e) {
                    report($e);
                }
            }

            if ($enfileirados === 0) {
                // Nada saiu: libera o período para uma nova tentativa.
                VisitaRelatorioEnvio::query()
                    ->where('chave', $agendamento->chave)
                    ->where('periodo_fim', $periodo->fim->format('Y-m-d'))
                    ->delete();

                continue;
            }

            VisitaRelatorioEnvio::query()
                ->where('chave', $agendamento->chave)
                ->where('periodo_fim', $periodo->fim->format('Y-m-d'))
                ->update(['destinatarios' => $enfileirados]);

            $enviados[] = [
                'nome' => $agendamento->nome,
                'periodo' => RotuloDePeriodo::gerar($agendamento->frequencia, $periodo),
                'destinatarios' => $enfileirados,
            ];
        }

        return $enviados;
    }

    /** Marca o período como enviado; falso se outro processo já o fez. */
    private function reservar(Agendamento $agendamento, Periodo $periodo, CarbonInterface $agora): bool
    {
        try {
            VisitaRelatorioEnvio::query()->create([
                'chave' => $agendamento->chave,
                'periodo_inicio' => $periodo->inicio->format('Y-m-d'),
                'periodo_fim' => $periodo->fim->format('Y-m-d'),
                'destinatarios' => 0,
                'enviado_em' => $agora->format('Y-m-d H:i:s'),
            ]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }
}
