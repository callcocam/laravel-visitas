# Texto para colar no Claude Code do projeto **noazul**

> Cole tudo abaixo da linha "---" numa sessão do Claude Code aberta na pasta do noazul.
> O noazul usa Laravel 13, Inertia 3, Vue 3, Wayfinder e Tailwind 4, então a interface é a **Vue**.

---

Instale e configure o pacote `callcocam/laravel-visitas` (contador de visitas sem cookies e sem guardar IP) neste projeto, com a interface **Vue**. Repositório: https://github.com/callcocam/laravel-visitas (versão `^0.3.1`). Rode `composer` e `php artisan` dentro do container PHP do projeto. Faça um passo por vez e mostre o resultado antes de commitar. **Não** faça push nem deploy.

1. **Instalar:**
   `composer config repositories.visitas vcs https://github.com/callcocam/laravel-visitas`
   `composer require callcocam/laravel-visitas:^0.3.1`
   (se pedir credenciais: `composer config -g github-protocols https`)

2. **Migrar:** `php artisan migrate` (cria `visitas`, `visitas_diarias`, `visitas_totais` e as tabelas de relatório).

3. **`.env` e `.env.example`:**
   ```dotenv
   VISITAS_SITE=noazul
   VISITAS_INTERFACE=vue
   ```

4. **Coleta:** em `bootstrap/app.php`, dentro de `$middleware->web(append: [...])`, acrescente `\Callcocam\Visitas\Http\Middleware\RegistrarVisita::class`. O `trustProxies` que já existe (`at: '*'`) está correto; não mexa nele. Atenção: o middleware conta qualquer página HTML (GET, 200), inclusive as telas internas do app. **Me pergunte** se quero contar só as páginas públicas (então use `ignorar.caminhos` em `config/visitas.php` para as rotas internas) ou tudo, antes de decidir.

5. **Agregação:** em `routes/console.php`, `Schedule::command('visitas:agregar')->hourly();`, e confirme que o scheduler do projeto (container `scheduler`) está rodando.

6. **Quem pode ver (gate):** o projeto não tem papel de administrador da plataforma. **Me pergunte** quais e-mails podem ver e então, no `AppServiceProvider::boot()`, defina `Gate::define('ver-visitas', fn ($user) => in_array($user->email, config('visitas-acesso.emails', []), true));`, com a lista num arquivo de config do projeto (`config/visitas-acesso.php`, lendo `env('VISITAS_ADMINS')` separado por vírgula). Sem o gate ninguém vê nada.

7. **Interface Vue:**
   - `php artisan vendor:publish --tag=visitas-vue` (cria `resources/js/visitas/{shared,vue}` e `resources/js/pages/visitas/Painel.vue`).
   - Em `resources/css/app.css` acrescente `@source '../js/visitas';`.
   - Edite `resources/js/pages/visitas/Painel.vue` para usar o layout do projeto: `import AppLayout from '@/layouts/AppLayout.vue'` e `defineOptions({ layout: AppLayout })`.
   - Gere as rotas do Wayfinder (`php artisan wayfinder:generate`, ou o fluxo normal do projeto) para existir `@/routes/visitas/api`.
   - A página é `GET /visitas` (nome `visitas.painel`) e a API é `GET /visitas/api/dados` (nome `visitas.api.dados`). Se `/visitas` colidir com alguma rota do app, mude o prefixo em `config/visitas.php` (`painel.pagina.prefixo`).
   - Opcional: um item "Visitas" no menu lateral, só para quem passa no gate.

8. **Conferir:**
   - `npm run build` (e o lint/`vue-tsc` do projeto) sem erros.
   - Navegue em duas ou três páginas do site, rode `php artisan visitas:agregar && php artisan visitas:resumo` e veja números.
   - Abra `/visitas` logado com um e-mail que passa no gate: resumo, gráfico, páginas, origens, localização e dispositivos. Com outro usuário deve dar 403.
   - Rode `php artisan test` e o Pint.

9. **Opcional (me pergunte antes):** `php artisan visitas:baixar-base-geo` para país e estado (agendado todo mês) e o relatório semanal por e-mail (`php artisan visitas:relatorio-agendar`).

Se algo falhar, leia "Problemas comuns" no manual do README do pacote (https://github.com/callcocam/laravel-visitas#manual-de-instalação-passo-a-passo) antes de improvisar.
