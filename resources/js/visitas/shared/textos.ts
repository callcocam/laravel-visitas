/**
 * Textos da interface (pt_BR). Este arquivo é publicado junto com os
 * componentes: edite aqui para traduzir ou ajustar o vocabulário.
 */
export const textos = {
    titulo: 'Visitas',
    periodoLabel: 'Período',
    periodos: {
        hoje: 'Hoje',
        '7': '7 dias',
        '30': '30 dias',
        '90': '90 dias',
        personalizado: 'Personalizado',
    },
    de: 'De',
    ate: 'Até',
    aplicar: 'Aplicar',
    site: 'Site',
    todosOsSites: 'Todos os sites',
    resumo: {
        titulo: 'Resumo',
        visitas: 'Visitas',
        visitantes: 'Visitantes únicos',
        comparacao: 'em relação ao período anterior',
        semComparacao: 'sem dados no período anterior',
        nota: 'Únicos por dia, somados no período.',
    },
    grafico: {
        titulo: 'Visitas por dia',
        linha: 'Linha',
        barras: 'Barras',
        tipo: 'Tipo de gráfico',
        verTabela: 'Ver como tabela',
        verGrafico: 'Ver como gráfico',
        dia: 'Dia',
        descricao: 'Gráfico de visitas por dia no período selecionado.',
    },
    paginas: { titulo: 'Páginas mais vistas', coluna: 'Página' },
    origens: { titulo: 'Origens do tráfego', coluna: 'Origem' },
    localizacao: {
        titulo: 'De onde vêm',
        paises: 'Países',
        estados: 'Estados do Brasil',
        pais: 'País',
        estado: 'Estado',
    },
    dispositivos: { titulo: 'Dispositivos', coluna: 'Dispositivo' },
    visualizacoes: 'Visualizações',
    visitantes: 'Visitantes',
    vazio: 'Ainda sem visitas neste período',
    vazioDica: 'Escolha um período maior ou confira se a coleta e a agregação estão ligadas.',
    erro: 'Não foi possível carregar os dados.',
    tentarNovamente: 'Tentar novamente',
    carregando: 'Carregando',
    atualizadoEm: 'Atualizado em',
} as const;

export type Textos = typeof textos;
