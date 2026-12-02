<?php

/**
 * Textos do painel (Blade, Livewire e Filament). As chaves espelham
 * resources/js/visitas/shared/textos.ts (Vue e React). Publique com
 * `php artisan vendor:publish --tag=visitas-lang` para ajustar.
 */
return [
    'titulo' => 'Visitas',
    'periodo' => 'Período',
    'periodos' => [
        'hoje' => 'Hoje',
        '7' => '7 dias',
        '30' => '30 dias',
        '90' => '90 dias',
        'personalizado' => 'Personalizado',
    ],
    'de' => 'De',
    'ate' => 'Até',
    'aplicar' => 'Aplicar',
    'site' => 'Site',
    'todos_os_sites' => 'Todos os sites',
    'direto' => 'Direto',
    'resumo' => [
        'titulo' => 'Resumo',
        'visitas' => 'Visitas',
        'visitantes' => 'Visitantes únicos',
        'comparacao' => 'em relação ao período anterior',
        'sem_comparacao' => 'sem dados no período anterior',
        'nota' => 'Únicos por dia, somados no período.',
    ],
    'grafico' => [
        'titulo' => 'Visitas por dia',
        'linha' => 'Linha',
        'barras' => 'Barras',
        'ver_tabela' => 'Ver como tabela',
        'ver_grafico' => 'Ver como gráfico',
        'dia' => 'Dia',
        'descricao' => 'Gráfico de visitas por dia no período selecionado.',
    ],
    'paginas' => ['titulo' => 'Páginas mais vistas', 'coluna' => 'Página'],
    'origens' => ['titulo' => 'Origens do tráfego', 'coluna' => 'Origem'],
    'localizacao' => [
        'titulo' => 'De onde vêm',
        'paises' => 'Países',
        'estados' => 'Estados do Brasil',
        'pais' => 'País',
        'estado' => 'Estado',
    ],
    'dispositivos' => [
        'titulo' => 'Dispositivos',
        'coluna' => 'Dispositivo',
        'celular' => 'Celular',
        'computador' => 'Computador',
        'tablet' => 'Tablet',
    ],
    'visualizacoes' => 'Visualizações',
    'visitantes' => 'Visitantes',
    'vazio' => 'Ainda sem visitas neste período',
    'vazio_dica' => 'Escolha um período maior ou confira se a coleta e a agregação estão ligadas.',
    'erro' => 'Não foi possível carregar os dados.',
    'sem_acesso' => 'Você não tem acesso às visitas.',
    'tentar_novamente' => 'Tentar novamente',
    'carregando' => 'Carregando',
    'atualizado_em' => 'Atualizado em',
    'periodo_invalido' => 'Período inválido.',
];
