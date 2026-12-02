<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Controllers;

use Callcocam\Visitas\Models\VisitaRelatorioDestinatario;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Cancelamento sem login. GET mostra uma confirmação (leitores de e-mail e
 * antivírus abrem links, então GET não cancela); POST cancela, e é o que o
 * "um clique" do cabeçalho List-Unsubscribe usa.
 */
final class CancelarRelatorioController
{
    public function __invoke(Request $request, string $token): Response
    {
        $destinatario = VisitaRelatorioDestinatario::query()->with('relatorio')->where('token', $token)->first();

        if ($destinatario === null) {
            return $this->pagina('Link já utilizado', 'Este link não é mais válido: o seu e-mail provavelmente já foi removido deste relatório.');
        }

        $nome = $destinatario->relatorio->nome;

        if ($request->isMethod('post')) {
            $destinatario->delete();

            return $this->pagina('Pronto', 'Você não receberá mais o relatório "'.$nome.'".');
        }

        $acao = e($request->fullUrl());

        return $this->pagina(
            'Parar de receber o relatório?',
            'Você deixará de receber o relatório "'.$nome.'" no e-mail '.$destinatario->email.'.',
            '<form method="post" action="'.$acao.'"><button type="submit">Parar de receber</button></form>',
        );
    }

    private function pagina(string $titulo, string $texto, string $extra = ''): Response
    {
        $html = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<meta name="robots" content="noindex"><title>'.e($titulo).'</title>'
            .'<style>body{font-family:system-ui,sans-serif;max-width:32rem;margin:4rem auto;padding:0 1rem;color:#222}'
            .'button{font-size:1rem;padding:.6rem 1.2rem;border:0;border-radius:.4rem;background:#222;color:#fff;cursor:pointer}</style>'
            .'</head><body><h1>'.e($titulo).'</h1><p>'.e($texto).'</p>'.$extra.'</body></html>';

        return new Response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
