<?php

namespace App\Filament\Resources\Administration;

use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Resources\Administration\SeasonalHighlightResource\Pages;
use App\Models\SeasonalHighlight;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

class SeasonalHighlightResource extends Resource
{
    use HasModulePermissions;

    protected static ?string $model = SeasonalHighlight::class;

    protected static ?string $modelLabel = 'Novedad de Temporada';

    protected static ?string $pluralModelLabel = 'Novedades de Temporada';

    protected static function getPermissionModule(): string
    {
        return 'seasonal_highlights';
    }

    protected static ?string $navigationLabel = 'Novedades de Temporada';

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información General y Vigencia')
                    ->description('Configura la temporada litúrgica o festividad (Navidad, Novena, Semana Santa, Pentecostés, etc.). Si dos novedades coinciden en fechas, se muestra la de mayor prioridad.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Título Principal')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(debounce: 300)
                                    ->afterStateUpdated(function (?string $state, Set $set): void {
                                        if (filled($state)) {
                                            $set('slug', Str::slug($state));
                                        }
                                    })
                                    ->placeholder('Ej. Natividad del Señor, Novena de Aguinaldos, Viernes Santo'),

                                TextInput::make('slug')
                                    ->label('Slug (URL amigable)')
                                    ->prefixIcon(Heroicon::OutlinedLink)
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->readOnly()
                                    ->placeholder('Se genera automáticamente desde el título'),
                            ]),

                        TextInput::make('ribbon_text')
                            ->label('Texto de la Cinta en el Inicio (Ribbon)')
                            ->required()
                            ->maxLength(300)
                            ->placeholder('Ej. ✨ Hoy celebramos el Nacimiento de Jesús — Toca para vivir este momento')
                            ->columnSpanFull(),

                        Grid::make(3)
                            ->schema([
                                TextInput::make('badge_label')
                                    ->label('Etiqueta Superior (Opcional)')
                                    ->maxLength(80)
                                    ->placeholder('Ej. NAVIDAD, ADVIENTO, SEMANA SANTA'),

                                Select::make('theme_color')
                                    ->label('Color de Tema / Litúrgico')
                                    ->options(SeasonalHighlight::themeColorHtmlOptions())
                                    ->allowHtml()
                                    ->native(false)
                                    ->required()
                                    ->default(SeasonalHighlight::THEME_GOLD),

                                TextInput::make('priority')
                                    ->label('Prioridad')
                                    ->numeric()
                                    ->integer()
                                    ->required()
                                    ->default(1)
                                    ->minValue(1)
                                    ->helperText('Mayor número gana si hay cruce de fechas.'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('subtitle')
                                    ->label('Subtítulo (Opcional)')
                                    ->maxLength(300)
                                    ->placeholder('Ej. Dios se hace pequeño para caminar con nosotros'),

                                TextInput::make('bible_verse')
                                    ->label('Cita Bíblica (Opcional)')
                                    ->maxLength(400)
                                    ->placeholder('Ej. «Hoy les ha nacido un Salvador» — Lucas 2, 11'),
                            ]),

                        Grid::make(4)
                            ->schema([
                                DatePicker::make('start_date')
                                    ->label('Fecha de Inicio')
                                    ->required()
                                    ->native(false)
                                    ->displayFormat('d/m/Y'),

                                DatePicker::make('end_date')
                                    ->label('Fecha de Fin')
                                    ->required()
                                    ->native(false)
                                    ->displayFormat('d/m/Y'),

                                Toggle::make('repeat_annually')
                                    ->label('Repetir cada año')
                                    ->default(false)
                                    ->inline(false)
                                    ->helperText('Ignora el año y soporta cruce (ej. 25 dic → 6 ene).'),

                                Toggle::make('is_active')
                                    ->label('Activa')
                                    ->default(true)
                                    ->inline(false),
                            ]),

                        RichEditor::make('reflection')
                            ->label('Mensaje / Reflexión Breve (Opcional)')
                            ->placeholder('Escribe la meditación o mensaje pastoral para esta temporada...')
                            ->columnSpanFull(),
                    ]),

                Section::make('Bloque 1 · Escena Interactiva Antes / Después (Opcional)')
                    ->description('Permite mostrar una escena inicial que se transforma al tocar el botón (ej. pesebre en espera → pesebre iluminado, tumba sellada → tumba vacía).')
                    ->collapsible()
                    ->schema([
                        Toggle::make('has_interactive_scene')
                            ->label('Activar Escena Interactiva Antes / Después')
                            ->default(false)
                            ->live(),

                        Grid::make(2)
                            ->visible(fn (Get $get): bool => (bool) $get('has_interactive_scene'))
                            ->schema([
                                FileUpload::make('scene_before_image')
                                    ->label('Imagen Estado Inicial (Antes)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('seasonal')
                                    ->visibility('public')
                                    ->maxSize(5120)
                                    ->required(fn (Get $get): bool => (bool) $get('has_interactive_scene')),

                                FileUpload::make('scene_after_image')
                                    ->label('Imagen Transformada (Después)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('seasonal')
                                    ->visibility('public')
                                    ->maxSize(5120)
                                    ->required(fn (Get $get): bool => (bool) $get('has_interactive_scene')),
                            ]),

                        Grid::make(2)
                            ->visible(fn (Get $get): bool => (bool) $get('has_interactive_scene'))
                            ->schema([
                                TextInput::make('scene_action_label')
                                    ->label('Texto del Botón Interactivo')
                                    ->maxLength(150)
                                    ->placeholder('Ej. Acoger al Niño Jesús, Rodar la piedra, Acompañar su entrega'),

                                Select::make('scene_effect')
                                    ->label('Efecto Visual al Revelar')
                                    ->options(SeasonalHighlight::sceneEffectOptions())
                                    ->default(SeasonalHighlight::EFFECT_GOLDEN_DAWN),
                            ]),

                        Textarea::make('scene_revealed_message')
                            ->label('Mensaje al Revelar la Escena')
                            ->rows(2)
                            ->maxLength(500)
                            ->visible(fn (Get $get): bool => (bool) $get('has_interactive_scene'))
                            ->placeholder('Ej. ¡Gloria a Dios en las alturas! Jesús ha nacido en tu corazón.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Bloque 2 · Camino por Días / Novena (Opcional)')
                    ->description('Agrega una reflexión y oración por cada día de la novena o semana litúrgica.')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Repeater::make('daily_steps')
                            ->label('Días del Camino / Novena')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('day_number')
                                            ->label('Día #')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(1)
                                            ->required(),

                                        TextInput::make('title')
                                            ->label('Título del Día')
                                            ->required()
                                            ->maxLength(255)
                                            ->placeholder('Ej. Día 1 · La Esperanza')
                                            ->columnSpan(2),
                                    ]),

                                Textarea::make('reflection')
                                    ->label('Reflexión del Día')
                                    ->rows(3)
                                    ->placeholder('Meditación breve para este día...'),

                                Textarea::make('prayer')
                                    ->label('Oración del Día')
                                    ->rows(3)
                                    ->placeholder('Oración para rezar en familia o comunidad...'),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => isset($state['title']) && filled($state['title'])
                                ? ('Día ' . ($state['day_number'] ?? '') . ' · ' . $state['title'])
                                : 'Nuevo día')
                            ->addActionLabel('+ Agregar día')
                            ->columnSpanFull(),
                    ]),

                Section::make('Bloque 3 · Trivia Bíblica Interactiva (Opcional)')
                    ->description('Preguntas de opción múltiple para aprender jugando sobre esta temporada.')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Repeater::make('trivia_questions')
                            ->label('Preguntas de Trivia')
                            ->schema([
                                TextInput::make('question')
                                    ->label('Pregunta')
                                    ->required()
                                    ->maxLength(300)
                                    ->placeholder('Ej. ¿En qué ciudad nació Jesús según los Evangelios?')
                                    ->columnSpanFull(),

                                Repeater::make('options')
                                    ->label('Opciones de Respuesta (en orden: 0, 1, 2...)')
                                    ->simple(
                                        TextInput::make('option')
                                            ->required()
                                            ->maxLength(200)
                                            ->placeholder('Ej. Belén')
                                    )
                                    ->defaultItems(3)
                                    ->minItems(2)
                                    ->addActionLabel('+ Agregar opción')
                                    ->columnSpanFull(),

                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('correct_index')
                                            ->label('Índice Respuesta Correcta (0 = 1ª, 1 = 2ª, 2 = 3ª)')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->default(0)
                                            ->required(),

                                        Textarea::make('explanation')
                                            ->label('Explicación Bíblica al Responder')
                                            ->rows(2)
                                            ->maxLength(500)
                                            ->placeholder('Ej. Nació en Belén de Judea, cumpliendo la profecía de Miqueas 5, 1.')
                                            ->columnSpan(2),
                                    ]),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['question'] ?? 'Nueva pregunta')
                            ->addActionLabel('+ Agregar pregunta de trivia')
                            ->columnSpanFull(),
                    ]),

                Section::make('Bloque 4 · Reto Comunitario y Botón CTA (Opcional)')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Textarea::make('challenge_text')
                            ->label('Texto del Reto / Compromiso Comunitario')
                            ->rows(2)
                            ->maxLength(500)
                            ->placeholder('Ej. Hoy reconcíliate o escribe un mensaje de paz a alguien especial.')
                            ->columnSpanFull(),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('challenge_button_label')
                                    ->label('Texto del Botón del Reto')
                                    ->maxLength(120)
                                    ->placeholder('Ej. Acepto este reto hoy'),

                                TextInput::make('challenge_participants_count')
                                    ->label('Hermanos que Aceptaron el Reto')
                                    ->numeric()
                                    ->integer()
                                    ->default(0)
                                    ->readOnly()
                                    ->helperText('Se incrementa automáticamente cuando alguien participa desde la web.'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('cta_label')
                                    ->label('Texto de Botón CTA Externo (Opcional)')
                                    ->maxLength(120)
                                    ->placeholder('Ej. Ver horarios de Semana Santa'),

                                TextInput::make('cta_url')
                                    ->label('Enlace del Botón CTA (Opcional)')
                                    ->prefixIcon(Heroicon::OutlinedLink)
                                    ->url()
                                    ->maxLength(2048)
                                    ->placeholder('https://...'),
                            ]),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('priority', 'desc')
            ->striped()
            ->searchPlaceholder('Buscar por título, cinta o etiqueta...')
            ->emptyStateHeading('No hay novedades de temporada registradas')
            ->emptyStateDescription('Crea experiencias interactivas para Navidad, Novena, Semana Santa, Pentecostés y más.')
            ->emptyStateIcon(Heroicon::OutlinedSparkles)
            ->columns([
                TextColumn::make('title')
                    ->label('Temporada / Novedad')
                    ->searchable(['title', 'ribbon_text', 'badge_label'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (SeasonalHighlight $record): ?string => $record->badge_label ?: Str::limit($record->ribbon_text, 55)),

                TextColumn::make('theme_color')
                    ->label('Color')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        SeasonalHighlight::THEME_GOLD => 'Dorado',
                        SeasonalHighlight::THEME_PURPLE => 'Morado',
                        SeasonalHighlight::THEME_RED => 'Rojo',
                        SeasonalHighlight::THEME_TEAL => 'Verde Petróleo',
                        SeasonalHighlight::THEME_BLUE => 'Azul',
                        SeasonalHighlight::THEME_EMERALD => 'Esmeralda',
                        SeasonalHighlight::THEME_ROSE => 'Coral / Fucsia',
                        SeasonalHighlight::THEME_INDIGO => 'Índigo',
                        SeasonalHighlight::THEME_ORANGE => 'Naranja',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        SeasonalHighlight::THEME_GOLD, SeasonalHighlight::THEME_ORANGE => 'warning',
                        SeasonalHighlight::THEME_PURPLE, SeasonalHighlight::THEME_INDIGO => 'primary',
                        SeasonalHighlight::THEME_RED, SeasonalHighlight::THEME_ROSE => 'danger',
                        SeasonalHighlight::THEME_TEAL, SeasonalHighlight::THEME_EMERALD => 'success',
                        SeasonalHighlight::THEME_BLUE => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('start_date')
                    ->label('Vigencia')
                    ->formatStateUsing(fn (SeasonalHighlight $record): string => $record->start_date->format('d/m/Y') . ' → ' . $record->end_date->format('d/m/Y'))
                    ->description(fn (SeasonalHighlight $record): string => $record->repeat_annually ? '🔁 Se repite cada año' : 'Año único')
                    ->sortable(),

                TextColumn::make('priority')
                    ->label('Prioridad')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('challenge_participants_count')
                    ->label('Reto')
                    ->badge()
                    ->color('success')
                    ->formatStateUsing(fn (int $state): string => $state === 1 ? '1 hermano' : "{$state} hermanos")
                    ->alignCenter(),

                ToggleColumn::make('is_active')
                    ->label('Activa')
                    ->disabled(fn (): bool => ! (Auth::user()?->hasPermission('seasonal_highlights', 'edit') ?? false)),
            ])
            ->filters([
                SelectFilter::make('theme_color')
                    ->label('Color Litúrgico')
                    ->options(SeasonalHighlight::themeColorOptions()),

                TernaryFilter::make('repeat_annually')
                    ->label('Repetición Anual'),

                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->trueLabel('Solo activas')
                    ->falseLabel('Solo inactivas'),

                TrashedFilter::make(),
            ])
            ->actions([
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
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSeasonalHighlights::route('/'),
            'create' => Pages\CreateSeasonalHighlight::route('/create'),
            'edit'   => Pages\EditSeasonalHighlight::route('/{record}/edit'),
        ];
    }
}
