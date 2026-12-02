<?php

use Callcocam\Visitas\Geo\ResolvedorPorBaseLocal;
use Callcocam\Visitas\Geo\ResolvedorPorCabecalhos;

return [

    /*
    |--------------------------------------------------------------------------
    | Ativo
    |--------------------------------------------------------------------------
    |
    | Liga/desliga a coleta inteira. Útil para desligar em ambiente local ou de
    | testes (VISITAS_ATIVO=false). As consultas continuam funcionando.
    |
    */

    'ativo' => (bool) env('VISITAS_ATIVO', true),

    /*
    |--------------------------------------------------------------------------
    | Migrations
    |--------------------------------------------------------------------------
    |
    | Com true o pacote carrega as próprias migrations. Ponha false se preferir
    | publicá-las (php artisan vendor:publish --tag=visitas-migrations) e
    | editá-las na aplicação.
    |
    */

    'rodar_migrations' => (bool) env('VISITAS_RODAR_MIGRATIONS', true),

    /*
    |--------------------------------------------------------------------------
    | Conexão do banco
    |--------------------------------------------------------------------------
    |
    | Conexão usada pelas tabelas do pacote. Null usa a conexão padrão da app.
    |
    */

    'conexao' => env('VISITAS_DB_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Site (multiempresa)
    |--------------------------------------------------------------------------
    |
    | Cada visita é gravada com um `site_key`, para separar sites ou empresas.
    |
    | - chave:        valor fixo usado quando nenhum resolvedor devolve nada.
    | - resolvedor:   classe (string) que implementa
    |                 Callcocam\Visitas\Contracts\ResolvedorDeSite. Closures não
    |                 cabem aqui (quebram `config:cache`); para closure use, num
    |                 service provider: Visitas::resolverSiteUsando(fn ($request) => ...).
    | - dominio_base: usado pelo SubdominioResolvedor que acompanha o pacote.
    |                 Com dominio_base = "rastro.support", a visita em
    |                 "acme.rastro.support" vira o site "acme".
    |
    */

    'site' => [
        'chave' => env('VISITAS_SITE', 'padrao'),
        'resolvedor' => null,
        'dominio_base' => env('VISITAS_DOMINIO_BASE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Fila
    |--------------------------------------------------------------------------
    |
    | Com `ativa` = true a gravação vai para a fila e não pesa na resposta.
    | O IP nunca entra no job: o hash do visitante é calculado antes.
    | Sem fila, a gravação já acontece depois que a resposta foi enviada
    | (terminate do middleware).
    |
    */

    'fila' => [
        'ativa' => (bool) env('VISITAS_FILA', false),
        'conexao' => env('VISITAS_FILA_CONEXAO'),
        'nome' => env('VISITAS_FILA_NOME'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retenção
    |--------------------------------------------------------------------------
    |
    | Dias que as visitas brutas ficam no banco. O comando `visitas:agregar`
    | apaga as mais antigas depois de somá-las nas tabelas diárias.
    |
    */

    'retencao_dias' => (int) env('VISITAS_RETENCAO_DIAS', 30),

    /*
    |--------------------------------------------------------------------------
    | Privacidade
    |--------------------------------------------------------------------------
    |
    | - respeitar_dnt:        não conta quem envia `DNT: 1`.
    | - respeitar_gpc:        não conta quem envia `Sec-GPC: 1`.
    | - ignorar_autenticados: não conta usuários logados.
    | - sal:                  segredo do hash diário do visitante. Vazio usa a
    |                         APP_KEY. Troque em um site específico se quiser
    |                         que o mesmo visitante não seja ligável entre apps.
    |
    */

    'privacidade' => [
        'respeitar_dnt' => (bool) env('VISITAS_RESPEITAR_DNT', true),
        'respeitar_gpc' => (bool) env('VISITAS_RESPEITAR_GPC', true),
        'ignorar_autenticados' => (bool) env('VISITAS_IGNORAR_AUTENTICADOS', false),
        'sal' => env('VISITAS_SAL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | O que não contar
    |--------------------------------------------------------------------------
    |
    | - caminhos:   padrões de Request::is() (sem "/" inicial).
    | - extensoes:  caminhos que terminam nessas extensões (assets).
    | - referrers:  domínios que não valem como origem (o seu próprio, por
    |               exemplo). O host da própria requisição já é ignorado.
    |               Casa o domínio e seus subdomínios.
    |
    */

    'ignorar' => [
        'caminhos' => [
            'admin', 'admin/*',
            'api/*',
            'up',
            'horizon', 'horizon/*',
            'telescope', 'telescope/*',
            'livewire/*',
            'sanctum/*',
            'build/*',
            'storage/*',
            '_debugbar/*',
            '.well-known/*',
        ],
        'extensoes' => [
            'js', 'css', 'map', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'avif',
            'ico', 'woff', 'woff2', 'ttf', 'eot', 'txt', 'xml', 'json', 'webmanifest',
            'mp4', 'webm', 'mp3', 'pdf', 'zip',
        ],
        'referrers' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Robôs e crawlers
    |--------------------------------------------------------------------------
    |
    | Trechos (sem diferenciar maiúsculas) que, se aparecerem no User-Agent,
    | descartam a visita. User-Agent vazio também é descartado.
    |
    */

    'robos' => [
        'bot', 'crawl', 'spider', 'slurp', 'scrape', 'fetch', 'monitor', 'uptime',
        'headless', 'phantomjs', 'puppeteer', 'playwright', 'selenium',
        'lighthouse', 'gtmetrix', 'pingdom', 'pagespeed', 'chrome-lighthouse',
        'curl/', 'wget/', 'python-requests', 'python-urllib', 'go-http-client',
        'java/', 'okhttp', 'libwww', 'httpclient', 'guzzlehttp', 'axios/', 'node-fetch',
        'facebookexternalhit', 'whatsapp', 'telegrambot', 'twitterbot', 'linkedinbot',
        'discordbot', 'slackbot', 'skypeuripreview', 'embedly', 'bytespider',
        'ahrefs', 'semrush', 'mj12', 'dotbot', 'petalbot', 'yandex', 'baiduspider',
        'duckduckbot', 'applebot', 'gptbot', 'claudebot', 'ccbot', 'amazonbot',
    ],

    /*
    |--------------------------------------------------------------------------
    | Localização (país, estado e cidade)
    |--------------------------------------------------------------------------
    |
    | O IP NUNCA é gravado: a localização é descoberta no momento da visita e
    | só o resultado (país, região, cidade) entra no banco. Nenhum IP é enviado
    | a terceiros; a consulta é local ou vem de cabeçalho.
    |
    | - ativo:    desligue para gravar todas as visitas como "desconhecido".
    | - cidade:   grava também a cidade (desligado por padrão).
    | - completar: se a primeira fonte só sabe o país (ex.: Cloudflare no plano
    |             gratuito), as seguintes completam estado/cidade.
    | - fontes:   em ordem de prioridade. Cada uma implementa
    |             Callcocam\Visitas\Contracts\ResolvedorDeLocalizacao; ponha a
    |             sua própria para trocar ou acrescentar fontes.
    |
    | Valores gravados em `pais`: código ISO ("BR"), "local" (IP privado ou
    | loopback, comum em desenvolvimento) ou "desconhecido".
    |
    */

    'geo' => [
        'ativo' => (bool) env('VISITAS_GEO_ATIVO', true),
        'cidade' => (bool) env('VISITAS_GEO_CIDADE', false),
        'completar' => true,

        'fontes' => [
            ResolvedorPorCabecalhos::class,
            ResolvedorPorBaseLocal::class,
        ],

        /*
        | Cabeçalhos de CDN/proxy. `exigir_proxy_confiavel` (recomendado): só
        | confia neles se a requisição veio de um proxy configurado em
        | TrustProxies; sem isso, qualquer cliente poderia forjar o país.
        */
        'cabecalhos' => [
            'exigir_proxy_confiavel' => (bool) env('VISITAS_GEO_EXIGIR_PROXY_CONFIAVEL', true),
            'pais' => ['CF-IPCountry', 'CloudFront-Viewer-Country', 'X-Vercel-IP-Country', 'X-Country-Code'],
            // Cloudflare: ative "Add visitor location headers" (Managed Transforms).
            'regiao' => ['CF-Region-Code', 'CF-IPRegionCode', 'CloudFront-Viewer-Country-Region', 'X-Vercel-IP-Country-Region'],
            'cidade' => ['CF-IPCity', 'CloudFront-Viewer-City', 'X-Vercel-IP-City'],
        ],

        /*
        | Base local (sem rede): "dbip" (DB-IP Lite, CC-BY 4.0, sem chave) ou
        | "maxmind" (GeoLite2, exige conta e chave gratuitas). Atualize com
        | `php artisan visitas:baixar-base-geo`.
        */
        'base' => [
            'driver' => env('VISITAS_GEO_DRIVER', 'dbip'),
            'caminho' => env('VISITAS_GEO_BASE'), // vazio = storage/app/visitas/geo/base.mmdb
            'maxmind' => [
                'conta' => env('VISITAS_GEO_MAXMIND_CONTA'),
                'chave' => env('VISITAS_GEO_MAXMIND_CHAVE'),
            ],
            // Conferências do download antes de trocar a base em uso.
            'tamanho_minimo' => 5_000_000,
            'ips_de_verificacao' => ['8.8.8.8', '1.1.1.1', '200.160.2.3'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Modo de uso
    |--------------------------------------------------------------------------
    |
    | - local    (padrão) Este projeto coleta, guarda e mostra o painel. Sem API.
    | - coletor  Este projeto coleta e expõe a API de leitura assinada
    |            (`visitas.api`) para um hub (o SigaSmart) ler os números. O
    |            painel local pode ficar desligado (`visitas.painel.ativo`).
    |
    | O hub em si é o pacote callcocam/laravel-visitas-hub, instalado só no
    | projeto que centraliza a leitura. Combinações inválidas (por exemplo
    | coletor sem API, ou API sem segredo) param a aplicação na inicialização
    | com uma mensagem dizendo o que ajustar.
    |
    */

    'modo' => env('VISITAS_MODO', 'local'),

    /*
    |--------------------------------------------------------------------------
    | API de leitura (modo coletor)
    |--------------------------------------------------------------------------
    |
    | GET {prefixo}/painel — só números agregados (resumo, série por dia, páginas,
    | origens, países, estados, dispositivos). Nunca visita individual, hash de
    | visitante nem IP.
    |
    | Autenticação: o padrão de assinatura do SigaSmart, versão 2. Os cabeçalhos
    | X-Sigasmart-Timestamp e X-Sigasmart-Signature (HMAC-SHA256) e
    | X-Sigasmart-Signature-Version: 2. Aqui o HMAC cobre o horário, o método, o
    | caminho e a query; uma assinatura de uma rota não vale para outra. Janela de
    | 5 minutos. Teste com `php artisan visitas:api-teste`.
    |
    | - segredo: o mesmo valor cadastrado no SigaSmart (webhook_secret da Application).
    | - cache_segundos: cache curto das respostas, para o hub não sobrecarregar (0 desliga).
    | - limite_por_minuto: requisições por minuto por IP (vale também para chamadas recusadas).
    |
    */

    'api' => [
        'ativa' => (bool) env('VISITAS_API_ATIVA', false),
        'segredo' => env('VISITAS_API_SEGREDO'),
        'prefixo' => 'visitas/api/v1',
        'nome' => 'visitas.api.v1.',
        'middleware' => [],
        'cache_segundos' => (int) env('VISITAS_API_CACHE', 300),
        'limite_por_minuto' => (int) env('VISITAS_API_LIMITE', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Painel (ver os números)
    |--------------------------------------------------------------------------
    |
    | Uma camada de dados única (serviço PainelDados + endpoint JSON) alimenta
    | todas as interfaces: Vue, React, Blade, Livewire e Filament. Cada
    | interface é opcional e os componentes também funcionam soltos dentro de
    | um dashboard que você já tem (veja o README).
    |
    | - gate:    habilidade checada para QUALQUER leitura (API, página,
    |            componentes, widgets). Sem ela definida, ninguém vê nada:
    |            Gate::define('ver-visitas', fn ($user) => $user->is_admin);
    | - guard:   guard de autenticação (null = o padrão).
    | - sites_permitidos: classe que implementa
    |            Callcocam\Visitas\Contracts\ResolvedorDeSitesPermitidos para
    |            limitar cada pessoa aos seus sites (essencial em multiempresa).
    |            Em runtime: Visitas::sitesPermitidosUsando(fn ($user) => [...]).
    |            Sem isso, quem passa no gate vê todos os sites.
    | - api:     rota JSON usada por Vue/React (nome `visitas.api.dados`, que o
    |            Wayfinder transforma em `@/routes/visitas/api`).
    | - pagina:  rota do painel completo, na `interface` escolhida:
    |            'vue' | 'react' (Inertia) | 'blade' | 'livewire'.
    | - atualizacao_segundos: polling automático; null = desligado.
    |
    */

    'painel' => [
        // Desligue (VISITAS_PAINEL_ATIVO=false) num projeto só coletor: some a página e a API JSON do painel.
        'ativo' => (bool) env('VISITAS_PAINEL_ATIVO', true),

        'gate' => env('VISITAS_PAINEL_GATE', 'ver-visitas'),
        'guard' => env('VISITAS_PAINEL_GUARD'),
        'sites_permitidos' => null,

        'api' => [
            'ativa' => (bool) env('VISITAS_PAINEL_API_ATIVA', true),
            'prefixo' => 'visitas/api',
            'nome' => 'visitas.api.',
            'middleware' => ['web', 'auth'],
        ],

        'pagina' => [
            'ativa' => (bool) env('VISITAS_PAGINA_ATIVA', true),
            'prefixo' => 'visitas',
            'nome' => 'visitas.painel',
            'middleware' => ['web', 'auth'],
        ],

        'interface' => env('VISITAS_INTERFACE', 'vue'),

        // Componente Inertia da página completa (vue/react), relativo a resources/js/pages.
        'inertia' => ['componente' => 'visitas/Painel'],

        // Blade/Livewire: view de layout (componente anônimo, ex.: 'layouts.app') ou null para o layout simples do pacote.
        'layout' => null,

        'periodo_padrao' => '7',    // hoje | 7 | 30 | 90
        'limite' => 10,             // itens por ranking
        'grafico' => 'linha',       // linha | barras
        'atualizacao_segundos' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Relatórios por e-mail
    |--------------------------------------------------------------------------
    |
    | Dois jeitos de agendar (os dois funcionam juntos):
    |
    | 1. Aqui, em `agendamentos` (simples; vai no git).
    | 2. No banco, pelos comandos visitas:relatorio-agendar / -listar / -remover.
    |
    | Para enviar, agende `visitas:relatorio-enviar` de hora em hora: ele
    | descobre quais relatórios venceram e dispara cada período uma única vez.
    |
    | Campos de cada agendamento:
    |   nome            Nome (único), aparece no assunto e no rodapé.
    |   site            site_key; null = todos os sites.
    |   frequencia      'diaria', 'semanal' ou 'mensal'.
    |   dia_da_semana   1 (segunda) a 7 (domingo), para 'semanal'. Padrão 1.
    |   dia_do_mes      1 a 31, para 'mensal'. Meses curtos usam o último dia. Padrão 1.
    |   hora            0 a 23, no fuso abaixo. Padrão 8.
    |   fuso            Padrão America/Sao_Paulo.
    |   destinatarios   Lista de e-mails.
    |   ativo           Padrão true.
    |
    | Exemplo:
    |   ['nome' => 'NoAzul semanal', 'site' => 'noazul', 'frequencia' => 'semanal',
    |    'dia_da_semana' => 1, 'hora' => 8, 'destinatarios' => ['voce@exemplo.com']],
    |
    */

    'relatorios' => [
        'agendamentos' => [],

        // Máximo de destinatários por agendamento.
        'max_destinatarios' => (int) env('VISITAS_RELATORIO_MAX_DESTINATARIOS', 10),

        // Fila dos e-mails (null = padrão do Laravel).
        'fila' => [
            'conexao' => env('VISITAS_RELATORIO_FILA_CONEXAO'),
            'nome' => env('VISITAS_RELATORIO_FILA_NOME'),
        ],

        // Rota assinada (sem login) para o destinatário parar de receber.
        'rota_cancelar' => (bool) env('VISITAS_RELATORIO_ROTA_CANCELAR', true),
    ],

];
