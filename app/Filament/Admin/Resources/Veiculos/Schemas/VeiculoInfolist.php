<?php

namespace App\Filament\Admin\Resources\Veiculos\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class VeiculoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('empresa.id')
                    ->label('Empresa'),
                TextEntry::make('checklist_modelo_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('placa'),
                TextEntry::make('tipo'),
                TextEntry::make('modelo')
                    ->placeholder('-'),
                TextEntry::make('grupo')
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
