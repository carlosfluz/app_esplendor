<?php

namespace App\Filament\Admin\Resources\Empresas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EmpresaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('razao_social')
                    ->required(),
                TextInput::make('nome_fantasia'),
                TextInput::make('cnpj')
                    ->required(),
                TextInput::make('endereco'),
                TextInput::make('telefone')
                    ->tel(),
                TextInput::make('logo_path'),
            ]);
    }
}
