<?php

namespace App\Filament\Admin\Resources\Checklists\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ChecklistsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('uuid')
                    ->label('UUID')
                    ->searchable(),
                TextColumn::make('checklist_modelo_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('veiculo.id')
                    ->searchable(),
                TextColumn::make('empresa.id')
                    ->searchable(),
                TextColumn::make('contrato.id')
                    ->searchable(),
                TextColumn::make('vistoriador.id')
                    ->searchable(),
                TextColumn::make('tipo')
                    ->badge()
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('km')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('horimetro')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('combustivel_oitavos')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_nao_conformes')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('iniciado_em')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('concluido_em')
                    ->dateTime()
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
