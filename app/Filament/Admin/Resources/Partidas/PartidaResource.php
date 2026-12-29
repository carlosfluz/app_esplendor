<?php

namespace App\Filament\Admin\Resources\Partidas;

use App\Enums\StatusPartida;
use App\Enums\Turno;
use App\Filament\Admin\Resources\Partidas\Pages\CreatePartida;
use App\Filament\Admin\Resources\Partidas\Pages\EditPartida;
use App\Filament\Admin\Resources\Partidas\Pages\ListPartidas;
use App\Models\Partida;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Partidas lançadas pelos motoristas (controle de quilometragem). O admin pode corrigir. */
class PartidaResource extends Resource
{
    protected static ?string $model = Partida::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static string|UnitEnum|null $navigationGroup = 'Operação';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'partida';

    protected static ?string $pluralModelLabel = 'partidas';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Partida')
                ->schema([
                    Select::make('colaborador_id')->label('Motorista')->relationship('colaborador', 'nome')->searchable()->preload()->required(),
                    Select::make('veiculo_id')->label('Veículo')->relationship('veiculo', 'placa')->searchable()->preload()->required()
                        ->rule(fn (Get $get, ?Partida $record): Closure => self::veiculoSemOutraAberta($get('status'), $record)),
                    Select::make('tipo_servico_id')->label('Serviço')->relationship('tipoServico', 'nome')->required(),
                    Select::make('contrato_id')->label('Contrato')->relationship('contrato', 'nome')->searchable()->preload(),
                    DatePicker::make('data_operacao')->label('Data')->required(),
                    Select::make('turno')->label('Conta no turno')->options(Turno::class)->placeholder('Não conta'),
                    Select::make('status')->options(StatusPartida::class)->required(),
                ])
                ->columns(2),
            Section::make('Quilometragem')
                ->schema([
                    TextInput::make('km_inicial')->label('KM inicial')->numeric()->minValue(0),
                    DateTimePicker::make('iniciada_em')->label('Início')->seconds(false),
                    TextInput::make('km_final')->label('KM final')->numeric()->minValue(0)->gte('km_inicial'),
                    DateTimePicker::make('encerrada_em')->label('Fim')->seconds(false),
                    Textarea::make('observacao')->label('Observação')->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    /** Mesma regra do WhatsApp: um veículo só pode ter uma partida aberta. */
    private static function veiculoSemOutraAberta(StatusPartida|string|null $status, ?Partida $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($status, $record): void {
            $status = is_string($status) ? StatusPartida::tryFrom($status) : $status;
            if ($status !== StatusPartida::Aberta) {
                return;
            }

            $outra = Partida::with('colaborador')
                ->where('veiculo_id', $value)
                ->where('status', StatusPartida::Aberta)
                ->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey()))
                ->first();

            if ($outra) {
                $desde = $outra->iniciada_em ? " desde {$outra->iniciada_em->format('d/m H:i')}" : '';
                $fail("Este veículo já tem a partida #{$outra->id} aberta por {$outra->colaborador->nome}{$desde}. Encerre-a antes.");
            }
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['colaborador', 'veiculo', 'tipoServico', 'contrato']))
            ->columns([
                // Informações relacionadas dividem a mesma célula para a tabela caber na tela sem rolagem lateral.
                TextColumn::make('data_operacao')->label('Data')->date('d/m/Y')->sortable()
                    ->description(fn (Partida $record) => "#{$record->id}"),
                TextColumn::make('colaborador.nome')->label('Motorista')->searchable()->wrap()
                    ->description(fn (Partida $record) => $record->contrato?->nome),
                TextColumn::make('veiculo.placa')->label('Veículo')->searchable()
                    ->description(fn (Partida $record) => $record->tipoServico?->nome),
                TextColumn::make('km_inicial')->label('KM inicial')->numeric(thousandsSeparator: '.')->placeholder('—')
                    ->description(fn (Partida $record) => $record->iniciada_em?->format('H:i')),
                TextColumn::make('km_final')->label('KM final')->numeric(thousandsSeparator: '.')->placeholder('—')
                    ->description(fn (Partida $record) => $record->encerrada_em?->format('H:i')),
                TextColumn::make('km_rodados')->label('Rodados')->numeric(thousandsSeparator: '.')->placeholder('—')
                    ->summarize(Sum::make()->label('Total')),
                TextColumn::make('status')->label('Situação')->badge(),
                TextColumn::make('alertas')->listWithLineBreaks()->wrap()->size(TextSize::ExtraSmall)
                    ->color('warning')->placeholder('—')->toggleable(),
            ])
            ->stackedOnMobile()
            ->defaultSort('id', 'desc')
            ->filters([
                Filter::make('periodo')
                    ->label('Período')
                    ->schema([
                        DatePicker::make('de')->label('De')->default(today()->startOfMonth()),
                        DatePicker::make('ate')->label('Até'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['de'] ?? null, fn ($q, $d) => $q->whereDate('data_operacao', '>=', $d))
                        ->when($data['ate'] ?? null, fn ($q, $d) => $q->whereDate('data_operacao', '<=', $d))),
                SelectFilter::make('colaborador_id')->label('Motorista')->relationship('colaborador', 'nome')->searchable()->preload(),
                SelectFilter::make('veiculo_id')->label('Veículo')->relationship('veiculo', 'placa')->searchable()->preload(),
                SelectFilter::make('contrato_id')->label('Contrato')->relationship('contrato', 'nome')->preload(),
                SelectFilter::make('status')->options(StatusPartida::class)->multiple(),
                TernaryFilter::make('com_alerta')
                    ->label('Alerta de km')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('alertas'),
                        false: fn (Builder $query) => $query->whereNull('alertas'),
                    ),
            ])
            ->recordActions([EditAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartidas::route('/'),
            'create' => CreatePartida::route('/create'),
            'edit' => EditPartida::route('/{record}/edit'),
        ];
    }
}
