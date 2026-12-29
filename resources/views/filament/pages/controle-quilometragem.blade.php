@php
    use App\Services\Quilometragem\RegrasKm;
    $km = fn ($v) => $v === null ? '—' : RegrasKm::formatar((int) $v);
    $meses = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
@endphp

<x-filament-panels::page>
    <style>
        .ck-filtros { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; justify-content: space-between; }
        .ck-filtros label { display: block; font-size: .8rem; opacity: .75; margin-bottom: .25rem; }
        .ck-campos { display: flex; flex-wrap: wrap; gap: .75rem; }
        .ck-cab { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .5rem 1.5rem; font-size: .9rem; }
        .ck-cab small { display: block; font-size: .72rem; opacity: .65; text-transform: uppercase; letter-spacing: .03em; }
        .ck-tabela { width: 100%; border-collapse: collapse; font-size: .86rem; }
        .ck-tabela th { text-align: left; font-weight: 600; padding: .45rem; border-bottom: 2px solid rgba(127,127,127,.35); white-space: nowrap; }
        .ck-tabela td { padding: .4rem .45rem; border-bottom: 1px solid rgba(127,127,127,.18); vertical-align: top; }
        .ck-tabela tfoot td { font-weight: 700; border-top: 2px solid rgba(127,127,127,.35); border-bottom: 0; }
        .ck-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .ck-alerta { display: block; font-size: .74rem; color: rgb(180,83,9); }
        .ck-aberta { display: inline-block; font-size: .72rem; padding: 0 .4rem; border-radius: 999px; background: rgba(59,130,246,.18); }
        .ck-scroll { overflow-x: auto; }
        @media print {
            .fi-sidebar, .fi-topbar, .ck-nao-imprimir { display: none !important; }
            .fi-main { padding: 0 !important; }
        }
    </style>
    @include('filament.pages.partials.impressao')

    <div class="ck-filtros ck-nao-imprimir">
        <div class="ck-campos">
            <div>
                <label>Motorista</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="colaboradorId">
                        <option value="">Selecione…</option>
                        @foreach ($motoristas as $m)
                            <option value="{{ $m->id }}">{{ $m->nome }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label>Mês</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="month" wire:model.live="mes" />
                </x-filament::input.wrapper>
            </div>
        </div>
        @if ($motorista)
            <x-filament::button color="gray" size="sm" icon="heroicon-m-printer" x-on:click="window.print()">Imprimir</x-filament::button>
        @endif
    </div>

    @if (! $motorista)
        <x-filament::section>
            <span style="opacity:.7">
                @if ($motoristas->isEmpty())
                    Nenhum colaborador com perfil de motorista. Marque o perfil "Motorista" no cadastro de colaboradores.
                @else
                    Escolha um motorista e o mês.
                @endif
            </span>
        </x-filament::section>
    @else
        <x-filament::section>
            <div class="ck-cab">
                <div><small>Funcionário(a)</small>{{ $motorista->nome }}</div>
                <div><small>Função</small>{{ $motorista->funcao ?: 'Motorista' }}</div>
                <div><small>Placa(s)</small>{{ $placas->implode(', ') ?: '—' }}</div>
                <div><small>Rota</small>{{ $motorista->contrato?->rotulo() ?? '—' }}</div>
                <div><small>Mês / ano</small>{{ $meses[$inicio->month] }} / {{ $inicio->year }}</div>
                <div><small>Total no mês</small><strong>{{ $km($totalKm) }} km</strong> em {{ $partidas->count() }} partida(s)</div>
            </div>
            @if ($abertas || $comAlerta)
                <div class="ck-nao-imprimir" style="margin-top:.75rem;font-size:.85rem">
                    @if ($abertas) <span class="ck-aberta">{{ $abertas }} em aberto</span> @endif
                    @if ($comAlerta) <span class="ck-alerta" style="display:inline">· {{ $comAlerta }} com alerta de km</span> @endif
                </div>
            @endif
        </x-filament::section>

        <x-filament::section>
            <div class="ck-scroll">
                <table class="ck-tabela">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th class="ck-num">KM inicial</th>
                            <th>Horário</th>
                            <th>Discriminação do serviço</th>
                            <th class="ck-num">KM final</th>
                            <th>Horário</th>
                            <th class="ck-num">Rodados</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($partidas as $p)
                            <tr wire:key="p-{{ $p->id }}">
                                <td style="white-space:nowrap">{{ $p->data_operacao?->format('d/m/y') }}</td>
                                <td class="ck-num">{{ $km($p->km_inicial) }}</td>
                                <td>{{ $p->iniciada_em?->format('H:i') }}</td>
                                <td>
                                    <strong>{{ $p->veiculo->placa }}</strong> · {{ $p->tipoServico->nome }}
                                    @if ($p->contrato && $p->contrato_id !== $motorista->contrato_id)
                                        · {{ $p->contrato->rotulo() }}
                                    @endif
                                    @if ($p->status->value === 'aberta') <span class="ck-aberta">em aberto</span> @endif
                                    @foreach ($p->alertas ?? [] as $alerta)
                                        <span class="ck-alerta">⚠ {{ $alerta }}</span>
                                    @endforeach
                                </td>
                                <td class="ck-num">{{ $km($p->km_final) }}</td>
                                <td>{{ $p->encerrada_em?->format('H:i') }}</td>
                                <td class="ck-num">{{ $km($p->km_rodados) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="opacity:.6">Nenhuma partida lançada neste mês.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($partidas->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td colspan="6">TOTAL DO MÊS</td>
                                <td class="ck-num">{{ $km($totalKm) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
