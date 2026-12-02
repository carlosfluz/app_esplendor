<?php

namespace App\Filament\Admin\Resources\Partidas\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PartidaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('colaborador.id')
                    ->label('Colaborador'),
                TextEntry::make('veiculo.id')
                    ->label('Veiculo'),
                TextEntry::make('contrato.id')
                    ->label('Contrato')
                    ->placeholder('-'),
                TextEntry::make('tipoServico.id')
                    ->label('Tipo servico'),
                TextEntry::make('status')
                    ->badge(),
                TextEntry::make('data_operacao')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('turno')
                    ->badge()
                    ->placeholder('-'),
                TextEntry::make('km_inicial')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('km_final')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('km_rodados')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('iniciada_em')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('encerrada_em')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('observacao')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('ajustado_por')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
