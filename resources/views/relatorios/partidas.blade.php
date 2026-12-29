@php
    use App\Services\Quilometragem\RegrasKm;
    $km = fn ($v) => $v === null ? '—' : RegrasKm::formatar((int) $v);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de partidas</title>
    <style>
        @page { margin: 1.2cm 1.2cm 1.5cm; }
        body { font-family: Helvetica, sans-serif; font-size: 9pt; color: #111; margin: 0; }
        h1 { font-size: 14pt; margin: 0 0 .3cm; }
        table { width: 100%; border-collapse: collapse; }
        h2 { font-size: 10pt; margin: .5cm 0 .1cm; page-break-after: avoid; }
        .cab { margin-bottom: .4cm; }
        .cab small { display: block; font-size: 6.5pt; color: #666; text-transform: uppercase; }
        .linhas { table-layout: fixed; }
        .linhas th { text-align: left; border-bottom: 1.5pt solid #999; padding: 3pt; }
        .linhas td { border-bottom: .5pt solid #ddd; padding: 3pt; vertical-align: top; }
        .linhas tr { page-break-inside: avoid; }
        .linhas .num { text-align: right; }
        .linhas .total td { font-weight: bold; border-top: 1.5pt solid #999; border-bottom: 0; }
        .alerta { font-size: 6.5pt; color: #b45309; }
        .rodape { position: fixed; bottom: -.9cm; left: 0; right: 0; font-size: 6.5pt; color: #666; }
        .rodape .pagina:after { content: counter(page); }
    </style>
</head>
<body>
    <div class="rodape">Gerado em {{ now()->format('d/m/Y H:i') }} · Página <span class="pagina"></span></div>

    <h1>Relatório de partidas</h1>
    <table class="cab">
        <tr>
            <td><small>Contrato</small>{{ $r->contrato->rotulo() }}</td>
            <td><small>Período</small>{{ $r->periodo() }}</td>
            <td><small>Partidas</small>{{ $r->partidas->count() }}</td>
            <td><small>Total rodado</small><strong>{{ $km($r->totalKm()) }} km</strong></td>
        </tr>
    </table>

    {{-- Uma tabela por motorista: além do subtotal, o PDF fica bem mais leve do que com uma tabela única. --}}
    @foreach ($r->porMotorista() as $partidas)
    <h2>{{ $partidas->first()->colaborador?->nome ?? 'Sem motorista' }}</h2>
    <table class="linhas">
        <thead>
            <tr>
                <th style="width:8%">Data</th>
                <th style="width:9%">Placa</th>
                <th style="width:47%">Serviço</th>
                <th style="width:9%" class="num">KM inicial</th>
                <th style="width:6%">Início</th>
                <th style="width:9%" class="num">KM final</th>
                <th style="width:5%">Fim</th>
                <th style="width:7%" class="num">Rodados</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($partidas as $p)
                <tr>
                    <td>{{ $p->data_operacao?->format('d/m/y') }}</td>
                    <td>{{ $p->veiculo?->placa }}</td>
                    <td>
                        {{ $p->tipoServico?->nome }}{{ $p->status->value === 'aberta' ? ' (em aberto)' : '' }}
                        @foreach ($p->alertas ?? [] as $alerta)
                            <div class="alerta">{{ $alerta }}</div>
                        @endforeach
                    </td>
                    <td class="num">{{ $km($p->km_inicial) }}</td>
                    <td>{{ $p->iniciada_em?->format('H:i') }}</td>
                    <td class="num">{{ $km($p->km_final) }}</td>
                    <td>{{ $p->encerrada_em?->format('H:i') }}</td>
                    <td class="num">{{ $km($p->km_rodados) }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="7">{{ $partidas->count() }} partida(s)</td>
                <td class="num">{{ $km($partidas->sum('km_rodados')) }}</td>
            </tr>
        </tbody>
    </table>
    @endforeach
</body>
</html>
