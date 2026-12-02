<?php

namespace App\Filament\Admin\Resources\TipoServicos\Schemas;

use App\Enums\Turno;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TipoServicoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('codigo')
                    ->required(),
                TextInput::make('nome')
                    ->required(),
                Select::make('turno')
                    ->options(Turno::class),
                TextInput::make('ordem')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('ativo')
                    ->required(),
            ]);
    }
}
