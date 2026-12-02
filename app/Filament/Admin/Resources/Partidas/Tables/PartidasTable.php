<?php

namespace App\Filament\Admin\Resources\Partidas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PartidasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('colaborador.id')
                    ->searchable(),
                TextColumn::make('veiculo.id')
                    ->searchable(),
                TextColumn::make('contrato.id')
                    ->searchable(),
                TextColumn::make('tipoServico.id')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('data_operacao')
                    ->date()
                    ->sortable(),
                TextColumn::make('turno')
                    ->badge()
                    ->searchable(),
                TextColumn::make('km_inicial')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('km_final')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('km_rodados')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('iniciada_em')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('encerrada_em')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('ajustado_por')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
