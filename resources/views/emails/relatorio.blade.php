<x-mail::message>
# {{ $rotulo }}

**{{ $nomeDoSite }}** · {{ $nome }}

@if ($dados['vazio'])
**Nenhuma visita foi registrada neste período.**

Este e-mail é enviado mesmo sem visitas para que o silêncio não passe por defeito. Se você esperava visitas, confira se o middleware `visitas` está ligado nas rotas do site e se o comando `visitas:agregar` está agendado.

@else
<x-mail::table>
| | Período | Anterior | Variação |
|:--|--:|--:|:--|
| Visitas | {{ number_format($dados['visualizacoes'], 0, ',', '.') }} | {{ number_format($dados['anterior_visualizacoes'], 0, ',', '.') }} | {{ $dados['variacao_visualizacoes'] }} |
| Visitantes únicos* | {{ number_format($dados['visitantes'], 0, ',', '.') }} | {{ number_format($dados['anterior_visitantes'], 0, ',', '.') }} | {{ $dados['variacao_visitantes'] }} |
</x-mail::table>

<small>* Únicos por dia, somados no período.</small>

@foreach ([
    'Páginas mais vistas' => $dados['paginas'],
    'De onde vieram (origens)' => $dados['origens'],
    'Países' => $dados['paises'],
    'Estados do Brasil' => $dados['estados'],
    'Dispositivos' => $dados['dispositivos'],
] as $titulo => $linhas)
@if ($linhas !== [])
## {{ $titulo }}

<x-mail::table>
| | Visitas |
|:--|--:|
@foreach ($linhas as $linha)
| {{ $linha['nome'] }} | {{ number_format($linha['visualizacoes'], 0, ',', '.') }} |
@endforeach
</x-mail::table>

@endif
@endforeach
@endif
---

<small>Relatório de visitas de **{{ $nomeDoSite }}**. Só números agregados: nenhum visitante é identificado, e não usamos cookies.</small>

<small>
@if ($linkCancelar)
Não quer mais receber? [Parar de receber este relatório]({{ $linkCancelar }}) (sem login).
@else
Para parar de receber, peça a quem administra o site para remover o seu e-mail deste relatório.
@endif
</small>
</x-mail::message>
