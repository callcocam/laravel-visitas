/**
 * Único lugar que conhece a rota da API. Segue o padrão do Wayfinder: a rota
 * nomeada `visitas.api.dados` vira `import { dados } from '@/routes/visitas/api'`
 * (gerado por `@laravel/vite-plugin-wayfinder`). Se você mudar o nome da rota em
 * `config/visitas.php` (`painel.api.nome`), ajuste só este import.
 */
import { dados } from '@/routes/visitas/api';
import type { Bloco, Filtros } from './types';

export function urlDados(filtros: Filtros, blocos?: readonly Bloco[]): string {
    const query: Record<string, string> = { periodo: filtros.periodo };

    if (filtros.periodo === 'personalizado') {
        if (filtros.inicio) query.inicio = filtros.inicio;
        if (filtros.fim) query.fim = filtros.fim;
    }

    if (filtros.site) query.site = filtros.site;
    if (blocos && blocos.length > 0) query.blocos = blocos.join(',');

    return dados.url({ query });
}
