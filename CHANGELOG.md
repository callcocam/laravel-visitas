# Changelog

Segue [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e [SemVer](https://semver.org/lang/pt-BR/).

## [0.4.1] - 2026-12-02

### Corrigido
- Estilo (Pint) em `FonteLocal`; sem mudança de comportamento.

## [0.4.0] - 2026-12-02

### Adicionado
- Modos de uso por configuração: `local` (padrão) e `coletor` (`VISITAS_MODO`), com `painel.ativo` e `api.ativa`. Combinações inválidas param a aplicação na inicialização com mensagem clara.
- API de leitura versionada `GET /visitas/api/v1/painel` (modo coletor): só números agregados, via API Resource com lista fixa de campos; rota nomeada, limite de requisições por IP e cache curto (5 min, configurável).
- Assinatura v2 (padrão do SigaSmart): o HMAC-SHA256 cobre horário, método, caminho e query; janela de 5 minutos; 401 genérico. Convive com o padrão antigo sem alterá-lo, e não aceita a assinatura antiga.
- Comando `visitas:api-teste`, que imprime um `curl` assinado.
- Contrato `FonteDeVisitas` e `FonteLocal`; `RegistroDeFontes` para que o pacote `laravel-visitas-hub` acrescente sites remotos ao painel (seletor de site e painel completo, em qualquer interface).

### Alterado
- `PainelDados` lê os números por `FonteDeVisitas` (mesma resposta de antes). Sem as tabelas de coleta, a fonte local devolve lista de sites vazia em vez de lançar erro (projeto só leitor).
- `visitas.painel.api.ativa` passou a ter a variável `VISITAS_PAINEL_API_ATIVA` (a antiga `VISITAS_API_ATIVA` agora liga a API de leitura).

## [0.3.1] - 2026-12-02

### Corrigido
- Filament: o plugin registra os widgets no Livewire (`Panel::livewireComponents`); sem isso toda atualização devolvia 419 e a página recarregava em laço.
- Filament: widgets sem carregamento preguiçoso e rankings com estilo próprio (o Filament só compila as classes dele).

### Adicionado
- Manual de instalação passo a passo no README e texto pronto para o noazul em `docs/`.

## [0.3.0] - 2026-12-02

### Adicionado
- **Painel para ver os números**, em cinco interfaces sobre uma camada de dados única (`PainelDados`, API JSON `visitas.api.dados`): **Vue** e **React** (Inertia, publicáveis com `vendor:publish --tag=visitas-vue|visitas-react`), **Blade** (`<x-visitas::...>`), **Livewire** (`<livewire:visitas-painel />`) e **Filament** (`VisitasPlugin` + 7 widgets).
- Blocos: resumo com variação, gráfico por dia (linha/barras, com tabela alternativa), páginas, origens, países e estados, dispositivos; filtros de período (hoje, 7, 30, 90, personalizado) e de site.
- Acesso por gate (`ver-visitas`, negado por padrão) e `Visitas::sitesPermitidosUsando()` para limitar cada pessoa aos seus sites.
- Rota da página e da API configuráveis (`visitas.painel.*`); `Estatisticas::sites()` e aceita lista de sites.
- Textos publicáveis (`--tag=visitas-lang`); nomes de países mais comuns sem depender de `ext-intl`.
- Livewire, Filament e Inertia ficam em `suggest`: o pacote só registra o que existe.

## [0.2.0] - 2026-12-03

### Adicionado
- **Localização** (país, estado e cidade opcional) sem gravar nem enviar o IP: cabeçalhos de CDN (só de proxy confiável) e base local `.mmdb` (DB-IP Lite ou MaxMind GeoLite2), com interface `ResolvedorDeLocalizacao` para fontes próprias.
- `visitas:baixar-base-geo`: baixa e atualiza a base com validação de integridade e troca atômica; se falhar, mantém a base antiga.
- Tratamento de IPv6, IPv4 mapeado, IP privado/reservado/CGNAT/loopback (`local`) e proxies confiáveis do Laravel.
- Migrations: `regiao` e `cidade` nas visitas brutas e diárias, `pais` mais largo, nova chave única das diárias.
- Consultas `estados()`, `regioes()` e `cidades()`; `visitas:resumo` mostra países e estados do Brasil.
- **Relatório por e-mail** (Mailable Markdown em pt_BR) diário, semanal ou mensal, em fila, com comparação, top 5 de páginas e origens, países, estados e dispositivos; e-mail enviado mesmo sem visitas.
- Agendamento pela config (`visitas.relatorios`) e pelo banco: `visitas:relatorio-agendar`, `-listar`, `-remover`; `visitas:relatorio-enviar` (horário) e `visitas:relatorio` (manual).
- Registro de envios com unicidade por agendamento e período (sem duplicar), fuso por agendamento, limite de destinatários (padrão 10).
- Link de cancelamento assinado, sem login e sem cookie, e cabeçalhos `List-Unsubscribe` de um clique.

### Alterado
- `pais` sem informação passa a ser `desconhecido` (antes vazio); a migration converte as linhas diárias antigas.
- Cabeçalhos de CDN (`CF-IPCountry` etc.) só são aceitos de proxy confiável (`visitas.geo.cabecalhos.exigir_proxy_confiavel`). `cabecalhos_pais` foi para `geo.cabecalhos.pais`.
- Nova dependência: `maxmind-db/reader`; `illuminate/mail`, `view` e `routing`.

## [0.1.0] - 2026-12-02

### Adicionado
- Middleware `visitas` que registra visualizações de página (GET, HTML, 200) sem cookies e sem guardar IP.
- Compatível com Inertia: navegação do SPA (`X-Inertia`) conta; recarga parcial não.
- Filtros: robôs, prefetch, assets, caminhos configuráveis, `DNT: 1`, `Sec-GPC: 1`, usuários logados (opcional).
- Visitante único por hash diário (IP + User-Agent + site + sal que muda por dia).
- Multi-site: `site_key` fixo, resolvedor por classe, closure ou subdomínio.
- Tabelas `visitas`, `visitas_diarias` e `visitas_totais` (ULID), gravação opcional em fila.
- Comandos `visitas:agregar` (soma e limpa) e `visitas:resumo`.
- Serviço `Estatisticas` / facade `Visitas`.
