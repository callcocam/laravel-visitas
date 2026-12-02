<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Mail;

use Callcocam\Visitas\Relatorios\ConstrutorDeRelatorio;
use Callcocam\Visitas\Relatorios\Frequencia;
use Callcocam\Visitas\Relatorios\RotuloDePeriodo;
use Callcocam\Visitas\Support\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

/**
 * Relatório de visitas por e-mail (Markdown, pt_BR). Os números são montados
 * na hora do envio, a partir das contagens agregadas. Guarda só dados simples
 * (texto), então serializa bem na fila.
 */
final class RelatorioDeVisitas extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $nome,
        public readonly ?string $site,
        public readonly string $inicio,
        public readonly string $fim,
        public readonly ?string $frequencia = null,
        /** Token do destinatário, para o link de cancelamento (agendamentos do banco). */
        public readonly ?string $token = null,
    ) {
        if ($conexao = config('visitas.relatorios.fila.conexao')) {
            $this->onConnection((string) $conexao);
        }

        if ($fila = config('visitas.relatorios.fila.nome')) {
            $this->onQueue((string) $fila);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Visitas — '.$this->nomeDoSite().' — '.$this->rotulo());
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'visitas::emails.relatorio',
            with: [
                'nome' => $this->nome,
                'nomeDoSite' => $this->nomeDoSite(),
                'rotulo' => $this->rotulo(),
                'dados' => app(ConstrutorDeRelatorio::class)->construir($this->site, $this->periodo()),
                'linkCancelar' => $this->linkCancelar(),
            ],
        );
    }

    public function headers(): Headers
    {
        $link = $this->linkCancelar();

        return new Headers(text: $link === null ? [] : [
            'List-Unsubscribe' => '<'.$link.'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    private function periodo(): Periodo
    {
        return new Periodo(CarbonImmutable::parse($this->inicio), CarbonImmutable::parse($this->fim));
    }

    private function rotulo(): string
    {
        return RotuloDePeriodo::gerar($this->frequencia === null ? null : Frequencia::from($this->frequencia), $this->periodo());
    }

    private function nomeDoSite(): string
    {
        return $this->site ?? 'todos os sites';
    }

    private function linkCancelar(): ?string
    {
        if ($this->token === null || ! config('visitas.relatorios.rota_cancelar', true)) {
            return null;
        }

        return URL::signedRoute('visitas.relatorio.cancelar', ['token' => $this->token]);
    }
}
