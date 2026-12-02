<?php

namespace App\Filament\Admin\Resources\Empresas\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class EmpresaInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('razao_social'),
                TextEntry::make('nome_fantasia')
                    ->placeholder('-'),
                TextEntry::make('cnpj'),
                TextEntry::make('endereco')
                    ->placeholder('-'),
                TextEntry::make('telefone')
                    ->placeholder('-'),
                TextEntry::make('logo_path')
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
