<?php

namespace App\Filament\Resources\Administration;

use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Resources\Administration\EventResource\Pages;
use App\Models\Event;
use App\Models\EventType;
use Illuminate\Support\Facades\Auth;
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
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Actions\Action;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class EventResource extends Resource
{
    use HasModulePermissions;

    protected static ?string $model = Event::class;

    protected static ?string $modelLabel = 'Evento';

    protected static ?string $pluralModelLabel = 'Eventos';

    protected static function getPermissionModule(): string
    {
        return 'events';
    }

    protected static ?string $navigationLabel = 'Eventos';

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make('Información General')
                        ->schema([
                            TextInput::make('title')
                                ->label('Título')
                                ->prefixIcon(Heroicon::OutlinedTicket)
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (string $operation, ?string $state, $set, $get) {
                                    if ($operation === 'create' && filled($state)) {
                                        $dateStr = filled($get('start_datetime'))
                                            ? \Carbon\Carbon::parse($get('start_datetime'))->format('Y-m-d')
                                            : now()->format('Y-m-d');

                                        $set('slug', Str::slug($state) . '-' . $dateStr);
                                    }
                                })
                                ->placeholder('Ej. Conferencia Anual de Jóvenes'),

                            TextInput::make('slug')
                                ->label('Slug')
                                ->prefixIcon(Heroicon::OutlinedLink)
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true)
                                ->readOnly()
                                ->placeholder('ej. conferencia-anual-de-jovenes-2026-01-26'),

                            Select::make('event_type_id')
                                ->label('Tipo de Evento')
                                ->relationship('eventType', 'name')
                                ->searchable()
                                ->preload()
                                ->live()
                                ->required()
                                ->placeholder('Selecciona un tipo de evento'),

                            Grid::make(2)
                                ->schema([
                                    TextInput::make('guest_name')
                                        ->label('Nombre del Invitado (Opcional)')
                                        ->prefixIcon(Heroicon::OutlinedUser)
                                        ->maxLength(255)
                                        ->placeholder('Ej. Padre Freddy Bustamante'),

                                    TextInput::make('guest_instagram')
                                        ->label('Instagram del Invitado (Opcional)')
                                        ->prefixIcon(Heroicon::OutlinedGlobeAlt)
                                        ->maxLength(500)
                                        ->placeholder('Ej. https://www.instagram.com/usuario o @usuario'),
                                ]),

                            Textarea::make('short_description')
                                ->label('Descripción Corta')
                                ->rows(3)
                                ->maxLength(500)
                                ->placeholder('Una breve descripción que se mostrará en las tarjetas de eventos...'),
                        ]),

                    Step::make('Contenido y Multimedia')
                        ->schema([
                            RichEditor::make('content')
                                ->label('Contenido Detallado')
                                ->placeholder('Escribe la descripción completa y detalles del evento aquí...')
                                ->columnSpanFull(),

                            FileUpload::make('banner_image_path')
                                ->label('Imagen de Portada (Banner)')
                                ->image()
                                ->maxSize(5120)
                                ->disk('public')
                                ->visibility('public')
                                ->directory('events/banners')
                                ->columnSpanFull(),

                            Select::make('prayers')
                                ->label('Oraciones del Evento')
                                ->relationship(
                                    name: 'prayers',
                                    titleAttribute: 'title',
                                    modifyQueryUsing: fn(Builder $query) => $query->where('type', 'oracion')
                                )
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->prefixIcon(Heroicon::OutlinedBookOpen)
                                ->helperText('Opcional. Selecciona una o más oraciones para este evento.')
                                ->placeholder('Selecciona oraciones'),

                            Select::make('songs')
                                ->label('Canciones del Evento')
                                ->relationship('songs', 'title')
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->prefixIcon(Heroicon::OutlinedMusicalNote)
                                ->helperText('Opcional. Selecciona una o más canciones del repertorio para este evento.')
                                ->placeholder('Selecciona canciones'),
                        ]),

                    Step::make('Modalidad y Ubicación')
                        ->schema([
                            Select::make('modality')
                                ->label('Modalidad')
                                ->options([
                                    'in_person' => 'Presencial',
                                    'virtual' => 'Virtual',
                                ])
                                ->required()
                                ->live()
                                ->default('in_person'),

                            TextInput::make('venue_name')
                                ->label('Nombre del Lugar')
                                ->prefixIcon(Heroicon::OutlinedBuildingOffice)
                                ->visible(fn(Get $get): bool => $get('modality') === 'in_person')
                                ->required(fn(Get $get): bool => $get('modality') === 'in_person')
                                ->maxLength(255)
                                ->placeholder('Ej. Auditorio Principal'),

                            TextInput::make('address')
                                ->label('Dirección')
                                ->prefixIcon(Heroicon::OutlinedMapPin)
                                ->visible(fn(Get $get): bool => $get('modality') === 'in_person')
                                ->required(fn(Get $get): bool => $get('modality') === 'in_person')
                                ->maxLength(255)
                                ->placeholder('Ej. Av. Siempreviva 123'),

                            TextInput::make('live_url')
                                ->label('Enlace de la Transmisión (URL)')
                                ->prefixIcon(Heroicon::OutlinedVideoCamera)
                                ->visible(fn(Get $get): bool => $get('modality') === 'virtual')
                                ->required(fn(Get $get): bool => $get('modality') === 'virtual')
                                ->url()
                                ->maxLength(2048)
                                ->placeholder('Ej. https://youtube.com/live/... o Zoom link'),
                        ]),

                    Step::make('Fechas y Configuración')
                        ->schema([
                            DateTimePicker::make('start_datetime')
                                ->label('Fecha y Hora de Inicio')
                                ->required()
                                ->native(false)
                                ->live()
                                ->afterStateUpdated(function (string $operation, ?string $state, $set, $get) {
                                    if ($operation === 'create' && filled($get('title'))) {
                                        $dateStr = filled($state)
                                            ? \Carbon\Carbon::parse($state)->format('Y-m-d')
                                            : now()->format('Y-m-d');

                                        $set('slug', Str::slug($get('title')) . '-' . $dateStr);
                                    }
                                })
                                ->placeholder('Selecciona la fecha y hora de inicio'),

                            DateTimePicker::make('end_datetime')
                                ->label('Fecha y Hora de Fin')
                                ->native(false)
                                ->afterOrEqual('start_datetime')
                                ->placeholder('Opcional'),

                            Select::make('status')
                                ->label('Estado del Evento (Gestión Interna / Asistencia)')
                                ->options([
                                    'draft' => 'Borrador',
                                    'published' => 'Publicado',
                                    'cancelled' => 'Cancelado',
                                    'completed' => 'Completado',
                                ])
                                ->required()
                                ->default('published')
                                ->helperText('«Publicado» habilita el registro de asistencia. La visibilidad en la página web se controla abajo.'),

                            Select::make('show_on_web_override')
                                ->label('Visibilidad en la Página Web (Excepción)')
                                ->options([
                                    '1' => 'Excepción: Mostrar en la Página Web',
                                    '0' => 'Excepción: Ocultar de la Página Web',
                                ])
                                ->placeholder('Automático (Según el Tipo de Evento)')
                                ->nullable()
                                ->formatStateUsing(fn ($state): ?string => $state === null ? null : ((bool) $state ? '1' : '0'))
                                ->dehydrateStateUsing(fn ($state): ?bool => ($state === null || $state === '') ? null : (bool) $state)
                                ->helperText(function (Get $get): string {
                                    $typeId = $get('event_type_id');
                                    if (! $typeId) {
                                        return 'Por defecto hereda la visibilidad configurada en su Tipo de Evento.';
                                    }

                                    $eventType = EventType::find($typeId);
                                    if (! $eventType) {
                                        return 'Por defecto hereda la visibilidad configurada en su Tipo de Evento.';
                                    }

                                    return $eventType->show_on_web
                                        ? "🌐 Por defecto «{$eventType->name}» SÍ se muestra en la página web. Usa este selector solo si deseas ocultarlo por excepción."
                                        : "🔒 Por defecto «{$eventType->name}» está OCULTO en la página web. Elige «Excepción: Mostrar en la Página Web» si deseas publicarlo.";
                                }),
                        ]),
                ])
                    ->skippable()
                    ->extraAttributes(['class' => 'rcc-event-wizard'])
                    ->columnSpanFull()
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_datetime', 'desc')
            ->striped()
            ->searchPlaceholder('Buscar por título...')
            ->searchDebounce('500ms')
            ->emptyStateHeading('No hay eventos registrados')
            ->emptyStateDescription('Crea un nuevo evento para comenzar.')
            ->emptyStateIcon(Heroicon::OutlinedCalendar)
            ->columns([
                TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('eventType.name')
                    ->label('Tipo de Evento')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('modality')
                    ->label('Modalidad')
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'in_person' => 'Presencial',
                        'virtual' => 'Virtual',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'in_person' => 'info',
                        'virtual' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                SelectColumn::make('status')
                    ->label('Estado')
                    ->disabled(fn (): bool => ! (Auth::user()?->hasPermission('events', 'edit') ?? false))
                    ->options([
                        'draft' => 'Borrador',
                        'published' => 'Publicado',
                        'cancelled' => 'Cancelado',
                        'completed' => 'Completado',
                    ])
                    ->sortable()
                    ->selectablePlaceholder(false),

                TextColumn::make('is_visible_on_web')
                    ->label('Página Web')
                    ->badge()
                    ->getStateUsing(fn (Event $record): string => $record->is_visible_on_web ? '🌐 Visible' : '🔒 Interno')
                    ->color(fn (Event $record): string => $record->is_visible_on_web ? 'success' : 'gray')
                    ->description(fn (Event $record): ?string => $record->show_on_web_override !== null ? 'Por excepción' : null),

                TextColumn::make('start_datetime')
                    ->label('Fecha de Inicio')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_type_id')
                    ->label('Tipo de Evento')
                    ->relationship('eventType', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('modality')
                    ->label('Modalidad')
                    ->options([
                        'in_person' => 'Presencial',
                        'virtual' => 'Virtual',
                    ]),

                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'draft' => 'Borrador',
                        'published' => 'Publicado',
                        'cancelled' => 'Cancelado',
                        'completed' => 'Completado',
                    ]),

                TrashedFilter::make()->native(false),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->label('Modificar')
                        ->icon(Heroicon::OutlinedPencil)
                        ->color('info'),

                    Action::make('viewAssistants')
                        ->label('Ver Asistentes')
                        ->icon(Heroicon::OutlinedUsers)
                        ->color('success')
                        ->url(fn(Event $record): string => static::getUrl('assistants', ['record' => $record])),

                    DeleteAction::make()
                        ->label('Eliminar')
                        ->icon(Heroicon::OutlinedTrash),

                    RestoreAction::make()
                        ->label('Restaurar')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('success'),

                    ForceDeleteAction::make()
                        ->label('Eliminar permanentemente')
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger'),
                ])
                    ->tooltip('Opciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn(Builder $query) => $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]));
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
            'assistants' => Pages\ViewEventAssistants::route('/{record}/assistants'),
        ];
    }
}
