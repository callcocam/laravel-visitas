<?php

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
    | País
    |--------------------------------------------------------------------------
    |
    | Cabeçalhos de CDN/proxy que informam o país (código ISO de 2 letras). O
    | pacote nunca consulta o IP em serviço externo; sem cabeçalho, fica vazio.
    |
    */

    'cabecalhos_pais' => [
        'CF-IPCountry',
        'CloudFront-Viewer-Country',
        'X-Vercel-IP-Country',
        'X-Country-Code',
    ],

];
