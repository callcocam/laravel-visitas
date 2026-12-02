# Changelog

Segue [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e [SemVer](https://semver.org/lang/pt-BR/).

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
