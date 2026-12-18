<?php

namespace App\Filament\Resources\Administration;

use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Resources\Administration\AnnouncementResource\Pages;
use App\Models\Announcement;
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
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AnnouncementResource extends Resource
{
    use HasModulePermissions;

    protected static ?string $model = Announcement::class;

    protected static ?string $modelLabel = 'Anuncio';

    protected static ?string $pluralModelLabel = 'Anuncios';

    protected static function getPermissionModule(): string
    {
        return 'announcements';
    }

    protected static ?string $navigationLabel = 'Anuncios';

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 0;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contenido del Anuncio / Campaña')
                    ->description('Difunde campañas solidarias, colectas, retiros o avisos importantes en todas las secciones del portal web.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Título del Anuncio')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Ej. Colecta de Cuadernos — Niños del Popular'),

                                TextInput::make('badge_label')
                                    ->label('Etiqueta Superior (Opcional)')
                                    ->maxLength(100)
                                    ->placeholder('Ej. CAMPAÑA SOLIDARIA, AVISO IMPORTANTE, RETIRO'),
                            ]),

                        Textarea::make('description')
                            ->label('Descripción / Mensaje')
                            ->rows(4)
                            ->maxLength(1500)
                            ->placeholder('Ej. Este enero llevaremos cuadernos y útiles escolares a los niños del Popular. ¡Súmate donando un kit o escribiéndonos!')
                            ->columnSpanFull(),

                        FileUpload::make('image_path')
                            ->label('Imagen o Afiche Promocional (Opcional)')
                            ->image()
                            ->disk('public')
                            ->directory('announcements')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->nullable()
                            ->helperText('Recomendado formato vertical/cuadrado u horizontal limpio (JPG, PNG o WebP, máx. 5 MB).')
                            ->columnSpanFull(),
                    ]),

                Section::make('Enlace de Acción, Estilo y Vigencia')
                    ->description('Configura el botón de destino, cómo aparecerá flotando en la web y las fechas en que debe mostrarse automáticamente.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('cta_label')
                                    ->label('Texto del Botón (Opcional)')
                                    ->maxLength(120)
                                    ->placeholder('Ej. Quiero apoyar, Más información, Escribir por WhatsApp'),

                                TextInput::make('cta_url')
                                    ->label('Enlace / URL de Destino (Opcional)')
                                    ->prefixIcon(Heroicon::OutlinedLink)
                                    ->maxLength(500)
                                    ->placeholder('Ej. https://wa.me/57300... o /eventos/colecta-cuadernos')
                                    ->helperText('Puede ser un link de WhatsApp, una URL externa o una ruta interna del portal (ej. /eventos).'),
                            ]),

                        Toggle::make('open_in_new_tab')
                            ->label('Abrir enlace en una pestaña nueva')
                            ->default(true),

                        Grid::make(2)
                            ->schema([
                                Select::make('display_style')
                                    ->label('Formato en el Portal Web')
                                    ->options(Announcement::DISPLAY_STYLES)
                                    ->default('floating_card')
                                    ->required()
                                    ->native(false),

                                Select::make('accent_color')
                                    ->label('Color de Acento')
                                    ->options(Announcement::ACCENT_COLORS)
                                    ->default('amber')
                                    ->required()
                                    ->native(false),
                            ]),

                        Grid::make(3)
                            ->schema([
                                DateTimePicker::make('starts_at')
                                    ->label('Mostrar desde (Opcional)')
                                    ->native(false)
                                    ->placeholder('Inmediatamente'),

                                DateTimePicker::make('ends_at')
                                    ->label('Ocultar automáticamente el (Opcional)')
                                    ->native(false)
                                    ->afterOrEqual('starts_at')
                                    ->placeholder('Sin fecha límite'),

                                TextInput::make('sort_order')
                                    ->label('Prioridad / Orden')
                                    ->numeric()
                                    ->integer()
                                    ->required()
                                    ->minValue(1)
                                    ->default(fn (): int => max(1, ((int) Announcement::query()->max('sort_order')) + 1))
                                    ->helperText('El número más bajo se muestra primero.'),
                            ]),

                        Toggle::make('is_active')
                            ->label('Anuncio Activo (Visible en el Portal Web)')
                            ->default(true),
                    ]),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->reorderable(fn (): ?string => (Auth::user()?->hasPermission('announcements', 'edit') ?? false) ? 'sort_order' : null)
            ->striped()
            ->searchPlaceholder('Buscar por título, etiqueta o descripción...')
            ->emptyStateHeading('No hay anuncios registrados')
            ->emptyStateDescription('Crea un anuncio flotante para difundir campañas solidarias, colectas o avisos importantes en toda la web.')
            ->emptyStateIcon(Heroicon::OutlinedMegaphone)
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Afiche')
                    ->disk('public')
                    ->circular()
                    ->defaultImageUrl(url('/images/logo.png')),

                TextColumn::make('title')
                    ->label('Anuncio')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (Announcement $record): ?string => $record->badge_label),

                TextColumn::make('display_style')
                    ->label('Formato')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'floating_card' => 'Flotante',
                        'modal_popup' => 'Popup',
                        'top_bar' => 'Barra Superior',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'floating_card' => 'warning',
                        'modal_popup' => 'info',
                        'top_bar' => 'primary',
                        default => 'gray',
                    })
                    ->alignCenter(),

                TextColumn::make('status_label')
                    ->label('Vigencia')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Vigente' => 'success',
                        'Programado' => 'info',
                        'Finalizado' => 'warning',
                        default => 'gray',
                    })
                    ->description(fn (Announcement $record): ?string => $record->ends_at
                        ? 'Hasta: ' . $record->ends_at->format('d/m/Y H:i')
                        : null)
                    ->alignCenter(),

                ToggleColumn::make('is_active')
                    ->label('Activo')
                    ->disabled(fn (): bool => ! (Auth::user()?->hasPermission('announcements', 'edit') ?? false)),

                TextColumn::make('sort_order')
                    ->label('Orden')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('display_style')
                    ->label('Formato')
                    ->options(Announcement::DISPLAY_STYLES),

                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->trueLabel('Solo activos')
                    ->falseLabel('Solo inactivos'),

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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
