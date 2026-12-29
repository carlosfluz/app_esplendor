@php
    use App\Services\Operacao\Aderencia;

    $cor = fn (?float $p) => match (true) {
        $p === null => 'ad-neutro',
        $p >= 100 => 'ad-ok',
        $p >= 80 => 'ad-atencao',
        default => 'ad-ruim',
    };
@endphp

<x-filament-panels::page>
    {{-- Estilos próprios: o CSS do painel não inclui classes Tailwind de páginas personalizadas. --}}
    <style>
        .ad-barra { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between; }
        .ad-nav { display: flex; gap: .5rem; align-items: center; }
        .ad-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; }
        .ad-card { border: 1px solid rgba(127,127,127,.25); border-radius: .75rem; padding: 1rem; }
        .ad-card small { display: block; opacity: .7; font-size: .8rem; }
        .ad-card strong { font-size: 1.6rem; line-height: 1.2; }
        .ad-tabela { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .ad-tabela th { text-align: left; font-weight: 600; padding: .5rem; border-bottom: 2px solid rgba(127,127,127,.35); white-space: nowrap; }
        .ad-tabela td { padding: .45rem .5rem; border-bottom: 1px solid rgba(127,127,127,.18); vertical-align: top; }
        .ad-tabela tfoot td { font-weight: 700; border-top: 2px solid rgba(127,127,127,.35); border-bottom: 0; }
        .ad-num { text-align: right; width: 5.5rem; font-variant-numeric: tabular-nums; }
        .ad-pct { display: inline-block; min-width: 4rem; text-align: center; padding: .15rem .5rem; border-radius: 999px; font-weight: 700; }
        .ad-ok { background: rgba(34,197,94,.18); color: rgb(21,128,61); }
        .ad-atencao { background: rgba(245,158,11,.2); color: rgb(180,83,9); }
        .ad-ruim { background: rgba(239,68,68,.18); color: rgb(185,28,28); }
        .ad-neutro { background: rgba(127,127,127,.15); opacity: .8; }
        .ad-chip { display: inline-block; margin: 0 .25rem .25rem 0; padding: .1rem .45rem; border-radius: .375rem; border: 1px solid rgba(127,127,127,.3); font-size: .78rem; white-space: nowrap; }
        .ad-input { width: 4.5rem; text-align: right; padding: .2rem .4rem; border-radius: .375rem; border: 1px solid rgba(127,127,127,.4); background: transparent; color: inherit; }
        .ad-ajustado { font-size: .7rem; opacity: .7; display: block; }
        .ad-turno-topo { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem; margin-bottom: .75rem; }
        .ad-status { font-size: .8rem; opacity: .8; }
        .ad-scroll { overflow-x: auto; }
        @media print {
            .fi-sidebar, .fi-topbar, .ad-nao-imprimir { display: none !important; }
            .fi-main { padding: 0 !important; }
            .ad-input { border: 0; }
        }
    </style>
    @include('filament.pages.partials.impressao')

    <div class="ad-barra ad-nao-imprimir">
        <div class="ad-nav">
            <x-filament::button color="gray" size="sm" wire:click="diaAnterior" icon="heroicon-m-chevron-left">Anterior</x-filament::button>
            <x-filament::input.wrapper>
                <x-filament::input type="date" wire:model.live="data" />
            </x-filament::input.wrapper>
            <x-filament::button color="gray" size="sm" wire:click="proximoDia" icon="heroicon-m-chevron-right" icon-position="after">Próximo</x-filament::button>
            <x-filament::button color="gray" size="sm" wire:click="hoje">Hoje</x-filament::button>
        </div>
        <x-filament::button color="gray" size="sm" icon="heroicon-m-printer" x-on:click="window.print()">Imprimir</x-filament::button>
    </div>

    <div class="ad-cards">
        <div class="ad-card">
            <small>Aderência do dia · {{ $dia->format('d/m/Y') }}</small>
            <strong><span class="ad-pct {{ $cor($relatorio['dia']['percentual']) }}">{{ Aderencia::formatar($relatorio['dia']['percentual']) }}</span></strong>
            <small>{{ $relatorio['dia']['realizadas'] }} de {{ $relatorio['dia']['programadas'] }} partidas</small>
        </div>
        <div class="ad-card">
            <small>Frota ativa</small>
            <strong>{{ $relatorio['frota']['ativa'] }}</strong>
            <small>veículos cadastrados e ativos</small>
        </div>
        <div class="ad-card">
            <small>Alocada em contratos</small>
            <strong>{{ $relatorio['frota']['alocada'] }}</strong>
            <small>{{ Aderencia::formatar($relatorio['frota']['percentual_alocada']) }} da frota</small>
        </div>
        <div class="ad-card">
            <small>Em operação no dia</small>
            <strong>{{ $relatorio['frota']['em_operacao'] }}</strong>
            <small>{{ Aderencia::formatar($relatorio['frota']['percentual_em_operacao']) }} da frota</small>
        </div>
    </div>

    @foreach ($relatorio['turnos'] as $t)
        @php($aberto = $t['status'] !== 'confirmado')
        <x-filament::section>
            <div class="ad-turno-topo">
                <div>
                    <strong style="font-size:1.1rem">{{ $dia->format('d/m/Y') }} · {{ mb_strtoupper($t['rotulo']) }}</strong>
                    <span class="ad-pct {{ $cor($t['total']['percentual']) }}" style="margin-left:.5rem">{{ Aderencia::formatar($t['total']['percentual']) }}</span>
                    <div class="ad-status">
                        @if ($aberto)
                            Em aberto: os números são atualizados pelos lançamentos dos motoristas.
                        @else
                            Confirmado em {{ $t['confirmado_em'] }} por {{ $t['confirmado_por'] ?? '—' }}.
                        @endif
                    </div>
                </div>
                <div class="ad-nao-imprimir">
                    @if ($aberto)
                        <x-filament::button size="sm" icon="heroicon-m-check" wire:click="confirmar({{ $t['id'] }})"
                            wire:confirm="Confirmar o turno {{ $t['rotulo'] }} de {{ $dia->format('d/m/Y') }}? Depois disso os números não mudam sozinhos.">
                            Confirmar turno
                        </x-filament::button>
                    @else
                        <x-filament::button size="sm" color="gray" icon="heroicon-m-lock-open" wire:click="reabrir({{ $t['id'] }})">
                            Reabrir
                        </x-filament::button>
                    @endif
                </div>
            </div>

            <div class="ad-scroll">
                <table class="ad-tabela">
                    <thead>
                        <tr>
                            <th>Contrato</th>
                            <th class="ad-num">Programadas</th>
                            <th class="ad-num">Realizadas</th>
                            <th class="ad-num">Aderência</th>
                            <th>Placa · motorista</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($t['linhas'] as $l)
                            <tr wire:key="linha-{{ $l['id'] }}">
                                <td><strong>{{ $l['contrato'] }}</strong></td>
                                <td class="ad-num">{{ $l['programadas'] }}</td>
                                <td class="ad-num">
                                    @if ($aberto)
                                        <input type="number" min="0" class="ad-input" value="{{ $l['realizadas'] }}"
                                            wire:change="ajustar({{ $l['id'] }}, $event.target.value)">
                                    @else
                                        {{ $l['realizadas'] }}
                                    @endif
                                    @if ($l['ajustado'])
                                        <span class="ad-ajustado" title="{{ $l['observacao'] }}">ajustado (sistema: {{ $l['calculadas'] }})</span>
                                    @endif
                                </td>
                                <td class="ad-num"><span class="ad-pct {{ $cor($l['percentual']) }}">{{ Aderencia::formatar($l['percentual']) }}</span></td>
                                <td>
                                    @forelse ($l['veiculos'] as $v)
                                        <span class="ad-chip">{{ $v['placa'] }} · {{ $v['motorista'] }}</span>
                                    @empty
                                        <span style="opacity:.5">—</span>
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="opacity:.6">Nenhum contrato com programação. Cadastre as partidas programadas nos contratos.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>TOTAL</td>
                            <td class="ad-num">{{ $t['total']['programadas'] }}</td>
                            <td class="ad-num">{{ $t['total']['realizadas'] }}</td>
                            <td class="ad-num"><span class="ad-pct {{ $cor($t['total']['percentual']) }}">{{ Aderencia::formatar($t['total']['percentual']) }}</span></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
