<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Relatorios;

use Callcocam\Visitas\Models\VisitaRelatorio;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Reúne os agendamentos da config e os do banco numa só lista.
 */
final class FonteDeAgendamentos
{
    public function __construct(private readonly Repository $config) {}

    public function maxDestinatarios(): int
    {
        return max(1, (int) $this->config->get('visitas.relatorios.max_destinatarios', 10));
    }

    /**
     * @return list<Agendamento>
     */
    public function todos(): array
    {
        return [...$this->daConfig(), ...$this->doBanco()];
    }

    /**
     * @return list<Agendamento>
     */
    public function daConfig(): array
    {
        $agendamentos = [];

        foreach ((array) $this->config->get('visitas.relatorios.agendamentos', []) as $indice => $linha) {
            try {
                $agendamentos[] = $this->deArray(is_array($linha) ? $linha : [], $indice);
            } catch (Throwable $e) {
                // Uma linha torta na config não pode derrubar os outros relatórios.
                report($e);
            }
        }

        return $agendamentos;
    }

    /**
     * @return list<Agendamento>
     */
    public function doBanco(): array
    {
        $agendamentos = [];

        foreach (VisitaRelatorio::query()->with('destinatarios')->orderBy('nome')->get() as $r) {
            $agendamentos[] = new Agendamento(
                chave: 'banco:'.$r->id,
                nome: $r->nome,
                site: $r->site_key,
                frequencia: Frequencia::from($r->frequencia),
                diaDaSemana: $r->dia_da_semana,
                diaDoMes: $r->dia_do_mes,
                hora: $r->hora,
                fuso: $r->fuso,
                destinatarios: $r->destinatarios->map(fn ($d): array => ['email' => $d->email, 'token' => $d->token])->values()->all(),
                ativo: $r->ativo,
                criadoEm: CarbonImmutable::parse($r->criado_em, (string) config('app.timezone', 'UTC')),
                origem: 'banco',
            );
        }

        return $agendamentos;
    }

    /**
     * @param  array<array-key, mixed>  $linha
     */
    private function deArray(array $linha, int|string $indice): Agendamento
    {
        $nome = trim((string) ($linha['nome'] ?? ''));

        if ($nome === '') {
            throw new InvalidArgumentException("visitas.relatorios.agendamentos[{$indice}]: informe o nome.");
        }

        $erro = fn (string $mensagem): InvalidArgumentException => new InvalidArgumentException("Relatório \"{$nome}\": {$mensagem}");

        $hora = (int) ($linha['hora'] ?? 8);
        $diaDaSemana = (int) ($linha['dia_da_semana'] ?? 1);
        $diaDoMes = (int) ($linha['dia_do_mes'] ?? 1);
        $fuso = (string) ($linha['fuso'] ?? 'America/Sao_Paulo');

        if ($hora < 0 || $hora > 23) {
            throw $erro('hora deve ir de 0 a 23.');
        }

        if ($diaDaSemana < 1 || $diaDaSemana > 7) {
            throw $erro('dia_da_semana deve ir de 1 (segunda) a 7 (domingo).');
        }

        if ($diaDoMes < 1 || $diaDoMes > 31) {
            throw $erro('dia_do_mes deve ir de 1 a 31.');
        }

        if (! in_array($fuso, timezone_identifiers_list(), true)) {
            throw $erro("fuso inválido: {$fuso}.");
        }

        $emails = Destinatarios::normalizar((array) ($linha['destinatarios'] ?? []), $this->maxDestinatarios());

        if ($emails['invalidos'] !== [] || $emails['excedentes'] !== []) {
            report($erro('e-mails ignorados (inválidos: '.implode(', ', $emails['invalidos']).'; acima do limite: '.implode(', ', $emails['excedentes']).').'));
        }

        $site = isset($linha['site']) && trim((string) $linha['site']) !== '' ? trim((string) $linha['site']) : null;

        return new Agendamento(
            chave: 'config:'.Str::slug($nome),
            nome: $nome,
            site: $site,
            frequencia: Frequencia::interpretar((string) ($linha['frequencia'] ?? 'semanal')),
            diaDaSemana: $diaDaSemana,
            diaDoMes: $diaDoMes,
            hora: $hora,
            fuso: $fuso,
            destinatarios: array_map(fn (string $email): array => ['email' => $email, 'token' => null], $emails['validos']),
            ativo: (bool) ($linha['ativo'] ?? true),
            origem: 'config',
        );
    }
}
