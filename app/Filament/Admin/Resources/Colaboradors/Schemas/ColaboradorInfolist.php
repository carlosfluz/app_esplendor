<?php

namespace App\Filament\Admin\Resources\Colaboradors\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ColaboradorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('user.name')
                    ->label('User')
                    ->placeholder('-'),
                TextEntry::make('empresa.id')
                    ->label('Empresa')
                    ->placeholder('-'),
                TextEntry::make('contrato.id')
                    ->label('Contrato')
                    ->placeholder('-'),
                TextEntry::make('nome'),
                TextEntry::make('funcao')
                    ->placeholder('-'),
                TextEntry::make('whatsapp'),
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
