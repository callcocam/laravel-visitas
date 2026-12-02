# callcocam/laravel-visitas

Contagem de visitas para Laravel **sem cookies e sem dados pessoais**. Responde às três
perguntas que importam: *meu site está sendo visitado? de onde vêm as visitas? quais páginas
são mais vistas?*

- **Sem cookie, sem `localStorage`, sem IP no banco, sem terceiros.** Não precisa de banner de consentimento.
- **Visitante único por hash diário:** `HMAC(IP + User-Agent + site, sal que muda todo dia)`. O IP só existe em memória durante a requisição.
- **Respeita `DNT: 1` e `Sec-GPC: 1`** (ligado por padrão).
- **Inertia:** navegação interna do SPA (`X-Inertia`) conta como visualização; recarga parcial e prefetch, não.
- **Multiempresa:** `site_key` fixo, closure, classe ou subdomínio (`<empresa>.rastro.support`).
- **Barato:** grava depois que a resposta foi enviada, ou em fila. Visitas brutas viram contagens diárias e são apagadas após N dias (30 por padrão).

> **Status (v0.1):** coleta, agregação, serviço de consulta e comando `visitas:resumo`.
> O **painel Inertia + Vue** e o **beacon JS** ficaram para a v2 (veja o [Roadmap](#roadmap)).

## Requisitos

PHP `^8.3` · Laravel `^12.0 || ^13.0` · qualquer banco suportado pelo Laravel (PostgreSQL recomendado).

## Instalação

```jsonc
// composer.json da aplicação
"repositories": [
    { "type": "vcs", "url": "https://github.com/callcocam/laravel-visitas.git" }
]
```

```bash
composer require callcocam/laravel-visitas:^0.1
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
| `pais` | só se a CDN mandar o cabeçalho (`CF-IPCountry` etc.); sem consulta externa |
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

## Comandos

```bash
php artisan visitas:agregar                 # soma e limpa (use no scheduler)
php artisan visitas:agregar --reter=60      # mantém 60 dias de brutas
php artisan visitas:agregar --sem-limpeza   # só soma

php artisan visitas:resumo                  # últimos 7 dias
php artisan visitas:resumo --dias=30 --site=noazul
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

## Privacidade

Esta seção pode ser copiada para a política de privacidade do seu site. Ajuste o nome do site.

> ### Estatísticas de visitas
>
> Este site mede quantas pessoas o visitam e quais páginas são mais vistas, de forma agregada e anônima. Para isso **não usamos cookies, não usamos armazenamento do navegador (localStorage) e não enviamos dados para terceiros**: a contagem é feita no nosso próprio servidor.
>
> A cada página vista guardamos apenas: o endereço da página (sem parâmetros), o site de onde você veio (somente o domínio, por exemplo "google.com") e as marcações de campanha do link (`utm_source`, `utm_medium` e `utm_campaign`), o tipo de aparelho (celular, tablet ou computador), o país quando a nossa infraestrutura o informa, e a data e a hora.
>
> **Não guardamos seu endereço IP nem seu navegador.** Para saber quantos visitantes diferentes passaram em um dia, calculamos um código irreversível a partir desses dados misturado com um segredo que muda todos os dias; o código do dia seguinte é diferente, então não é possível acompanhar uma pessoa de um dia para o outro nem identificá-la. Os registros individuais são apagados após 30 dias; só ficam contagens diárias, sem nada que identifique alguém.
>
> Se o seu navegador envia o sinal "Do Not Track" ou "Global Privacy Control", **não contamos a sua visita**.

Essa descrição reflete o comportamento padrão do pacote. Se você mudar `visitas.retencao_dias` ou outras opções, ajuste o texto. Esta seção descreve o software; a adequação à LGPD do seu site continua sendo responsabilidade do titular dele.

### Garantias testadas

A suíte (`tests/Feature/PrivacidadeTest.php`) verifica que: a resposta não tem `Set-Cookie`; o IP e o User-Agent não aparecem em nenhuma coluna nem no payload da fila; o esquema não tem coluna de IP/UA/cookie; o pacote não faz chamadas HTTP; o código-fonte não usa `setcookie`, `localStorage`, `sessionStorage` nem clientes HTTP; e uma falha de gravação não derruba a página.

## Fila

```dotenv
VISITAS_FILA=true
VISITAS_FILA_NOME=visitas
```

O job `GravarVisita` recebe os dados já tratados (sem IP e sem User-Agent), então nada sensível passa pelo Redis.

## Desenvolvimento

```bash
composer install
vendor/bin/pest                      # testes
vendor/bin/pint --test               # estilo
vendor/bin/phpstan analyse           # Larastan, nível 6
```

## Roadmap

Ficou para a **v0.2**:

- Painel Inertia 3 + Vue 3 + TypeScript + Tailwind 4 (gráfico por dia, páginas, origens, dispositivos), com rotas protegidas por gate configurável e publicável.
- Beacon JS opcional (`navigator.sendBeacon`) para navegação no cliente fora do Inertia, e/ou composable Vue.
- Contagem de países nos rankings do comando `visitas:resumo` e no painel.
- Eventos/metas personalizados e relatório por campanha UTM.
- Testes contra PostgreSQL no CI (a suíte atual roda em SQLite).

## Licença

MIT. Veja [LICENSE](LICENSE).
