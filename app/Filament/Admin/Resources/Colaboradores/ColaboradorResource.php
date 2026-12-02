<?php

namespace App\Filament\Admin\Resources\Colaboradores;

use App\Enums\Perfil;
use App\Filament\Admin\Resources\Colaboradores\Pages\CreateColaborador;
use App\Filament\Admin\Resources\Colaboradores\Pages\EditColaborador;
use App\Filament\Admin\Resources\Colaboradores\Pages\ListColaboradores;
use App\Models\Colaborador;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Vistoriadores e motoristas: quem usa o WhatsApp. */
class ColaboradorResource extends Resource
{
    protected static ?string $model = Colaborador::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 40;

    protected static ?string $modelLabel = 'colaborador';

    protected static ?string $pluralModelLabel = 'colaboradores';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nome')->required()->maxLength(255),
            TextInput::make('funcao')->label('Função')->maxLength(255)->placeholder('Motorista, Vistoriador...'),
            TextInput::make('whatsapp')
                ->label('WhatsApp')
                ->required()
                ->unique(ignoreRecord: true)
                ->helperText('Com 55 e DDD, só números: 5598991234567'),
            Select::make('empresa_id')->label('Empresa')->relationship('empresa', 'razao_social'),
            CheckboxList::make('perfis')
                ->label('O que pode fazer pelo WhatsApp')
                // Valores simples (texto), iguais aos gravados no banco: ["vistoriador","motorista"]
                ->options([
                    Perfil::Vistoriador->value => 'Vistoriador (checklists)',
                    Perfil::Motorista->value => 'Motorista (quilometragem)',
                    Perfil::Administrador->value => 'Administrador (recebe a aderência)',
                ])
                ->formatStateUsing(fn ($state) => array_values(array_filter((array) $state)))
                ->dehydrateStateUsing(fn ($state) => array_values((array) $state))
                ->required()
                ->minItems(1)
                ->columns(3)
                ->columnSpanFull(),
            Select::make('contrato_id')
                ->label('Rota / contrato padrão')
                ->relationship('contrato', 'nome')
                ->searchable()
                ->preload()
                ->helperText('Para motoristas: as partidas contam neste contrato na aderência'),
            Toggle::make('ativo')->default(true)->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('whatsapp')->label('WhatsApp')->searchable(),
                TextColumn::make('perfis')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextColumn::make('contrato.nome')->label('Rota'),
                IconColumn::make('ativo')->boolean(),
            ])
            ->defaultSort('nome')
            ->filters([
                Filter::make('motoristas')->label('Só motoristas')
                    ->query(fn (Builder $query) => $query->whereJsonContains('perfis', 'motorista')),
                Filter::make('vistoriadores')->label('Só vistoriadores')
                    ->query(fn (Builder $query) => $query->whereJsonContains('perfis', 'vistoriador')),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListColaboradores::route('/'),
            'create' => CreateColaborador::route('/create'),
            'edit' => EditColaborador::route('/{record}/edit'),
        ];
    }
}
