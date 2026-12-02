<?php

namespace App\Filament\Admin\Resources\Veiculos\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class VeiculoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('empresa_id')
                    ->relationship('empresa', 'id')
                    ->required(),
                TextInput::make('checklist_modelo_id')
                    ->numeric(),
                TextInput::make('placa')
                    ->required(),
                TextInput::make('tipo')
                    ->required(),
                TextInput::make('modelo'),
                TextInput::make('grupo'),
                Toggle::make('ativo')
                    ->required(),
            ]);
    }
}
