<?php

namespace App\Filament\Admin\Resources\Checklists\Schemas;

use App\Enums\StatusChecklist;
use App\Enums\TipoChecklist;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ChecklistForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('uuid')
                    ->label('UUID')
                    ->required(),
                TextInput::make('checklist_modelo_id')
                    ->required()
                    ->numeric(),
                Select::make('veiculo_id')
                    ->relationship('veiculo', 'id')
                    ->required(),
                Select::make('empresa_id')
                    ->relationship('empresa', 'id')
                    ->required(),
                Select::make('contrato_id')
                    ->relationship('contrato', 'id'),
                Select::make('vistoriador_id')
                    ->relationship('vistoriador', 'id')
                    ->required(),
                Select::make('tipo')
                    ->options(TipoChecklist::class)
                    ->required(),
                Select::make('status')
                    ->options(StatusChecklist::class)
                    ->required(),
                TextInput::make('km')
                    ->numeric(),
                TextInput::make('horimetro')
                    ->numeric(),
                TextInput::make('combustivel_oitavos')
                    ->numeric(),
                Textarea::make('observacoes')
                    ->columnSpanFull(),
                Textarea::make('observacoes_avarias')
                    ->columnSpanFull(),
                TextInput::make('total_nao_conformes')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('iniciado_em'),
                DateTimePicker::make('concluido_em'),
                TextInput::make('resposta_bruta'),
            ]);
    }
}
