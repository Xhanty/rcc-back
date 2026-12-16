<?php

namespace App\Filament\Resources\Administration;

use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Resources\Administration\PollResource\Pages;
use App\Filament\Resources\Administration\PollResource\RelationManagers\QuestionsRelationManager;
use App\Models\Poll;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class PollResource extends Resource
{
    use HasModulePermissions;

    protected static ?string $model = Poll::class;

    protected static ?string $modelLabel = 'Encuesta / Inscripción';

    protected static ?string $pluralModelLabel = 'Encuestas e Inscripciones';

    protected static function getPermissionModule(): string
    {
        return 'polls';
    }

    protected static ?string $navigationLabel = 'Encuestas';

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static ?string $recordTitleAttribute = 'question';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Configuración General')
                    ->collapsible()
                    ->schema([
                        Toggle::make('requires_registration')
                            ->label('Habilitar como Inscripción / Registro con Documento (Retiros o Actividades)')
                            ->default(false)
                            ->live()
                            ->helperText('Al activarlo se ocultan las preguntas/opciones de votación: la persona se inscribe ingresando su Documento de Identidad, actualiza sus datos de Asistente y acepta Términos y Condiciones (Habeas Data).'),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('tag')
                                    ->label('Categoría / Etiqueta Superior (Opcional)')
                                    ->maxLength(100)
                                    ->placeholder('Ej. 🏆 RECONOCIMIENTOS LOS MÁS 2026 o FORMACIÓN & RETIROS'),

                                TextInput::make('closing_label')
                                    ->label('Texto de Cierre / Premiación (Opcional)')
                                    ->maxLength(150)
                                    ->placeholder(fn (Get $get): string => $get('requires_registration')
                                        ? 'Ej. Cupos disponibles hasta el Viernes'
                                        : 'Ej. 🎉 Premiación: Domingo 20 de diciembre en San Jerónimo'),
                            ]),

                        TextInput::make('question')
                            ->label(fn (Get $get): string => $get('requires_registration')
                                ? 'Título o Invitación de la Actividad / Retiro'
                                : 'Título Principal de la Encuesta / Campaña')
                            ->required()
                            ->maxLength(500)
                            ->placeholder(fn (Get $get): string => $get('requires_registration')
                                ? 'Ej. ¿Vas a asistir al próximo Retiro Espiritual? Regístrate aquí'
                                : 'Ej. 🏆 ¡Llegaron LOS MÁS 2026! o ¿Qué tema te gustaría en el próximo retiro?')
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Descripción / Mensaje Introductorio (Opcional)')
                            ->rows(4)
                            ->maxLength(2000)
                            ->placeholder('Ej. Una celebración para reconocer, exaltar y aplaudir esos talentos, virtudes y ocurrencias que hacen única a nuestra familia Resucitados...')
                            ->columnSpanFull(),

                        Grid::make(3)
                            ->schema([
                                DateTimePicker::make('closes_at')
                                    ->label('Fecha de Cierre Automático (Opcional)')
                                    ->native(false)
                                    ->placeholder('Sin fecha límite'),

                                TextInput::make('sort_order')
                                    ->label('Orden de Visualización')
                                    ->numeric()
                                    ->integer()
                                    ->required()
                                    ->default(fn (): int => max(1, ((int) Poll::query()->max('sort_order')) + 1))
                                    ->minValue(1)
                                    ->unique(
                                        table: Poll::class,
                                        column: 'sort_order',
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn (Unique $rule) => $rule->whereNull('deleted_at')
                                    )
                                    ->validationMessages([
                                        'unique' => 'Ya existe otra encuesta con este número de orden.',
                                    ]),

                                Toggle::make('is_active')
                                    ->label('Activa (Abierta para votar)')
                                    ->default(true)
                                    ->live()
                                    ->inline(false)
                                    ->helperText('Cuando la desactives, podrás activar «Publicar Resultados» para anunciar los ganadores.'),
                            ]),

                        Toggle::make('show_results')
                            ->label('🏆 Publicar Resultados en la Web (Anuncio de Ganadores)')
                            ->default(false)
                            ->visible(fn (Get $get): bool => ! (bool) $get('requires_registration') && ! (bool) $get('is_active'))
                            ->helperText('Muestra esta encuesta en el Frontend en modo anuncio con los ganadores y porcentajes finales (sin permitir más votos).'),

                        Toggle::make('restrict_by_ip')
                            ->label('Restricción estricta: 1 voto por dirección IP')
                            ->default(false)
                            ->visible(fn (Get $get): bool => ! (bool) $get('requires_registration'))
                            ->helperText('Déjalo desactivado para permitir que varias personas conectadas al mismo Wi-Fi puedan votar desde sus propios celulares.'),
                    ]),

                Section::make('Banner de la Encuesta (Opcional)')
                    ->description('Sube una imagen de portada si deseas destacar visualmente esta encuesta o campaña (ej. banner de LOS MÁS 2026). Si no subes ninguna, se mostrará sin banner.')
                    ->collapsible()
                    ->collapsed(fn (string $operation): bool => $operation === 'edit')
                    ->schema([
                        FileUpload::make('banner_image_path')
                            ->label('Imagen de Banner (Opcional)')
                            ->image()
                            ->disk('public')
                            ->directory('polls/banners')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->nullable()
                            ->helperText('Formato recomendado horizontal (JPG, PNG o WebP, máx. 5 MB).')
                            ->columnSpanFull(),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->reorderable(fn (): ?string => (Auth::user()?->hasPermission('polls', 'edit') ?? false) ? 'sort_order' : null)
            ->striped()
            ->searchPlaceholder('Buscar por título o etiqueta...')
            ->emptyStateHeading('No hay encuestas ni inscripciones registradas')
            ->emptyStateDescription('Crea una encuesta comunitaria, una votación de categorías o un formulario de inscripción.')
            ->emptyStateIcon(Heroicon::OutlinedChartPie)
            ->columns([
                TextColumn::make('question')
                    ->label('Encuesta / Actividad')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (Poll $record): ?string => $record->tag),

                TextColumn::make('requires_registration')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(function (bool $state, Poll $record): string {
                        if ($state) {
                            return '📝 Inscripción (Documento)';
                        }

                        $qCount = (int) ($record->questions_count ?? $record->questions()->count());

                        return $qCount > 1 ? "🏆 Multi-Categoría ({$qCount})" : '📊 Votación Rápida';
                    })
                    ->color(fn (bool $state): string => $state ? 'warning' : 'info')
                    ->alignCenter(),

                TextColumn::make('votes_count')
                    ->label('Participaciones')
                    ->counts('votes')
                    ->badge()
                    ->color('success')
                    ->formatStateUsing(function (int $state, Poll $record): string {
                        if ($record->requires_registration) {
                            return $state === 1 ? '1 inscrito' : "{$state} inscritos";
                        }

                        return $state === 1 ? '1 voto' : "{$state} votos";
                    })
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('closing_label')
                    ->label('Estado / Cierre')
                    ->placeholder('—')
                    ->description(fn (Poll $record): ?string => $record->closes_at ? 'Cierra: ' . $record->closes_at->format('d/m/Y H:i') : null),

                ToggleColumn::make('is_active')
                    ->label('Activa')
                    ->disabled(fn (): bool => ! (Auth::user()?->hasPermission('polls', 'edit') ?? false)),

                ToggleColumn::make('show_results')
                    ->label('Publicar Resultados')
                    ->disabled(fn (Poll $record): bool => $record->is_active || $record->requires_registration || ! (Auth::user()?->hasPermission('polls', 'edit') ?? false))
                    ->tooltip(fn (Poll $record): ?string => $record->is_active
                        ? 'Desactiva primero la encuesta para poder publicar los resultados.'
                        : ($record->requires_registration ? 'Solo aplica para encuestas de votación.' : 'Publica los ganadores en la web como anuncio.')),

                TextColumn::make('sort_order')
                    ->label('Orden')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('requires_registration')
                    ->label('Tipo')
                    ->trueLabel('Solo inscripciones (con Documento)')
                    ->falseLabel('Solo encuestas de votación'),

                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->trueLabel('Solo activas')
                    ->falseLabel('Solo inactivas'),

                TrashedFilter::make(),
            ])
            ->actions([
                Action::make('results')
                    ->label(fn (Poll $record): string => $record->requires_registration ? 'Ver inscritos' : 'Ver conteo')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->color('warning')
                    ->modalHeading(fn (Poll $record): string => $record->requires_registration ? 'Personas Inscritas' : 'Conteo de Votos por Categoría')
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->modalContent(fn (Poll $record) => view('filament.components.poll-results', ['poll' => $record])),

                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                    ForceDeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('questions')
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [
            QuestionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPolls::route('/'),
            'create' => Pages\CreatePoll::route('/create'),
            'edit'   => Pages\EditPoll::route('/{record}/edit'),
        ];
    }
}
