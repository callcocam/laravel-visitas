<?php

use Callcocam\Visitas\Mail\RelatorioDeVisitas;
use Callcocam\Visitas\Models\Visita;
use Callcocam\Visitas\Models\VisitaRelatorio;
use Callcocam\Visitas\Models\VisitaRelatorioDestinatario;
use Callcocam\Visitas\Models\VisitaRelatorioEnvio;
use Callcocam\Visitas\Models\VisitaTotal;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

function semanalDaConfig(array $extra = []): void
{
    config(['visitas.relatorios.agendamentos' => [$extra + [
        'nome' => 'NoAzul semanal', 'site' => 'noazul', 'frequencia' => 'semanal', 'dia_da_semana' => 1,
        'hora' => 8, 'destinatarios' => ['dono@exemplo.com', 'socio@exemplo.com'],
    ]]]);
}

function agoraEm(string $quando): void
{
    test()->travelTo(Carbon::parse($quando, 'America/Sao_Paulo'));
}

describe('agendamento pela config', function () {
    beforeEach(fn () => Mail::fake());

    it('envia na hora certa para cada destinatário, uma mensagem por pessoa', function () {
        semanalDaConfig();
        agoraEm('2026-12-07 08:05'); // segunda

        $this->artisan('visitas:relatorio-enviar')->expectsOutputToContain('2 destinatário(s)')->assertSuccessful();

        Mail::assertQueued(RelatorioDeVisitas::class, 2);
        Mail::assertQueued(RelatorioDeVisitas::class, fn ($m) => $m->hasTo('dono@exemplo.com') && $m->site === 'noazul' && $m->inicio === '2026-11-30' && $m->fim === '2026-12-06');
        Mail::assertQueued(RelatorioDeVisitas::class, fn ($m) => $m->hasTo('socio@exemplo.com'));
    });

    it('não envia duas vezes o mesmo período, nem em execuções seguidas nem em paralelo', function () {
        semanalDaConfig();
        agoraEm('2026-12-07 08:05');

        $this->artisan('visitas:relatorio-enviar');
        $this->artisan('visitas:relatorio-enviar')->expectsOutputToContain('Nenhum relatório vencido');
        agoraEm('2026-12-07 15:00');
        $this->artisan('visitas:relatorio-enviar');

        Mail::assertQueued(RelatorioDeVisitas::class, 2);
        expect(VisitaRelatorioEnvio::count())->toBe(1)
            ->and(VisitaRelatorioEnvio::first()->destinatarios)->toBe(2);
    });

    it('envia de novo na semana seguinte', function () {
        semanalDaConfig();
        agoraEm('2026-12-07 08:05');
        $this->artisan('visitas:relatorio-enviar');
        agoraEm('2026-12-14 08:05');
        $this->artisan('visitas:relatorio-enviar');

        Mail::assertQueued(RelatorioDeVisitas::class, 4);
        Mail::assertQueued(RelatorioDeVisitas::class, fn ($m) => $m->fim === '2026-12-13');
    });

    it('não envia antes da hora nem fora do dia', function () {
        semanalDaConfig();
        agoraEm('2026-12-09 08:05'); // quarta

        $this->artisan('visitas:relatorio-enviar')->expectsOutputToContain('Nenhum relatório vencido');

        Mail::assertNothingQueued();
    });

    it('respeita o fuso do agendamento', function () {
        semanalDaConfig(['frequencia' => 'diaria', 'fuso' => 'Asia/Tokyo']);
        // 11:00 UTC = 08:00 em SP, mas 20:00 em Tóquio: o disparo de 08:00 JST foi 12h antes (ainda dentro de 24h)
        $this->travelTo(Carbon::parse('2026-12-07 11:00:00', 'UTC'));
        $this->artisan('visitas:relatorio-enviar');

        Mail::assertQueued(RelatorioDeVisitas::class, fn ($m) => $m->fim === '2026-12-06');
    });

    it('mensal: dia 1 envia o mês anterior, inclusive na virada do ano', function () {
        semanalDaConfig(['frequencia' => 'mensal', 'dia_do_mes' => 1]);
        agoraEm('2027-01-01 08:10');

        $this->artisan('visitas:relatorio-enviar');

        Mail::assertQueued(RelatorioDeVisitas::class, fn ($m) => $m->inicio === '2026-12-01' && $m->fim === '2026-12-31');
    });

    it('ignora agendamentos inativos ou sem destinatários', function () {
        semanalDaConfig(['ativo' => false]);
        agoraEm('2026-12-07 08:05');
        $this->artisan('visitas:relatorio-enviar');

        semanalDaConfig(['destinatarios' => []]);
        $this->artisan('visitas:relatorio-enviar');

        Mail::assertNothingQueued();
    });

    it('valida a config: e-mails inválidos e excedentes são ignorados, linha torta não derruba as outras', function () {
        config(['visitas.relatorios.max_destinatarios' => 2, 'visitas.relatorios.agendamentos' => [
            ['nome' => '', 'destinatarios' => ['x@x.com']],
            ['nome' => 'Torto', 'frequencia' => 'quinzenal', 'destinatarios' => ['x@x.com']],
            ['nome' => 'Bom', 'site' => 'a', 'frequencia' => 'diaria', 'hora' => 8, 'destinatarios' => ['a@x.com', 'A@x.com', 'ruim', 'b@x.com', 'c@x.com']],
        ]]);
        agoraEm('2026-12-07 08:05');

        $this->artisan('visitas:relatorio-enviar')->assertSuccessful();

        Mail::assertQueued(RelatorioDeVisitas::class, 2);
        Mail::assertNotQueued(RelatorioDeVisitas::class, fn ($m) => $m->hasTo('c@x.com') || $m->hasTo('ruim'));
    });

    it('se nada puder ser enfileirado, libera o período para tentar de novo', function () {
        semanalDaConfig();
        agoraEm('2026-12-07 08:05');
        Mail::shouldReceive('to')->andThrow(new RuntimeException('fila fora do ar'));

        $this->artisan('visitas:relatorio-enviar')->assertSuccessful();

        expect(VisitaRelatorioEnvio::count())->toBe(0);
    });
});

it('enfileira de verdade na fila padrão do Laravel (SendQueuedMailable)', function () {
    Queue::fake();
    config(['visitas.relatorios.fila.nome' => 'emails']);
    semanalDaConfig();
    agoraEm('2026-12-07 08:05');

    $this->artisan('visitas:relatorio-enviar')->assertSuccessful();

    Queue::assertPushedOn('emails', SendQueuedMailable::class);
    Queue::assertPushed(SendQueuedMailable::class, 2);
});

it('agrega as contagens antes de montar o relatório', function () {
    Mail::fake();
    semanalDaConfig();
    agoraEm('2026-12-07 08:05');
    Visita::create(['site_key' => 'noazul', 'dia' => '2026-12-03', 'visitado_em' => '2026-12-03 10:00:00', 'caminho' => '/', 'dispositivo' => 'celular', 'pais' => 'BR', 'visitante' => 'v1']);

    $this->artisan('visitas:relatorio-enviar');

    expect(VisitaTotal::where('dia', '2026-12-03')->first()?->visualizacoes)->toBe(1);
});

describe('agendamento no banco e comandos', function () {
    it('cria, lista e remove', function () {
        $this->artisan('visitas:relatorio-agendar', [
            'nome' => 'Rastro mensal', '--site' => 'rastro', '--frequencia' => 'mensal', '--dia-do-mes' => 5,
            '--hora' => 9, '--para' => ['a@x.com,b@x.com', 'c@x.com'],
        ])->expectsOutputToContain('agendado')->assertSuccessful();

        $r = VisitaRelatorio::first();
        expect([$r->nome, $r->site_key, $r->frequencia, $r->dia_do_mes, $r->hora, $r->fuso, $r->ativo])
            ->toBe(['Rastro mensal', 'rastro', 'mensal', 5, 9, 'America/Sao_Paulo', true])
            ->and($r->id)->toHaveLength(26)
            ->and($r->destinatarios)->toHaveCount(3)
            ->and($r->destinatarios->pluck('token')->unique())->toHaveCount(3);

        $this->artisan('visitas:relatorio-listar', ['--emails' => true])
            ->expectsOutputToContain('Rastro mensal')
            ->assertSuccessful();

        $this->artisan('visitas:relatorio-remover', ['agendamento' => 'Rastro mensal', '--para' => ['b@x.com']])->assertSuccessful();
        expect($r->destinatarios()->pluck('email')->all())->toBe(['a@x.com', 'c@x.com']);

        $this->artisan('visitas:relatorio-remover', ['agendamento' => $r->id, '--force' => true])->assertSuccessful();
        expect(VisitaRelatorio::count())->toBe(0)
            ->and(VisitaRelatorioDestinatario::count())->toBe(0);
    });

    it('recusa dados inválidos', function (array $args, string $mensagem) {
        $this->artisan('visitas:relatorio-agendar', ['nome' => 'X'] + $args)->expectsOutputToContain($mensagem)->assertFailed();

        expect(VisitaRelatorio::count())->toBe(0);
    })->with([
        'e-mail inválido' => [['--para' => ['nao-e-email']], 'inválido'],
        'sem destinatário' => [[], 'ao menos um destinatário'],
        'frequência' => [['--frequencia' => 'anual', '--para' => ['a@x.com']], 'Frequência inválida'],
        'hora' => [['--hora' => 25, '--para' => ['a@x.com']], '--hora'],
        'fuso' => [['--fuso' => 'Marte/Olympus', '--para' => ['a@x.com']], 'Fuso horário inválido'],
        'dia da semana' => [['--dia-da-semana' => 8, '--para' => ['a@x.com']], '--dia-da-semana'],
    ]);

    it('limita os destinatários por agendamento (padrão 10, configurável)', function () {
        $onze = array_map(fn ($i) => "p{$i}@x.com", range(1, 11));

        $this->artisan('visitas:relatorio-agendar', ['nome' => 'Muitos', '--para' => $onze])->expectsOutputToContain('Máximo de 10')->assertFailed();

        config(['visitas.relatorios.max_destinatarios' => 11]);
        $this->artisan('visitas:relatorio-agendar', ['nome' => 'Muitos', '--para' => $onze])->assertSuccessful();
        expect(VisitaRelatorio::first()->destinatarios)->toHaveCount(11);
    });

    it('não aceita nome repetido nem destinatário duplicado', function () {
        $this->artisan('visitas:relatorio-agendar', ['nome' => 'Um', '--para' => ['a@x.com', 'A@X.com']])->assertSuccessful();
        $this->artisan('visitas:relatorio-agendar', ['nome' => 'Um', '--para' => ['b@x.com']])->expectsOutputToContain('Já existe')->assertFailed();

        expect(VisitaRelatorio::first()->destinatarios)->toHaveCount(1);
    });

    it('envia os do banco com o token de cancelamento de cada pessoa e não antes da criação', function () {
        Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-07 09:00', 'America/Sao_Paulo'));
        $this->artisan('visitas:relatorio-agendar', ['nome' => 'Diário', '--frequencia' => 'diaria', '--hora' => 8, '--para' => ['a@x.com', 'b@x.com']])->assertSuccessful();

        // criado às 09:00: o disparo das 08:00 de hoje já passou, não retroage
        $this->artisan('visitas:relatorio-enviar')->expectsOutputToContain('Nenhum relatório vencido');
        Mail::assertNothingQueued();

        $this->travelTo(Carbon::parse('2026-12-08 08:02', 'America/Sao_Paulo'));
        $this->artisan('visitas:relatorio-enviar')->assertSuccessful();

        Mail::assertQueued(RelatorioDeVisitas::class, 2);
        $tokens = [];
        Mail::assertQueued(RelatorioDeVisitas::class, function ($m) use (&$tokens) {
            $tokens[] = $m->token;

            return true;
        });
        expect(array_filter(array_unique($tokens)))->toHaveCount(2);
    });

    it('o comando de listar funciona sem nada agendado e mostra os da config', function () {
        $this->artisan('visitas:relatorio-listar')->expectsOutputToContain('Nenhum relatório agendado')->assertSuccessful();

        semanalDaConfig();
        $this->artisan('visitas:relatorio-listar')->expectsOutputToContain('NoAzul semanal')->assertSuccessful();
    });

    it('remover avisa quando não encontra', function () {
        $this->artisan('visitas:relatorio-remover', ['agendamento' => 'nada'])->assertFailed();
    });
});

describe('comando manual visitas:relatorio', function () {
    it('enfileira para os destinatários informados, sem registrar o período como enviado', function () {
        Mail::fake();
        agoraEm('2026-12-08 10:00');

        $this->artisan('visitas:relatorio', ['--para' => 'a@x.com,b@x.com', '--site' => 'noazul', '--periodo' => 'semanal'])
            ->expectsOutputToContain('01/12/2026 a 07/12/2026')
            ->assertSuccessful();

        Mail::assertQueued(RelatorioDeVisitas::class, 2);
        Mail::assertQueued(RelatorioDeVisitas::class, fn ($m) => $m->site === 'noazul' && $m->inicio === '2026-12-01' && $m->fim === '2026-12-07');
        expect(VisitaRelatorioEnvio::count())->toBe(0);
    });

    it('aceita número de dias e envia na hora com --agora', function () {
        Mail::fake();
        agoraEm('2026-12-08 10:00');

        $this->artisan('visitas:relatorio', ['--para' => 'a@x.com', '--periodo' => '3', '--agora' => true])->assertSuccessful();

        Mail::assertSent(RelatorioDeVisitas::class, fn ($m) => $m->inicio === '2026-12-05' && $m->fim === '2026-12-07');
    });

    it('exige destino válido e período conhecido', function () {
        Mail::fake();

        $this->artisan('visitas:relatorio')->assertFailed();
        $this->artisan('visitas:relatorio', ['--para' => 'ruim'])->assertFailed();
        $this->artisan('visitas:relatorio', ['--para' => 'a@x.com', '--periodo' => 'anual'])->assertFailed();

        Mail::assertNothingQueued();
    });
});
