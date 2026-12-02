<?php

namespace App\Filament\Admin\Resources\Contratos\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ContratoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('empresa.id')
                    ->label('Empresa'),
                TextEntry::make('cliente.id')
                    ->label('Cliente'),
                TextEntry::make('numero')
                    ->placeholder('-'),
                TextEntry::make('nome')
                    ->placeholder('-'),
                TextEntry::make('ordem_relatorio')
                    ->numeric(),
                TextEntry::make('data_inicio')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('data_fim')
                    ->date()
                    ->placeholder('-'),
                IconEntry::make('ativo')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
