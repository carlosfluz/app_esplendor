<?php

namespace App\Filament\Admin\Resources\Colaboradors\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ColaboradorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name'),
                Select::make('empresa_id')
                    ->relationship('empresa', 'id'),
                Select::make('contrato_id')
                    ->relationship('contrato', 'id'),
                TextInput::make('nome')
                    ->required(),
                TextInput::make('funcao'),
                TextInput::make('whatsapp')
                    ->required(),
                TextInput::make('perfis'),
                Toggle::make('ativo')
                    ->required(),
            ]);
    }
}
