<?php

namespace App\Filament\Admin\Resources\Partidas\Schemas;

use App\Enums\StatusPartida;
use App\Enums\Turno;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PartidaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('colaborador_id')
                    ->relationship('colaborador', 'id')
                    ->required(),
                Select::make('veiculo_id')
                    ->relationship('veiculo', 'id')
                    ->required(),
                Select::make('contrato_id')
                    ->relationship('contrato', 'id'),
                Select::make('tipo_servico_id')
                    ->relationship('tipoServico', 'id')
                    ->required(),
                Select::make('status')
                    ->options(StatusPartida::class)
                    ->required(),
                DatePicker::make('data_operacao'),
                Select::make('turno')
                    ->options(Turno::class),
                TextInput::make('km_inicial')
                    ->numeric(),
                TextInput::make('km_final')
                    ->numeric(),
                TextInput::make('km_rodados')
                    ->numeric(),
                DateTimePicker::make('iniciada_em'),
                DateTimePicker::make('encerrada_em'),
                TextInput::make('alertas'),
                Textarea::make('observacao')
                    ->columnSpanFull(),
                TextInput::make('ajustado_por')
                    ->numeric(),
            ]);
    }
}
