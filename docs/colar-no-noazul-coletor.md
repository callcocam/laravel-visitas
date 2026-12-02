# noazul como COLETOR (sem painel; o SigaSmart lê)

> **Frase para abrir o outro chat** (sessão do Claude Code aberta na pasta do noazul):
>
> "Leia o arquivo `~/projects/laravel-visitas/docs/colar-no-noazul-coletor.md` e execute o que está abaixo da linha `---`, um passo por vez, mostrando o resultado antes de commitar. Não faça push nem deploy."

---

## Objetivo
O noazul não tem administrador geral (todos os usuários são clientes), então **não terá painel**. Ele só coleta visitas e expõe a API de leitura assinada do `callcocam/laravel-visitas` (modo `coletor`). Quem lê é o SigaSmart, onde fica o acesso do administrador. Coordena e Rastro entrarão depois, do mesmo jeito (o Rastro será local, veja o outro documento).

## Regras
- Rode `composer` e `php artisan` no container PHP do projeto.
- Um passo por vez; mostre `git diff` antes de commitar. **Sem push, sem deploy, sem tag.**
- Não mexa em `VerifySigaSmartDirectory` nem em `routes/api.php` (diretório do SigaSmart): continuam como estão.
- Nunca escreva o valor de segredo no chat nem em arquivos versionados.
- Pré-requisito: a versão `v0.4.0` do `laravel-visitas` precisa estar publicada no GitHub (o dono precisa autorizar a tag). Se `composer show` não achar `^0.4`, **pare e avise**.

## Decisão importante sobre o middleware (leia antes do passo 4)
O pedido original era reaproveitar o `VerifySigaSmartDirectory`. **Não dá para usá-lo nesta API:** ele valida só `HMAC(horário)`, e a API do pacote usa a assinatura v2, que também cobre método, caminho e query (melhoria pedida). As duas não se aceitam entre si. O que **é** reaproveitado: o **segredo** `services.sigasmart.webhook_secret`, o mesmo cabeçalho, o mesmo HMAC-SHA256 e a janela de 5 minutos. A API usa o middleware do pacote (`visitas.assinatura`), que já está nas rotas dela; o `VerifySigaSmartDirectory` segue protegendo só o diretório. Se o dono quiser mesmo o middleware antigo aqui, **pergunte** antes: isso tira a proteção contra reaproveitar a assinatura em outra rota/consulta.

---

1. **Ver o estado atual:** `composer show callcocam/laravel-visitas` e `git status`. Se o pacote já estiver instalado (versão `0.3.x`), é uma atualização (passo 2 sem `config repositories`); se não, instalação nova.

2. **Instalar/atualizar:**
   `composer config repositories.visitas vcs https://github.com/callcocam/laravel-visitas` (se ainda não existir)
   `composer require callcocam/laravel-visitas:^0.4`
   `php artisan migrate`

3. **Coleta** (se ainda não existe): em `bootstrap/app.php`, em `$middleware->web(append: [...])`, acrescente `\Callcocam\Visitas\Http\Middleware\RegistrarVisita::class`. Não mexa no `trustProxies` (`at: '*'`), que já está certo. O middleware conta qualquer página HTML (GET, 200), inclusive telas internas de cliente logado. **Pergunte** ao dono se conta só as páginas públicas (então liste as rotas internas em `ignorar.caminhos` no `config/visitas.php` publicado) ou tudo. Lembre que `api/*` já é ignorado por padrão.
   Em `routes/console.php`: `Schedule::command('visitas:agregar')->hourly();` e confirme que o scheduler do projeto roda.

4. **Modo coletor, API ligada, painel desligado.**
   `.env` e `.env.example`:
   ```dotenv
   VISITAS_SITE=noazul
   VISITAS_MODO=coletor
   VISITAS_API_ATIVA=true
   VISITAS_PAINEL_ATIVO=false
   ```
   Sem `VISITAS_API_SEGREDO` no `.env`: o segredo vem do que já existe. Em `AppServiceProvider::register()` (precisa ser `register`, antes do `boot` do pacote, que valida a configuração):
   ```php
   config(['visitas.api.segredo' => config('services.sigasmart.webhook_secret')]);
   ```
   Isso funciona com `config:cache`. O segredo precisa ter **pelo menos 16 caracteres**; se `SIGASMART_WEBHOOK_SECRET` for menor, a aplicação para no boot com uma mensagem clara (não troque o segredo sozinho: avise o dono, porque ele tem de ser igual no SigaSmart).
   Não publique o gate `ver-visitas` nem a interface (Vue): sem painel, não precisa.

5. **Conferir (sem expor segredo):**
   - `php artisan about` e `php artisan route:list --path=visitas`: deve existir só `GET visitas/api/v1/painel` (`visitas.api.v1.painel`); **não** devem existir `/visitas` nem `/visitas/api/dados`.
   - `php artisan visitas:api-teste --url=http://localhost` imprime um `curl` assinado. Rode-o dentro do container e confirme **200** com JSON `data.resumo`.
   - Mesma URL sem os cabeçalhos, ou mudando um parâmetro da query depois de assinar: **401** com `{"message":"Não autorizado."}`.
   - A resposta não deve conter caminhos individuais de visitantes, hashes nem IPs (só os campos agregados).
   - Navegue em 2 ou 3 páginas públicas, rode `php artisan visitas:agregar && php artisan visitas:resumo` e veja números.
   - Testes e lint do projeto sem regressão.

6. **Entregar:** resumo do que mudou (arquivos), o `.env` esperado em produção (sem o valor do segredo), e a lista do que falta no SigaSmart (abaixo). Pergunte antes de qualquer push.

## O que fica para o SigaSmart (outro chat, na pasta do sigasmart)
Instalar `callcocam/laravel-visitas-hub` e `VISITAS_HUB_PROVEDOR=application`. A Application do noazul precisa ter `directory_url` (o hub usa só `https://host`), `webhook_secret` igual ao do noazul e `active=true`. Conferir com `php artisan visitas-hub:testar noazul`. Instruções completas no README do hub.
