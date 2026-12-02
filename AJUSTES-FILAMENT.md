# Ajustes nos cadastros gerados pelo Filament 5

O `make:filament-resource ... --generate` cria cada recurso em `app/Filament/Resources/<Plural>/`, com:
- `Schemas/<Nome>Form.php` → formulário (método `configure`, lista em `->components([...])`)
- `Tables/<Plural>Table.php` → listagem (`->columns([...])`, `->filters([...])`)

O plural é automático em inglês: `Colaboradors`, `Partidas`, `Contratos`, `TipoServicos`. Os nomes das pastas podem ser esses mesmos.
Em cada caso abaixo, **troque o campo gerado** pelo trecho indicado e acrescente os `use` no topo do arquivo.

---

## 1. Colaborador: perfis como caixas de marcar

`Colaboradors/Schemas/ColaboradorForm.php`, dentro de `->components([...])`:

```php
use App\Enums\Perfil;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

TextInput::make('nome')->required()->maxLength(255),
TextInput::make('funcao')->label('Função')->placeholder('Motorista, Vistoriador...'),
TextInput::make('whatsapp')
    ->label('WhatsApp')
    ->required()
    ->unique(ignoreRecord: true)
    ->helperText('Com DDI e DDD, só números: 5598991234567'),
CheckboxList::make('perfis')
    ->options(Perfil::class)
    ->required()
    ->columns(2),
Select::make('contrato_id')
    ->label('Rota / contrato padrão')
    ->relationship('contrato', 'nome')
    ->searchable()
    ->preload()
    ->helperText('Usado nas partidas do motorista e na aderência'),
Select::make('empresa_id')->relationship('empresa', 'razao_social'),
Toggle::make('ativo')->default(true),
```

Remova os campos `user_id` e o `perfis` gerado como texto.

Na tabela (`Colaboradors/Tables/ColaboradorsTable.php`), para mostrar os perfis:
```php
TextColumn::make('perfis')->badge()->separator(','),
```

---

## 2. Contrato: programação da manhã e da tarde dentro do contrato

`Contratos/Schemas/ContratoForm.php`:

```php
use App\Enums\Turno;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

TextInput::make('nome')
    ->label('Nome no relatório')
    ->required()
    ->helperText('Como aparece na aderência: MOVO, PPL, MAKRO...'),
TextInput::make('ordem_relatorio')->label('Ordem no relatório')->numeric()->default(0),
Select::make('cliente_id')->relationship('cliente', 'nome')->searchable()->preload()->required()
    ->createOptionForm([TextInput::make('nome')->required()]),
Select::make('empresa_id')->relationship('empresa', 'razao_social')->required(),
Select::make('veiculos')
    ->label('Veículos alocados')
    ->relationship('veiculos', 'placa')
    ->multiple()
    ->searchable()
    ->preload(),
Repeater::make('programacoes')
    ->label('Partidas programadas')
    ->relationship()
    ->schema([
        Select::make('turno')->options(Turno::class)->required()->distinct(),
        TextInput::make('partidas')->numeric()->minValue(0)->required(),
    ])
    ->columns(2)
    ->maxItems(2)
    ->defaultItems(0)
    ->addActionLabel('Adicionar turno'),
```

Mantenha os campos `numero`, `data_inicio`, `data_fim` e `ativo` que o gerador criou.

---

## 3. Tipo de serviço: em qual turno conta

`TipoServicos/Schemas/TipoServicoForm.php`, troque o campo `turno`:

```php
use App\Enums\Turno;
use Filament\Forms\Components\Select;

Select::make('turno')
    ->label('Conta na aderência do turno')
    ->options(Turno::class)
    ->placeholder('Não conta'),
```

O `nome` tem no máximo 24 caracteres, porque esse é o limite da lista do WhatsApp.

---

## 4. Partidas: filtros e destaque de alertas

`Partidas/Tables/PartidasTable.php`. Troque as colunas e os filtros:

```php
use App\Enums\StatusPartida;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;

->columns([
    TextColumn::make('id')->label('#')->sortable(),
    TextColumn::make('data_operacao')->label('Data')->date('d/m/Y')->sortable(),
    TextColumn::make('colaborador.nome')->label('Motorista')->searchable(),
    TextColumn::make('veiculo.placa')->label('Placa')->searchable(),
    TextColumn::make('tipoServico.nome')->label('Serviço'),
    TextColumn::make('contrato.nome')->label('Contrato'),
    TextColumn::make('km_inicial')->numeric(thousandsSeparator: '.'),
    TextColumn::make('iniciada_em')->label('Início')->dateTime('H:i'),
    TextColumn::make('km_final')->numeric(thousandsSeparator: '.'),
    TextColumn::make('encerrada_em')->label('Fim')->dateTime('H:i'),
    TextColumn::make('km_rodados')->label('Rodados')->numeric(thousandsSeparator: '.')->summarize(\Filament\Tables\Columns\Summarizers\Sum::make()),
    TextColumn::make('status')->badge(),
    TextColumn::make('alertas')->listWithLineBreaks()->color('warning')->toggleable(),
])
->defaultSort('iniciada_em', 'desc')
->filters([
    Filter::make('periodo')
        ->schema([
            DatePicker::make('de')->default(today()->startOfMonth()),
            DatePicker::make('ate')->label('Até'),
        ])
        ->query(fn (Builder $q, array $data) => $q
            ->when($data['de'] ?? null, fn ($q, $d) => $q->whereDate('data_operacao', '>=', $d))
            ->when($data['ate'] ?? null, fn ($q, $d) => $q->whereDate('data_operacao', '<=', $d))),
    SelectFilter::make('colaborador_id')->label('Motorista')->relationship('colaborador', 'nome')->searchable()->preload(),
    SelectFilter::make('veiculo_id')->label('Veículo')->relationship('veiculo', 'placa')->searchable()->preload(),
    SelectFilter::make('contrato_id')->label('Contrato')->relationship('contrato', 'nome')->preload(),
    SelectFilter::make('status')->options(StatusPartida::class)->multiple(),
    TernaryFilter::make('com_alerta')
        ->label('Alerta de km')
        ->queries(
            true: fn (Builder $q) => $q->whereNotNull('alertas'),
            false: fn (Builder $q) => $q->whereNull('alertas'),
        ),
])
```

No **formulário** da partida (`PartidaForm.php`), o administrador corrige o contrato, o serviço e os kms. Para que fique registrado quem ajustou, acrescente na página de edição (`Partidas/Pages/EditPartida.php`):

```php
protected function mutateFormDataBeforeSave(array $data): array
{
    $data['ajustado_por'] = auth()->id();
    if (isset($data['km_inicial'], $data['km_final'])) {
        $data['km_rodados'] = max(0, (int) $data['km_final'] - (int) $data['km_inicial']);
    }

    return $data;
}
```

---

## 5. Veículo: selects no lugar dos ids

`Veiculos/Schemas/VeiculoForm.php`:

```php
Select::make('empresa_id')->relationship('empresa', 'razao_social')->required(),
Select::make('checklist_modelo_id')->label('Modelo de checklist')->relationship('modeloChecklist', 'nome'),
TextInput::make('placa')->required()->unique(ignoreRecord: true)->maxLength(8)
    ->helperText('Com ou sem hífen; é gravada como ABC1D23'),
Select::make('tipo')->options([
    'carro' => 'Carro', 'caminhonete' => 'Caminhonete', 'van' => 'Van',
    'micro_onibus' => 'Micro-ônibus', 'onibus' => 'Ônibus',
    'caminhao_pipa' => 'Caminhão pipa', 'caminhao_munk' => 'Caminhão munck',
])->required(),
```

---

Depois dos ajustes, rode `php artisan optimize:clear`.
As telas **Aderência do dia** e **Controle de quilometragem** aparecem no menu, no grupo "Operação".
