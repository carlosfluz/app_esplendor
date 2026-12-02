<?php

namespace App\Filament\Admin\Resources\Contratos\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ContratoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('empresa_id')
                    ->relationship('empresa', 'id')
                    ->required(),
                Select::make('cliente_id')
                    ->relationship('cliente', 'id')
                    ->required(),
                TextInput::make('numero'),
                TextInput::make('nome'),
                TextInput::make('ordem_relatorio')
                    ->required()
                    ->numeric()
                    ->default(0),
                DatePicker::make('data_inicio'),
                DatePicker::make('data_fim'),
                Toggle::make('ativo')
                    ->required(),
            ]);
    }
}
