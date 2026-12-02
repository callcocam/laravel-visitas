# Rastro: tudo LOCAL no domínio principal

> **Frase para abrir o outro chat** (sessão do Claude Code aberta na pasta do app principal do Rastro):
>
> "Leia o arquivo `~/projects/laravel-visitas/docs/colar-no-rastro-local.md` e execute o que está abaixo da linha `---`, um passo por vez, mostrando o resultado antes de commitar. Não faça push nem deploy."

---

## Objetivo
O Rastro conta as próprias visitas e mostra o próprio painel, no domínio principal. **Modo `local`** do `callcocam/laravel-visitas` (o padrão): sem API, sem hub, sem depender do SigaSmart. Não instalar `laravel-visitas-hub`.

## Regras
- Rode `composer` e `php artisan` no container PHP do projeto.
- Um passo por vez; mostre `git diff` antes de commitar. **Sem push, sem deploy, sem tag.**
- Pré-requisito: `callcocam/laravel-visitas` `^0.4` disponível (tag `v0.4.0` publicada pelo dono). Senão, **pare e avise**.
- Primeiro **descubra** qual é o app principal do Rastro (a pasta onde você está) e a interface do painel dele: Filament, Inertia (Vue/React) ou Blade/Livewire. `rastro-filament-teste` é só um projeto de teste; não é este. Confirme com o dono se houver dúvida.

---

1. **Instalar:**
   `composer config repositories.visitas vcs https://github.com/callcocam/laravel-visitas`
   `composer require callcocam/laravel-visitas:^0.4`
   `php artisan migrate`

2. **`.env` e `.env.example`:**
   ```dotenv
   VISITAS_SITE=rastro
   VISITAS_INTERFACE=<vue|react|blade|livewire>   # conforme o app; com Filament use o plugin (passo 5)
   ```
   Não defina `VISITAS_MODO` (o padrão `local` é o que queremos), nem `VISITAS_API_*`.

3. **Coleta:** acrescente `\Callcocam\Visitas\Http\Middleware\RegistrarVisita::class` no grupo `web` (`bootstrap/app.php`). Se o app roda atrás de proxy/Traefik/Cloudflare, confira o `trustProxies` (veja "Passo 6" do README do pacote); a localização depende do IP real.
   **Atenção ao Rastro:** ele serve um widget/chat embutido em outros sites e rotas de API. Esses acessos **não são visitas ao Rastro**. Liste em `ignorar.caminhos` (`config/visitas.php`, publique com `php artisan vendor:publish --tag=visitas-config`) as rotas do widget, do embed e do que não é página do produto. O padrão já ignora `api/*`, `admin/*`, `livewire/*`, `up`, `build/*`, `storage/*`. **Mostre ao dono a lista de rotas HTML do app e peça para ele decidir o que contar.**

4. **Agregação:** `Schedule::command('visitas:agregar')->hourly();` em `routes/console.php`; confirme que o scheduler roda.

5. **Quem vê + interface:**
   - Defina `Gate::define('ver-visitas', ...)` no `AppServiceProvider::boot()` com a regra de administrador **que o Rastro já tem** (reaproveite o papel/permissão existente; se não houver, pergunte quem pode). Sem o gate ninguém vê nada.
   - **Filament:** `->plugin(\Callcocam\Visitas\Filament\VisitasPlugin::make())` no painel (confirme o nome exato da classe no pacote: `src/Filament`). O plugin já registra os widgets no Livewire; não registre à mão. Lembre: o Filament não compila classes Tailwind de pacote, o pacote já usa estilo próprio nos widgets.
   - **Vue/React:** `php artisan vendor:publish --tag=visitas-vue` (ou `visitas-react`), `@source '../js/visitas';` no CSS, layout do projeto na página `resources/js/pages/visitas/Painel.*`, gerar rotas (Wayfinder) se o app usar.
   - **Blade/Livewire:** `<x-visitas::painel />` ou `<livewire:visitas-painel />` dentro do layout do projeto (config `visitas.painel.layout`).
   - Painel desligado **não** é o caso aqui: `VISITAS_PAINEL_ATIVO` fica no padrão (`true`).

6. **Conferir:**
   - `php artisan route:list --path=visitas`: deve ter `/visitas` e `/visitas/api/dados`, e **não** `visitas/api/v1/painel` (API desligada).
   - Navegue em páginas do produto, rode `php artisan visitas:agregar && php artisan visitas:resumo` e veja números; confirme que as rotas do widget/embed **não** aparecem em "páginas mais vistas".
   - Abra o painel logado com quem passa no gate (resumo, gráfico, páginas, origens, localização, dispositivos) e com um usuário sem permissão (403).
   - Build/lint/testes do projeto sem regressão.

7. **Entregar:** lista de arquivos alterados, o `.env` esperado em produção e o que ficou decidido sobre rotas ignoradas. Pergunte antes de qualquer push.

## Mais tarde (não fazer agora)
Se o dono quiser ver o Rastro também na central do SigaSmart, basta ligar o modo coletor (`VISITAS_MODO=coletor`, `VISITAS_API_ATIVA=true`, segredo); o painel local pode continuar ligado. Isso é decisão futura.
