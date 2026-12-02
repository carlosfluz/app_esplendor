<?php

namespace App\Filament\Admin\Resources\Checklists\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ChecklistInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('uuid')
                    ->label('UUID'),
                TextEntry::make('checklist_modelo_id')
                    ->numeric(),
                TextEntry::make('veiculo.id')
                    ->label('Veiculo'),
                TextEntry::make('empresa.id')
                    ->label('Empresa'),
                TextEntry::make('contrato.id')
                    ->label('Contrato')
                    ->placeholder('-'),
                TextEntry::make('vistoriador.id')
                    ->label('Vistoriador'),
                TextEntry::make('tipo')
                    ->badge(),
                TextEntry::make('status')
                    ->badge(),
                TextEntry::make('km')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('horimetro')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('combustivel_oitavos')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('observacoes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('observacoes_avarias')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('total_nao_conformes')
                    ->numeric(),
                TextEntry::make('iniciado_em')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('concluido_em')
                    ->dateTime()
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
