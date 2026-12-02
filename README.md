# callcocam/laravel-visitas

Contagem de visitas para Laravel **sem cookies e sem dados pessoais**. Responde às três
perguntas que importam: *meu site está sendo visitado? de onde vêm as visitas? quais páginas
são mais vistas?*

- **Sem cookie, sem `localStorage`, sem IP no banco, sem terceiros.** Não precisa de banner de consentimento.
- **Visitante único por hash diário:** `HMAC(IP + User-Agent + site, sal que muda todo dia)`. O IP só existe em memória durante a requisição.
- **Respeita `DNT: 1` e `Sec-GPC: 1`** (ligado por padrão).
- **Inertia:** navegação interna do SPA (`X-Inertia`) conta como visualização; recarga parcial e prefetch, não.
- **Multiempresa:** `site_key` fixo, closure, classe ou subdomínio (`<empresa>.rastro.support`).
- **De onde vêm:** país e estado (cidade opcional) por cabeçalho de CDN ou base local, **sem enviar o IP a ninguém e sem gravá-lo**.
- **Relatório por e-mail:** diário, semanal ou mensal, em fila, com comparação com o período anterior.
- **Barato:** grava depois que a resposta foi enviada, ou em fila. Visitas brutas viram contagens diárias e são apagadas após N dias (30 por padrão).

> **Status (v0.3):** coleta, agregação, localização (país e estado), relatório por e-mail e **painel para ver os números** em Vue, React, Blade, Livewire e Filament. O beacon JS ainda não existe (veja o [Roadmap](#roadmap)).

## Requisitos

PHP `^8.3` · Laravel `^12.0 || ^13.0` · qualquer banco suportado pelo Laravel (PostgreSQL recomendado).

## Manual de instalação (passo a passo)

Do zero até ver os números no navegador. Cada passo diz o que fazer e como conferir.

> **Antes de tudo:** o pacote ainda não está no Packagist; instale pelo GitHub (passo 1). Se o seu projeto roda em Docker, rode os comandos `composer` e `php artisan` **dentro do container**.

### Passo 1 · Instalar

```bash
composer config repositories.visitas vcs https://github.com/callcocam/laravel-visitas
composer require callcocam/laravel-visitas:^0.3.1
```

Se o Composer pedir credenciais do GitHub, o repositório é público: rode `composer config -g github-protocols https` e tente de novo.

### Passo 2 · Criar as tabelas

```bash
php artisan migrate
```

Cria `visitas`, `visitas_diarias`, `visitas_totais` e as tabelas dos relatórios por e-mail. Conferir: `php artisan migrate:status | grep visitas`.

### Passo 3 · Dar um nome ao site

No `.env` de **cada aplicação** (o nome separa os números de cada site):

```dotenv
VISITAS_SITE=meusite
```

Dois sites no mesmo banco? Veja [Multiempresa (multi-site)](#multiempresa-multi-site).

### Passo 4 · Ligar a coleta

Em `bootstrap/app.php`, para contar todas as páginas web (recomendado com Inertia):

```php
use Callcocam\Visitas\Http\Middleware\RegistrarVisita;

->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [RegistrarVisita::class]);
})
```

Conferir: abra o site numa janela anônima, **sem** "Do Not Track", e rode `php artisan tinker --execute="echo Callcocam\Visitas\Models\Visita::count();"`. Deve mostrar 1 ou mais.

### Passo 5 · Agendar a agregação

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('visitas:agregar')->hourly();
```

Garanta que o agendador do Laravel roda (`php artisan schedule:work` em desenvolvimento; `schedule:run` no cron/container em produção). Para ver já: `php artisan visitas:agregar && php artisan visitas:resumo`.

### Passo 6 · Se estiver atrás de proxy, Traefik ou Cloudflare

Para o IP real (e com ele o país e o estado) o Laravel precisa confiar no proxy: `$middleware->trustProxies(at: '*', ...)` em `bootstrap/app.php`. Detalhes em [Proxies e IP real](#proxies-e-ip-real).

### Passo 7 · Liberar quem pode ver os números (obrigatório)

Sem isso **ninguém** vê nada. No `AppServiceProvider::boot()`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('ver-visitas', fn ($user) => in_array($user->email, ['voce@exemplo.com'], true));
```

Troque a regra pela do seu sistema (papel de administrador, por exemplo). Em sistema multiempresa, limite os sites de cada pessoa com `Visitas::sitesPermitidosUsando(...)` (veja [Acesso](#acesso-obrigatório-vale-para-todas-as-interfaces)).

### Passo 8 · Escolher onde ver (uma das opções)

| Seu projeto | Faça |
|---|---|
| **Inertia + Vue** | `php artisan vendor:publish --tag=visitas-vue` · `.env`: `VISITAS_INTERFACE=vue` · acrescente `@source '../js/visitas';` ao `resources/css/app.css` · `php artisan wayfinder:generate` (ou rode o `npm run dev`) · abra `/visitas` |
| **Inertia + React** | `php artisan vendor:publish --tag=visitas-react` · `VISITAS_INTERFACE=react` · mesmo `@source` e Wayfinder · abra `/visitas` |
| **Blade** | `VISITAS_INTERFACE=blade` · acrescente `@source '../../vendor/callcocam/laravel-visitas/resources/views';` ao CSS · abra `/visitas` (ou use `<x-visitas::painel />` numa view sua) |
| **Livewire** | `composer require livewire/livewire` · `VISITAS_INTERFACE=livewire` · mesmo `@source` do Blade · abra `/visitas` |
| **Filament** | `composer require filament/filament:^4` · no `PanelProvider`: `->plugin(\Callcocam\Visitas\Filament\VisitasPlugin::make())` · abra `/admin/visitas` |

Para colocar a página dentro do **seu layout** (menu lateral, cabeçalho): no Vue, edite `resources/js/pages/visitas/Painel.vue` com `defineOptions({ layout: SeuLayout })`; no React, `Painel.layout = ...`; no Blade e no Livewire, `'layout' => 'layouts.app'` em `config/visitas.php`.

Os detalhes e os componentes soltos de cada interface estão em [Ver os números: o painel](#ver-os-números-o-painel).

### Passo 9 · Conferir que está tudo certo

1. `php artisan visitas:resumo` mostra números (se ainda não há visitas, faça os passos 4 e 5 e navegue no site).
2. Abra `/visitas` (ou `/admin/visitas`) logado com um usuário que passa no gate: aparecem resumo, gráfico, páginas, origens, localização e dispositivos.
3. Com um usuário que **não** passa no gate, a página dá 403.

### Passo 10 · Opcionais

- **País e estado dos visitantes:** `php artisan visitas:baixar-base-geo`, agendado todo mês ([Localização](#localização-de-onde-vêm-as-visitas)).
- **Relatório por e-mail:** [Relatório por e-mail](#relatório-por-e-mail).
- **Atualização automática do painel:** `'atualizacao_segundos' => 60` em `config/visitas.php` (bloco `painel`).

### Problemas comuns

| Sintoma | Causa e solução |
|---|---|
| `/visitas` dá 403 | O gate `ver-visitas` não existe ou nega o seu usuário (passo 7). |
| Painel vazio ("Ainda sem visitas neste período") | Faltou agregar: `php artisan visitas:agregar` (passo 5), ou o período não tem dados. |
| Nenhuma visita é gravada | DNT/GPC ligado no navegador, usuário logado com `ignorar_autenticados`, ou a rota não passa pelo middleware (passo 4). Veja [Privacidade](#privacidade). |
| Página sem estilo (Blade, Livewire, Vue, React) | O Tailwind não enxerga as classes do pacote: faltou o `@source` do passo 8. |
| Erro de `@/routes/visitas/api` não encontrado (Vue/React) | Rode `php artisan wayfinder:generate` depois de publicar. |
| Filament: widgets dão "Page Expired" (419) e a página recarrega sem parar | Use `^0.3.1` (corrige o registro dos widgets no Livewire). |
| País sempre "desconhecido" | Falta a base de localização (passo 10) ou o proxy não é confiável (passo 6). |

## Instalação (referência)

```jsonc
// composer.json da aplicação
"repositories": [
    { "type": "vcs", "url": "https://github.com/callcocam/laravel-visitas.git" }
]
```

```bash
composer require callcocam/laravel-visitas:^0.3
php artisan migrate                                          # cria visitas, visitas_diarias e visitas_totais
php artisan vendor:publish --tag=visitas-config              # opcional: config/visitas.php
php artisan vendor:publish --tag=visitas-migrations          # opcional: se preferir editar as migrations
```

Se publicar as migrations, ponha `VISITAS_RODAR_MIGRATIONS=false` no `.env` para o pacote não carregá-las duas vezes.

### 1. Ligue o middleware

O alias `visitas` já vem registrado. Escolha as rotas:

```php
// routes/web.php
Route::middleware('visitas')->group(function () {
    Route::get('/', HomeController::class);
    Route::get('/precos', PrecosController::class);
});
```

ou em todas as rotas `web` (recomendado com Inertia):

```php
// bootstrap/app.php
use Callcocam\Visitas\Http\Middleware\RegistrarVisita;

->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [RegistrarVisita::class]);
})
```

O middleware grava no `terminate()`, depois da resposta enviada, e **não toca na resposta**: nenhum cookie, sessão ou cabeçalho é adicionado. Se a gravação falhar, o erro é reportado e a página segue normal.

### 2. Agende a agregação

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('visitas:agregar')->hourly();
```

O comando soma as visitas brutas em `visitas_diarias`/`visitas_totais` e apaga as brutas mais antigas que `VISITAS_RETENCAO_DIAS`. É idempotente (pode rodar quantas vezes quiser). Os comandos e o serviço de consulta leem os dados agregados, então **só enxergam o que já foi agregado**.

## O que é gravado

| Campo | Valor |
|---|---|
| `caminho` | só o caminho (`/precos`), **nunca** a query string |
| `referrer_dominio` | só o domínio (`google.com`); o próprio site não conta |
| `utm_source`, `utm_medium`, `utm_campaign` | minúsculos, só `a-z0-9._-~+` e espaço |
| `origem` | `utm_source`, senão o domínio do referrer, senão `(direto)` |
| `dispositivo` | `celular`, `tablet` ou `computador` (o User-Agent **não** é guardado) |
| `pais`, `regiao`, `cidade` | `BR`, `SC`, e a cidade só se ligada. Veja [Localização](#localização-de-onde-vêm-as-visitas). Sem resolver: `desconhecido`; IP privado/loopback: `local` |
| `visitante` | hash diário de 32 caracteres, que não dá para reverter para o IP |
| `visitado_em`, `dia` | data e hora (fuso da aplicação) |

**Não registra:** GET que não seja 200 HTML (ou Inertia), robôs (lista em `visitas.robos`), prefetch, ajax que não seja Inertia, caminhos/prefixos/extensões ignorados (`/admin`, `/api`, `/up`, assets…), `DNT: 1`, `Sec-GPC: 1` e, se configurado, usuários logados.

## Marcando links com UTM

Para saber qual divulgação trouxe a visita, ponha os parâmetros no link que você compartilha:

```
https://noazul.pro/?utm_source=instagram&utm_medium=bio&utm_campaign=lancamento-2026
https://rastro.support/precos?utm_source=whatsapp&utm_medium=mensagem&utm_campaign=indicacao
https://noazul.pro/?utm_source=newsletter&utm_medium=email&utm_campaign=dezembro
```

`utm_source` vira a **origem** nos rankings (`instagram`, `whatsapp`, `newsletter`). Sem UTM, vale o domínio do referrer (`google.com`) e, sem nenhum dos dois, `(direto)`. Dica: use sempre minúsculas e sem acento, e mantenha os mesmos nomes entre campanhas.

## Multiempresa (multi-site)

Cada visita leva um `site_key`. Escolha uma das formas (a primeira que existir vence):

```php
// 1. Closure, num service provider (não vai em config por causa do config:cache)
use Callcocam\Visitas\Facades\Visitas;

Visitas::resolverSiteUsando(fn (Request $request) => tenant()?->slug);
```

```php
// 2. Classe, em config/visitas.php
'site' => ['resolvedor' => App\Visitas\MeuResolvedor::class],  // implements ResolvedorDeSite
```

```dotenv
# 3. Subdomínio: acme.rastro.support => "acme"
VISITAS_DOMINIO_BASE=rastro.support
```
```php
'site' => ['resolvedor' => \Callcocam\Visitas\Resolvedores\SubdominioResolvedor::class],
```

```dotenv
# 4. Valor fixo (um site por aplicação)
VISITAS_SITE=noazul
```

O `site_key` entra no hash do visitante: a mesma pessoa em dois sites vira dois hashes, sem ligação entre eles.

## Consultando

```php
use Callcocam\Visitas\Facades\Visitas;

Visitas::resumo(7);                    // ['visualizacoes' => 1520, 'visitantes' => 640]
Visitas::porDia(30);                   // [['dia' => '2026-12-01', 'visualizacoes' => .., 'visitantes' => ..], ...] (dias sem visita = 0)
Visitas::paginasMaisVistas(7, 10);     // [['caminho' => '/', 'visualizacoes' => .., 'visitantes' => ..], ...]
Visitas::origens(7);                   // [['origem' => 'google.com', ...], ['origem' => '(direto)', ...]]
Visitas::dispositivos(7);
Visitas::paises(7);
Visitas::comparar(7);                  // atual, anterior (mesma duração) e variação em %

Visitas::site('acme')->resumo(7);      // restrito a um site; sem ->site() soma todos
```

Os métodos aceitam um número de dias (contando hoje) ou um `Callcocam\Visitas\Support\Periodo`.

> **Sobre "visitantes":** são únicos **por dia**. Em vários dias, o total é a soma dos únicos de cada dia: quem volta amanhã conta de novo, porque o pacote não consegue (de propósito) reconhecer a mesma pessoa de um dia para o outro.

## Localização: de onde vêm as visitas

A localização é descoberta **no momento da visita** e só o resultado entra no banco: país (ISO, ex. `BR`), região/estado (ex. `SC`) e, se você ligar, a cidade. **O IP nunca é gravado** (nem na tabela, nem no job da fila) e **nunca é enviado a serviço nenhum**: a consulta é local ou vem de cabeçalho.

Fontes, em ordem de prioridade (`visitas.geo.fontes`):

1. **Cabeçalhos de CDN/proxy**, quando existirem: `CF-IPCountry` e `CF-Region-Code`/`CF-IPRegionCode` (Cloudflare), CloudFront, Vercel, ou os que você configurar.
2. **Base local**, lida sem rede (`.mmdb`), baixada por `visitas:baixar-base-geo`.
3. Se nada resolver, grava `desconhecido`. IP privado, loopback ou IPv6 local (`127.0.0.1`, `::1`, `10.x`, `172.16/12`, `192.168.x`, `fc00::/7`, `fe80::/10`, `100.64/10`) grava `local`, que é o que aparece em desenvolvimento.

Se a primeira fonte só souber o país (ex.: Cloudflare no plano gratuito), as seguintes completam o estado, desde que concordem no país (`visitas.geo.completar`).

### Qual base usar: DB-IP Lite (recomendada) ou MaxMind GeoLite2

|  | **DB-IP Lite** (padrão) | MaxMind GeoLite2 |
|---|---|---|
| Chave/conta | **Não precisa** | Conta gratuita + chave de licença |
| Licença | CC BY 4.0 (exige **atribuição**) | EULA da MaxMind (exige atribuição e aceite) |
| Atualização | Mensal, URL pública previsível | Semanal, via API autenticada |
| Estado | Só o nome em inglês (o pacote converte para a sigla: SC, SP...) | Já traz a sigla |
| Integridade | gzip + leitura/validação da base | SHA-256 oficial + validação |

Recomendo **DB-IP Lite**: o download roda sozinho no servidor, no Docker e no agendador, sem segredo para guardar, e o formato é o mesmo `.mmdb` da MaxMind. Foi testado com a base real de dezembro/2026: 4.030 IPs brasileiros de amostra, **todos os 27 estados** resolvidos para a sigla. A GeoLite2 é a alternativa: `VISITAS_GEO_DRIVER=maxmind` com `VISITAS_GEO_MAXMIND_CONTA` e `VISITAS_GEO_MAXMIND_CHAVE`. A base é a mesma interface para o resto do pacote, e você pode ainda acrescentar fontes próprias implementando `Callcocam\Visitas\Contracts\ResolvedorDeLocalizacao` e listando em `visitas.geo.fontes`.

```bash
php artisan visitas:baixar-base-geo               # primeira vez
php artisan visitas:baixar-base-geo --driver=maxmind
```

```php
// routes/console.php  (a DB-IP publica no início do mês)
Schedule::command('visitas:baixar-base-geo')->monthlyOn(3, '04:00');
```

O comando baixa para um arquivo temporário, **confere** (arquivo completo, base `City`, data coerente, IPs de verificação resolvendo; SHA-256 na MaxMind) e só então troca a base de uma vez. **Se qualquer passo falhar, a base antiga continua no lugar**, o site segue funcionando (sem base, as visitas ficam `desconhecido`) e o comando sai com erro para o seu monitoramento. A base fica em `storage/app/visitas/geo/base.mmdb` (~125 MB; mude com `VISITAS_GEO_BASE`).

### Proxies e IP real

O IP vem de `$request->ip()`, que **obedece à configuração de proxies confiáveis do Laravel**. O pacote não lê `X-Forwarded-For` por conta própria. Atrás de Cloudflare, Traefik, Nginx ou balanceador, configure:

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->trustProxies(at: '*'); // ou a lista de IPs/CIDRs dos seus proxies
})
```

Dois efeitos importantes:

- Sem isso, atrás de um proxy todas as visitas chegam com o IP interno do proxy e aparecem como **`local`**. Se o seu painel mostra tudo como `local` em produção, é isso.
- Os **cabeçalhos de CDN só são aceitos de proxy confiável** (`visitas.geo.cabecalhos.exigir_proxy_confiavel`, ligado). Do contrário, qualquer pessoa que acessasse o servidor direto poderia forjar `CF-IPCountry: BR`.

No Cloudflare, para receber estado e cidade ligue **Rules → Managed Transforms → "Add visitor location headers"**.

### Cidade

Desligada por padrão. Para gravar também a cidade: `VISITAS_GEO_CIDADE=true`. Isso aumenta bastante o número de linhas das tabelas diárias, e a cidade identifica menos que um IP, mas mais que um estado: ligue só se precisar.

### Consultando por país e estado

```php
Visitas::paises(7);          // [['pais' => 'BR', ...], ['pais' => 'PT', ...], ['pais' => 'desconhecido', ...]]
Visitas::estados(7);         // Brasil por estado: [['regiao' => 'SC', 'visualizacoes' => .., 'visitantes' => ..], ...]
Visitas::regioes(7, 'US');   // regiões de outro país
Visitas::cidades(7, 'BR');   // só com visitas.geo.cidade ligado
```

`php artisan visitas:resumo` mostra as seções **Países** e **Estados do Brasil**.

### Atribuição (obrigatória com DB-IP)

A licença **CC BY 4.0** da DB-IP exige que você dê o crédito. Coloque um link visível, por exemplo no rodapé ou na política de privacidade do site:

```html
<a href="https://db-ip.com">IP Geolocation by DB-IP</a>
```

Texto equivalente: *"IP Geolocation by DB-IP (https://db-ip.com), licenciado sob CC BY 4.0."* O comando `visitas:baixar-base-geo` imprime o texto exigido pelo driver em uso. Com a MaxMind: *"Este produto inclui dados GeoLite2 criados pela MaxMind, disponíveis em https://www.maxmind.com."*

Se você só usa cabeçalhos de CDN (sem baixar nenhuma base), não há atribuição a fazer.

## Relatório por e-mail

Um e-mail curto, legível no celular, em português, com: período ("Semana de 25/11 a 01/12"), visitas e visitantes únicos com a comparação com o período anterior (▲/▼ e %), as 5 páginas mais vistas, as 5 origens (incluindo `utm_source`), países, estados do Brasil e dispositivos. **Sem visitas, o e-mail sai do mesmo jeito**, dizendo isso claramente, para o silêncio não parecer defeito. Só números agregados: nada que identifique alguém.

Exemplo (ilustrativo):

```
Assunto: Visitas — noazul — Semana de 25/11 a 01/12

Semana de 25/11 a 01/12
noazul · NoAzul semanal

|                    | Período | Anterior | Variação    |
| Visitas            | 1.520   | 1.210    | ▲ 25,6%     |
| Visitantes únicos* | 640     | 598      | ▲ 7,0%      |

Páginas mais vistas       Origens                  Países            Estados do Brasil
/              820        (direto)         610     Brasil     1.390  SC — Santa Catarina  540
/precos        301        instagram        402     Portugal      60  SP — São Paulo       310
...                       google.com       288     Desconhecido  40  PR — Paraná          150

Dispositivos: Celular 1.040 · Computador 430 · Tablet 50

Não quer mais receber? Parar de receber este relatório (sem login).
```

### 1. Agende o envio

O envio acontece em **dois passos independentes**: você agenda *quais* relatórios existem (config ou banco) e põe **um** comando no scheduler:

```php
// routes/console.php
Schedule::command('visitas:relatorio-enviar')->hourly();
```

De hora em hora basta: a granularidade dos agendamentos é a **hora cheia**, então rodar a cada minuto não enviaria nada antes (só consultaria o banco 60× mais). O comando descobre quais relatórios venceram, **enfileira** os e-mails (mailer e fila padrão do Laravel, qualquer driver) e registra o período como enviado, então **nunca manda o mesmo período duas vezes**, mesmo com execuções repetidas ou em paralelo. Se o scheduler ficar fora do ar até 24 h, o envio sai quando ele voltar; passou disso, o relatório vencido é descartado (não chega "semana passada" como se fosse nova). Ele também atualiza as contagens (`visitas:agregar`) antes de montar o e-mail.

Regras de período: **diário** = o dia anterior; **semanal** = os 7 dias anteriores; **mensal** = do mesmo dia do mês anterior até o dia anterior (dia 1 = o mês anterior inteiro; dia 31 em mês curto usa o último dia). A hora e o dia valem no **fuso do agendamento** (padrão `America/Sao_Paulo`); os dias contados nas visitas são os do fuso da aplicação (`APP_TIMEZONE`).

### 2a. Pelo arquivo `config/visitas.php`

```php
'relatorios' => [
    'agendamentos' => [
        [
            'nome' => 'NoAzul semanal',
            'site' => 'noazul',              // site_key; null = todos
            'frequencia' => 'semanal',       // diaria | semanal | mensal
            'dia_da_semana' => 1,            // 1 = segunda ... 7 = domingo
            'hora' => 8,
            'fuso' => 'America/Sao_Paulo',
            'destinatarios' => ['voce@exemplo.com', 'socio@exemplo.com'],
        ],
        [
            'nome' => 'Rastro mensal',
            'site' => null,
            'frequencia' => 'mensal',
            'dia_do_mes' => 1,
            'hora' => 7,
            'destinatarios' => ['voce@exemplo.com'],
        ],
    ],
    'max_destinatarios' => 10,
],
```

Linha com erro (nome vazio, frequência inválida) é reportada e ignorada, sem derrubar as outras. E-mails inválidos, repetidos ou acima do limite são descartados.

### 2b. Pelo banco, com comandos

```bash
php artisan visitas:relatorio-agendar "Rastro semanal" --site=rastro --frequencia=semanal \
    --dia-da-semana=1 --hora=8 --para=voce@exemplo.com --para=socio@exemplo.com

php artisan visitas:relatorio-listar --emails
php artisan visitas:relatorio-remover "Rastro semanal" --para=socio@exemplo.com   # só um destinatário
php artisan visitas:relatorio-remover "Rastro semanal"                            # o agendamento inteiro
```

Os dois jeitos funcionam juntos. Os agendamentos do banco têm **link de cancelamento por destinatário**; os da config, não (o rodapé orienta a pedir a remoção a quem administra o site). Não existe tela de edição: para mudar um agendamento do banco, remova e crie de novo.

### Testar ou reenviar

```bash
php artisan visitas:relatorio --para=voce@exemplo.com                        # última semana, todos os sites
php artisan visitas:relatorio --site=noazul --periodo=mensal --para=a@x.com,b@x.com
php artisan visitas:relatorio --periodo=3 --para=voce@exemplo.com --agora    # últimos 3 dias, sem fila
```

`--periodo` aceita `diario`, `semanal`, `mensal` ou um número de dias, sempre terminando ontem. O envio manual **não** marca o período como enviado.

### Parar de receber, sem login

Cada e-mail de agendamento do banco leva um link **assinado** (`/visitas/relatorio/cancelar/{token}`) e os cabeçalhos `List-Unsubscribe` de um clique. O link abre uma confirmação, e só o botão (POST) cancela, porque leitores de e-mail e antivírus abrem links sozinhos. A rota fica fora do grupo `web`: **sem sessão, sem cookie, sem CSRF**. Desligue com `VISITAS_RELATORIO_ROTA_CANCELAR=false`. O link usa `APP_URL`, então ele precisa estar certo em produção.

### Personalizar o e-mail

```bash
php artisan vendor:publish --tag=visitas-views   # resources/views/vendor/visitas/emails/relatorio.blade.php
```

## Qual modo usar

O pacote tem dois modos neste projeto e um terceiro pacote para a central. É só configuração, sem código.

| Modo | Para quê | Onde fica | `.env` |
|---|---|---|---|
| **Local** (padrão) | O projeto coleta, guarda e mostra o próprio painel. Sem API. | Cada projeto | nada (é o padrão) |
| **Coletor** | O projeto coleta e **também** expõe a API de leitura assinada, para uma central ler. O painel local pode ficar desligado. | Projetos lidos (No Azul, Coordena, Rastro) | `VISITAS_MODO=coletor`, `VISITAS_API_ATIVA=true`, `VISITAS_API_SEGREDO=...` |
| **Central (hub)** | Lê a API de vários projetos e mostra tudo num painel só. Não coleta nada. | O projeto que centraliza (SigaSmart), com o pacote [`callcocam/laravel-visitas-hub`](https://github.com/callcocam/laravel-visitas-hub) | veja o README do hub |

O SigaSmart usa os dois ao mesmo tempo: **Local** para o próprio site (as tabelas dele) e **Central** para os outros. Os modos não competem: o hub só acrescenta os sites remotos ao seletor de site do painel.

```dotenv
# Local (padrão): não precisa de nada.

# Coletor, com o painel local desligado:
VISITAS_MODO=coletor
VISITAS_API_ATIVA=true
VISITAS_API_SEGREDO=cole-aqui-24-bytes-em-hex   # php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
VISITAS_PAINEL_ATIVO=false
```

Combinação inválida (coletor sem API, API fora do modo coletor, API sem segredo ou com segredo curto) para a aplicação na inicialização com uma mensagem dizendo o que ajustar.

## API de leitura (modo coletor)

`GET /visitas/api/v1/painel` devolve **só números agregados**: resumo com variação, série por dia, páginas, origens, países, estados e dispositivos. Nunca visita individual, hash de visitante nem IP: cada campo sai de uma lista fixa (`PainelApiResource`) e há teste que garante isso.

Parâmetros: `periodo` (`hoje`, `7`, `30`, `90`, `personalizado`), `inicio`, `fim` (com `personalizado`), `site` (um `site_key`) e `blocos` (lista separada por vírgula). Resposta: `{ "data": {...}, "meta": { "versao": "v1", "em_cache": false } }`. A rota se chama `visitas.api.v1.painel`; prefixo, nome e middleware extra estão em `visitas.api` (`config/visitas.php`).

Limites: 60 requisições por minuto por IP (`VISITAS_API_LIMITE`), contando também as recusadas, e cache de 5 minutos por consulta (`VISITAS_API_CACHE`; 0 desliga).

### Assinatura (padrão do SigaSmart, versão 2)

Reaproveita o padrão do diretório do SigaSmart: cabeçalhos `X-Sigasmart-Timestamp` e `X-Sigasmart-Signature: sha256=<hex>`, HMAC-SHA256, janela de 5 minutos, comparação com `hash_equals`. **A melhoria:** o HMAC cobre o horário, o método, o caminho e a query, e não só o horário. Uma assinatura capturada não serve para outra rota nem para outra consulta.

```
SIGASMART-V2 \n timestamp \n MÉTODO \n /caminho \n query-canônica
```

A query canônica tem as chaves ordenadas e codificação RFC 3986 (ordem dos parâmetros e `?` inicial não importam).

**Convivência com o padrão antigo.** A nova assinatura exige o cabeçalho `X-Sigasmart-Signature-Version: 2`. O diretório do SigaSmart (`VerifySigaSmartDirectory`, só do horário) continua como está, sem mudança: nenhum projeto precisa trocar nada. Esta API **recusa** a assinatura antiga (sem rebaixamento), e o middleware antigo também recusa a nova (o HMAC é de outro texto). Os dois esquemas usam o mesmo `webhook_secret` sem se misturar. Se um dia quiserem a mesma força no diretório, basta o SigaSmart passar a enviar a versão 2 e o projeto trocar o middleware por `Callcocam\Visitas\Api\Assinatura::conferir(...)`.

Respostas de erro: 401 com corpo genérico (`{"message":"Não autorizado."}`), sem dizer se faltou cabeçalho, a assinatura errou ou o horário venceu; o motivo exato não é exposto.

### Testar com curl

```bash
php artisan visitas:api-teste --url=https://meusite.com.br --periodo=7
```

Imprime um `curl` já assinado (vale 5 minutos e só para aquela URL).

## Ver os números: o painel

Uma camada de dados única (`PainelDados` + endpoint JSON) alimenta **cinco interfaces**. Você escolhe como e onde ver; cada bloco (resumo, gráfico, páginas, origens, localização, dispositivos) funciona **solto** dentro de um dashboard que você já tem ou **junto** na página completa.

| Interface | Quando escolher | Precisa de |
|---|---|---|
| **Vue** (Inertia) | App Inertia + Vue | `inertiajs/inertia-laravel`, Vue 3, Tailwind 4 |
| **React** (Inertia) | App Inertia + React | `inertiajs/inertia-laravel`, React 19, Tailwind 4 |
| **Blade** | App Blade tradicional, sem JS | Tailwind 4 |
| **Livewire** | Quer filtros reativos sem escrever JS | `livewire/livewire` 3.6+ ou 4, Tailwind 4 |
| **Filament** | Já tem painel Filament | `filament/filament` ^4 |

Todas respeitam o mesmo gate, os mesmos sites permitidos e o mesmo contrato de dados. Textos em pt_BR e números/datas no formato brasileiro.

### Acesso (obrigatório, vale para todas as interfaces)

Sem gate definido, **ninguém** vê nada (a API responde 403). Defina no seu `AppServiceProvider`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('ver-visitas', fn ($user) => $user->is_admin);
```

Em sistema multiempresa, limite cada pessoa aos seus sites (sem isso, quem passa no gate vê todos):

```php
use Callcocam\Visitas\Facades\Visitas;

Visitas::sitesPermitidosUsando(fn ($user) => $user->empresas()->pluck('slug')->all()); // null = todos
```

Pedir um site que a pessoa não pode ver devolve 403, na API e em qualquer componente.

### Rota da página completa

```php
// config/visitas.php
'painel' => [
    'interface' => 'vue',              // vue | react | blade | livewire
    'pagina' => ['ativa' => true, 'prefixo' => 'visitas', 'nome' => 'visitas.painel', 'middleware' => ['web', 'auth']],
    'api'    => ['ativa' => true, 'prefixo' => 'visitas/api', 'nome' => 'visitas.api.', 'middleware' => ['web', 'auth']],
    'periodo_padrao' => '7', 'limite' => 10, 'grafico' => 'linha', 'atualizacao_segundos' => null,
],
```

Desligue a página (`'pagina.ativa' => false`) se for usar só os componentes soltos. O gate sempre roda **depois** dos middlewares que você configurou. A API é `GET /visitas/api/dados?periodo=7&site=&blocos=resumo,por_dia` (`periodo`: `hoje`, `7`, `30`, `90` ou `personalizado` com `inicio`/`fim`, máximo 366 dias).

### Vue (Inertia)

Os componentes são **copiados para o seu projeto** (estilo shadcn): você edita à vontade, sem dependência de npm.

```bash
php artisan vendor:publish --tag=visitas-vue
```

Isso cria `resources/js/visitas/{shared,vue}` e a página `resources/js/pages/visitas/Painel.vue`. Só usa o que você já tem (Vue 3.5, TypeScript, Tailwind 4); os gráficos são SVG próprios (para trocar por Chart.js, substitua `VisitasGrafico.vue`). Estilo apenas com classes do Tailwind e tokens semânticos (`bg-card`, `text-muted-foreground`, `border-border`, `primary`...): modo escuro e cores seguem o seu tema. Adicione `resources/js/visitas` ao `@source` do Tailwind se ele não já escaneia `resources/js`.

A rota da API entra pelo padrão Wayfinder: o pacote importa `@/routes/visitas/api` (gerado por `@laravel/vite-plugin-wayfinder`, a partir da rota nomeada `visitas.api.dados`). Rode o Vite/`php artisan wayfinder:generate` depois de publicar. Se mudar o nome da rota, ajuste só `resources/js/visitas/shared/rotas.ts`.

```vue
<!-- Solto, num dashboard seu -->
<script setup lang="ts">
import { VisitasGrafico, VisitasResumo } from '@/visitas/vue';
</script>

<template>
    <VisitasResumo :filtros="{ periodo: '30' }" />
    <VisitasGrafico tipo="barras" :filtros="{ periodo: '90' }" />
</template>
```

```vue
<!-- Página completa: já vem publicada em pages/visitas/Painel.vue. Para ver dentro do seu layout: -->
<script setup lang="ts">
defineOptions({ layout: AppLayout });
</script>
```

Componentes: `VisitasResumo`, `VisitasGrafico`, `VisitasPaginas`, `VisitasOrigens`, `VisitasLocalizacao`, `VisitasDispositivos`, `VisitasFiltros` e `VisitasPainel`. Props comuns: `filtros`, `limite`, `atualizarACada` (segundos; desligado por padrão).

### React (Inertia)

```bash
php artisan vendor:publish --tag=visitas-react
```

Mesma ideia do Vue (`resources/js/visitas/{shared,react}` e `pages/visitas/Painel.tsx`), com React 19.

```tsx
import { VisitasGrafico, VisitasResumo } from '@/visitas/react';

export function MeuDashboard() {
    return (
        <>
            <VisitasResumo filtros={{ periodo: '30' }} />
            <VisitasGrafico tipo="barras" />
        </>
    );
}
```

No layout: `Painel.layout = (page) => <AppLayout>{page}</AppLayout>`.

### Blade

Sem JavaScript: tudo renderizado no servidor, filtros por formulário GET e gráfico em SVG (com `<details>` de tabela alternativa).

```blade
{{-- Solto --}}
<x-visitas::resumo periodo="30" />
<x-visitas::grafico periodo="90" tipo="barras" />
<x-visitas::paginas :limite="5" />

{{-- Completo (lê periodo, inicio, fim e site da query string) --}}
<x-visitas::painel />
```

Blocos: `resumo`, `grafico`, `paginas`, `origens`, `localizacao`, `dispositivos`, `filtros` e `painel`. Para a página pronta numa rota, use `'interface' => 'blade'` e, opcionalmente, `'layout' => 'layouts.app'` (um componente Blade com `{{ $slot }}`). **Tailwind 4:** inclua as views do pacote no seu CSS: `@source "../../vendor/callcocam/laravel-visitas/resources/views";` e defina os tokens de cor (`--color-card`, `--color-border`, `--color-primary`...), como num projeto shadcn.

### Livewire

```blade
<livewire:visitas-painel />
```

Filtros reativos (período, datas, site), `wire:poll` opcional (`atualizacao_segundos`) e os mesmos blocos do Blade. Use `'interface' => 'livewire'` para a rota pronta.

### Filament

```php
use Callcocam\Visitas\Filament\VisitasPlugin;

$panel->plugin(VisitasPlugin::make());            // página "Visitas" com filtros
$panel->plugin(VisitasPlugin::make()->semPagina()); // só deixa os widgets disponíveis
```

Widgets (usáveis em qualquer dashboard): `ResumoDeVisitas`, `GraficoDeVisitas`, `PaginasMaisVistas`, `OrigensDoTrafego`, `PaisesDosVisitantes`, `EstadosDosVisitantes` e `DispositivosDosVisitantes`. Eles leem os filtros da página (`pageFilters`) e só aparecem para quem passa no gate. **Versões:** testado com Filament 4.17 (Livewire 3.8) e Laravel 13; o Filament 4 exige PHP 8.2+ e `ext-intl`. O Filament 3 não é suportado.

### Qual interface escolher?

| Seu projeto | Use |
|---|---|
| Inertia + Vue | Vue |
| Inertia + React | React |
| Blade puro, quer o mais simples | Blade |
| Blade + quer filtros sem recarregar a página | Livewire |
| Painel administrativo Filament | Filament |
| Quer só os dados | `GET visitas/api/dados` ou `app(PainelDados::class)->obter(new Filtros)` |

### Estados e acessibilidade

Todas as interfaces têm: esqueleto de carregamento (Vue/React) e indicador de carregamento (Livewire), estado vazio ("Ainda sem visitas neste período"), mensagem de erro com "Tentar novamente" (Vue/React), mobile-first, foco visível, setas ← → no gráfico (Vue/React), tabela alternativa para cada gráfico e variação com ▲/▼ além da cor. Para ajustar os textos: `php artisan vendor:publish --tag=visitas-lang` (Blade/Livewire/Filament) ou edite `resources/js/visitas/shared/textos.ts` (Vue/React).

## Comandos

```bash
php artisan visitas:agregar                 # soma e limpa (use no scheduler)
php artisan visitas:agregar --reter=60      # mantém 60 dias de brutas
php artisan visitas:agregar --sem-limpeza   # só soma

php artisan visitas:resumo                  # últimos 7 dias
php artisan visitas:resumo --dias=30 --site=noazul

php artisan visitas:baixar-base-geo         # base de localização (veja Localização)
php artisan visitas:relatorio-enviar        # relatórios vencidos (veja Relatório por e-mail)
```

Exemplo de saída (ilustrativo):

```
Visitas de 26/11/2026 a 02/12/2026 (7 dias) — site: noazul
Dados até a última execução de visitas:agregar.

+--------------------+---------+----------+----------+
|                    | Período | Anterior | Variação |
+--------------------+---------+----------+----------+
| Visualizações      | 1.520   | 1.210    | +25,6%   |
| Visitantes únicos* | 640     | 598      | +7,0%    |
+--------------------+---------+----------+----------+
* únicos por dia, somados no período.

Páginas mais vistas
+---------+---------------+------------+
| Página  | Visualizações | Visitantes |
+---------+---------------+------------+
| /       | 820           | 410        |
| /precos | 301           | 188        |
+---------+---------------+------------+
...
```

## Configuração

Todas as opções estão comentadas em [`config/visitas.php`](config/visitas.php). As principais variáveis do `.env`:

| Variável | Padrão | Para quê |
|---|---|---|
| `VISITAS_ATIVO` | `true` | liga/desliga a coleta (desligue em local/testes) |
| `VISITAS_SITE` | `padrao` | `site_key` fixo |
| `VISITAS_DOMINIO_BASE` | — | base do `SubdominioResolvedor` |
| `VISITAS_FILA` | `false` | grava via fila (`VISITAS_FILA_CONEXAO`, `VISITAS_FILA_NOME`) |
| `VISITAS_RETENCAO_DIAS` | `30` | dias de visitas brutas |
| `VISITAS_RESPEITAR_DNT` / `VISITAS_RESPEITAR_GPC` | `true` | respeitar os sinais do navegador |
| `VISITAS_IGNORAR_AUTENTICADOS` | `false` | não contar usuários logados |
| `VISITAS_SAL` | — | segredo do hash (vazio usa a `APP_KEY`) |
| `VISITAS_DB_CONNECTION` | — | conexão do banco só para o pacote |
| `VISITAS_GEO_ATIVO` | `true` | localização por país/estado |
| `VISITAS_GEO_CIDADE` | `false` | grava também a cidade |
| `VISITAS_GEO_DRIVER` | `dbip` | base local: `dbip` ou `maxmind` |
| `VISITAS_GEO_BASE` | `storage/app/visitas/geo/base.mmdb` | onde fica a base |
| `VISITAS_GEO_MAXMIND_CONTA` / `VISITAS_GEO_MAXMIND_CHAVE` | — | credenciais da GeoLite2 |
| `VISITAS_GEO_EXIGIR_PROXY_CONFIAVEL` | `true` | só aceita cabeçalhos de CDN vindos de proxy confiável |
| `VISITAS_RELATORIO_MAX_DESTINATARIOS` | `10` | limite por agendamento |
| `VISITAS_RELATORIO_FILA_CONEXAO` / `VISITAS_RELATORIO_FILA_NOME` | — | fila dos e-mails |
| `VISITAS_RELATORIO_ROTA_CANCELAR` | `true` | rota de cancelamento sem login |

## Privacidade

Esta seção pode ser copiada para a política de privacidade do seu site. Ajuste o nome do site.

> ### Estatísticas de visitas
>
> Este site mede quantas pessoas o visitam e quais páginas são mais vistas, de forma agregada e anônima. Para isso **não usamos cookies, não usamos armazenamento do navegador (localStorage) e não enviamos dados para terceiros**: a contagem é feita no nosso próprio servidor.
>
> A cada página vista guardamos apenas: o endereço da página (sem parâmetros), o site de onde você veio (somente o domínio, por exemplo "google.com") e as marcações de campanha do link (`utm_source`, `utm_medium` e `utm_campaign`), o tipo de aparelho (celular, tablet ou computador), o país e o estado de onde veio a visita, e a data e a hora. O país e o estado são descobertos na hora, a partir do seu endereço IP, por uma base de dados que fica no nosso próprio servidor (ou por informação do nosso provedor de rede); o endereço IP em si **não é guardado** nem enviado a ninguém.
>
> **Não guardamos seu endereço IP nem seu navegador.** Para saber quantos visitantes diferentes passaram em um dia, calculamos um código irreversível a partir desses dados misturado com um segredo que muda todos os dias; o código do dia seguinte é diferente, então não é possível acompanhar uma pessoa de um dia para o outro nem identificá-la. Os registros individuais são apagados após 30 dias; só ficam contagens diárias, sem nada que identifique alguém.
>
> Se o seu navegador envia o sinal "Do Not Track" ou "Global Privacy Control", **não contamos a sua visita**.

Essa descrição reflete o comportamento padrão do pacote. Se você mudar `visitas.retencao_dias` ou outras opções, ajuste o texto. Esta seção descreve o software; a adequação à LGPD do seu site continua sendo responsabilidade do titular dele.

### Garantias testadas

A suíte (`tests/Feature/PrivacidadeTest.php`) verifica que: a resposta não tem `Set-Cookie`; o IP e o User-Agent não aparecem em nenhuma coluna nem no payload da fila (a localização é resolvida antes, e só o resultado segue); o IP chega ao resolvedor de localização mas nunca ao banco; os baixadores da base geo não tocam em IP nem em dados de visitantes; o esquema não tem coluna de IP/UA/cookie; uma visita não faz nenhuma chamada HTTP (a única rede do pacote é baixar a base de geolocalização, uma vez por mês, sem enviar nada sobre visitantes); o código-fonte não usa `setcookie`, `localStorage`, `sessionStorage` nem clientes HTTP; e uma falha de gravação não derruba a página.

## Fila

```dotenv
VISITAS_FILA=true
VISITAS_FILA_NOME=visitas
```

O job `GravarVisita` recebe os dados já tratados (sem IP e sem User-Agent), então nada sensível passa pelo Redis.

### O que muda na privacidade da v0.2

- **Localização:** país e estado passam a ser gravados. O IP continua sem ser guardado, mas ele é lido **em memória** para consultar a base local. Atualize o texto da política (use o bloco acima).
- **Relatório por e-mail:** envia números agregados a quem você cadastrar. Os e-mails dos destinatários ficam na tabela `visitas_relatorio_destinatarios` (agendamentos do banco).
- **Rede:** o único acesso externo do pacote é baixar a base de geolocalização (`download.db-ip.com` ou `download.maxmind.com`).

## Atualizando da v0.1

```bash
composer update callcocam/laravel-visitas
php artisan migrate        # 2 migrations novas (localização e relatórios); preserva os dados
php artisan visitas:baixar-base-geo   # opcional, se quiser localização por base local
```

Se você publicou a config ou as migrations, republique (`vendor:publish --tag=visitas-config --force` e `--tag=visitas-migrations`) e compare com o seu: a config ganhou os blocos `geo` e `relatorios`, e a chave `cabecalhos_pais` foi substituída por `geo.cabecalhos.pais`.

**Mudanças de comportamento:** (1) cabeçalhos de CDN só valem vindos de proxy confiável, então configure `trustProxies` (veja [Proxies e IP real](#proxies-e-ip-real)); (2) o país sem informação agora é `desconhecido` (antes ficava vazio), e as linhas antigas são convertidas pela migration.

## Desenvolvimento

```bash
composer install
vendor/bin/pest                      # testes
vendor/bin/pint --test               # estilo
vendor/bin/phpstan analyse --memory-limit=1G   # Larastan, nível 6
```

## Roadmap

Ainda **não existe** (próximas versões):

- **Painel** Inertia 3 + Vue 3 + TypeScript + Tailwind 4 (gráfico por dia, páginas, origens, dispositivos, países e estados), com rotas protegidas por gate configurável e publicável. Hoje o serviço `Visitas::...` e o `visitas:resumo` já trazem todos os dados que o painel vai mostrar.
- Tela de gerenciamento de relatórios no painel e edição de agendamentos.
- Beacon JS opcional (`navigator.sendBeacon`) / composable Vue para navegação no cliente fora do Inertia.
- Eventos/metas personalizados e relatório por campanha UTM.
- Testes contra PostgreSQL no CI (a suíte atual roda em SQLite).

## Licença

MIT. Veja [LICENSE](LICENSE).
