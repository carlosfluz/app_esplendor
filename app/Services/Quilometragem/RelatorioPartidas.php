<?php

namespace App\Services\Quilometragem;

use App\Enums\StatusPartida;
use App\Models\Contrato;
use App\Models\Partida;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/** Partidas realizadas (abertas e fechadas) de um contrato em um período, em PDF ou Excel. */
class RelatorioPartidas
{
    /** Acima disto o PDF demora e consome memória demais para a hospedagem; o Excel não tem limite. */
    public const MAX_PDF = 800;

    /** @var Collection<int, Partida> */
    public readonly Collection $partidas;

    public function __construct(
        public readonly Contrato $contrato,
        public readonly CarbonInterface $de,
        public readonly CarbonInterface $ate,
    ) {
        $this->partidas = Partida::realizadas()
            ->with(['colaborador', 'veiculo', 'tipoServico'])
            ->where('contrato_id', $contrato->id)
            ->whereDate('data_operacao', '>=', $de)
            ->whereDate('data_operacao', '<=', $ate)
            ->orderBy('data_operacao')
            ->orderBy('iniciada_em')
            ->orderBy('id')
            ->get();
    }

    public function totalKm(): int
    {
        return (int) $this->partidas->sum('km_rodados');
    }

    /** @return \Illuminate\Support\Collection<int, Collection<int, Partida>> */
    public function porMotorista(): \Illuminate\Support\Collection
    {
        return $this->partidas
            ->groupBy('colaborador_id')
            ->sortBy(fn (Collection $p) => Str::ascii((string) $p->first()->colaborador?->nome))
            ->values()
            ->toBase();
    }

    public function periodo(): string
    {
        return $this->de->format('d/m/Y').' a '.$this->ate->format('d/m/Y');
    }

    public function nomeArquivo(string $extensao): string
    {
        return 'partidas-'.Str::slug($this->contrato->rotulo())."-{$this->de->format('Y-m-d')}-a-{$this->ate->format('Y-m-d')}.{$extensao}";
    }

    public function pdf(): string
    {
        return Pdf::loadView('relatorios.partidas', ['r' => $this])->setPaper('a4', 'landscape')->output();
    }

    public function excel(): string
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'partidas');

        try {
            $this->gravarExcel($arquivo);

            return (string) file_get_contents($arquivo);
        } finally {
            @unlink($arquivo);
        }
    }

    private function gravarExcel(string $arquivo): void
    {
        $opcoes = new Options;
        foreach ([12, 32, 11, 24, 12, 9, 12, 9, 10, 11, 60] as $i => $largura) {
            $opcoes->setColumnWidth($largura, $i + 1);
        }

        $negrito = (new Style)->setFontBold();
        $cabecalho = (new Style)->setFontBold()->setBackgroundColor('E5E7EB');
        $data = (new Style)->setFormat('dd/mm/yyyy');
        $hora = (new Style)->setFormat('hh:mm');
        $numero = (new Style)->setFormat('#,##0');
        $total = (new Style)->setFontBold()->setFormat('#,##0');

        // StringCell explícito: um nome começado por "=" não pode virar fórmula.
        $texto = fn (?string $v, ?Style $s = null): Cell => new Cell\StringCell((string) $v, $s);
        $km = fn (?int $v): Cell => $v === null ? new Cell\EmptyCell(null, null) : new Cell\NumericCell($v, $numero);
        $quando = fn (?CarbonInterface $v, Style $s): Cell => $v === null ? new Cell\EmptyCell(null, null) : new Cell\DateTimeCell($v->toDateTimeImmutable(), $s);

        $excel = new Writer($opcoes);
        $excel->openToFile($arquivo);
        $excel->getCurrentSheet()->setName('Partidas');

        $excel->addRow(new Row([$texto('Relatório de partidas', (new Style)->setFontBold()->setFontSize(14))]));
        $excel->addRow(new Row([$texto('Contrato', $negrito), $texto($this->contrato->rotulo())]));
        $excel->addRow(new Row([$texto('Período', $negrito), $texto($this->periodo())]));
        $excel->addRow(new Row([]));
        $excel->addRow(new Row(array_map(fn ($t) => $texto($t, $cabecalho), [
            'Data', 'Motorista', 'Placa', 'Serviço', 'KM inicial', 'Início', 'KM final', 'Fim', 'Rodados', 'Situação', 'Alertas',
        ])));

        foreach ($this->partidas as $p) {
            $excel->addRow(new Row([
                $quando($p->data_operacao, $data),
                $texto($p->colaborador?->nome),
                $texto($p->veiculo?->placa),
                $texto($p->tipoServico?->nome),
                $km($p->km_inicial),
                $quando($p->iniciada_em, $hora),
                $km($p->km_final),
                $quando($p->encerrada_em, $hora),
                $km($p->km_rodados),
                $texto($p->status === StatusPartida::Aberta ? 'Em aberto' : 'Encerrada'),
                $texto(implode(' ', $p->alertas ?? [])),
            ]));
        }

        $excel->addRow(new Row([
            $texto('TOTAL', $negrito),
            $texto($this->partidas->count().' partida(s)', $negrito),
            ...array_fill(0, 6, new Cell\EmptyCell(null, null)),
            new Cell\NumericCell($this->totalKm(), $total),
        ]));
        $excel->close();
    }
}
