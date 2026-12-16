<?php

namespace App\Filament\Resources\Administration\PollResource\RelationManagers;

use App\Models\Poll;
use App\Models\PollQuestion;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static ?string $title = 'Categorías / Preguntas y Nominados';

    protected static ?string $modelLabel = 'Categoría / Pregunta';

    protected static ?string $pluralModelLabel = 'Categorías / Preguntas';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Poll && ! $ownerRecord->requires_registration;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        TextInput::make('question')
                            ->label('Pregunta o Categoría')
                            ->required()
                            ->maxLength(500)
                            ->placeholder('Ej. La Más Constante o ¿Quién es el más comelón?'),

                        TextInput::make('description')
                            ->label('Subtítulo de la Categoría (Opcional)')
                            ->maxLength(400)
                            ->placeholder('Ej. Para ese hermano que nunca falta a una asamblea'),
                    ]),

                Repeater::make('options')
                    ->label('Nominados / Opciones de esta Categoría')
                    ->relationship('options')
                    ->orderColumn('sort_order')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('label')
                                    ->label('Nombre del Nominado / Opción')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Ej. Sandra Soto'),

                                TextInput::make('description')
                                    ->label('Frase corta / Ministerio (Opcional)')
                                    ->maxLength(300)
                                    ->placeholder('Ej. Ministerio de Alabanza'),
                            ]),

                        FileUpload::make('image_path')
                            ->label('Foto / Imagen (Opcional)')
                            ->image()
                            ->disk('public')
                            ->directory('polls/options')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->columnSpanFull(),
                    ])
                    ->defaultItems(3)
                    ->minItems(2)
                    ->addActionLabel('+ Agregar nominado / opción')
                    ->reorderable()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? 'Nuevo nominado')
                    ->columnSpanFull(),
            ])
            ->columns(1);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question')
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order')
            ->striped()
            ->emptyStateHeading('Aún no hay categorías en esta encuesta')
            ->emptyStateDescription('Haz clic en «+ Nueva Categoría» arriba para crear tu primera categoría con sus nominados y fotos.')
            ->emptyStateIcon(Heroicon::OutlinedSparkles)
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn ($state, PollQuestion $record, $rowLoop): string => '#' . ($rowLoop->iteration ?? $state))
                    ->alignCenter(),

                ImageColumn::make('options_preview')
                    ->label('Nominados')
                    ->circular()
                    ->stacked()
                    ->limit(5)
                    ->limitedRemainingText()
                    ->height(40)
                    ->getStateUsing(fn (PollQuestion $record): array => $record->options
                        ->pluck('image_url')
                        ->filter()
                        ->values()
                        ->all()),

                TextColumn::make('question')
                    ->label('Categoría / Pregunta')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (PollQuestion $record): ?string => $record->description ?: $record->options->pluck('label')->join(' · ')),

                TextColumn::make('options_count')
                    ->label('Opciones')
                    ->counts('options')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (int $state): string => "{$state} opciones")
                    ->alignCenter(),

                TextColumn::make('votes_count')
                    ->label('Votos')
                    ->counts('votes')
                    ->badge()
                    ->color('success')
                    ->formatStateUsing(fn (int $state): string => $state === 1 ? '1 voto' : "{$state} votos")
                    ->alignCenter(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('+ Nueva Categoría')
                    ->icon(Heroicon::OutlinedPlus)
                    ->modalHeading('Crear Categoría y Nominados')
                    ->modalWidth('4xl')
                    ->slideOver()
                    ->createAnother(true)
                    ->mutateFormDataUsing(function (array $data): array {
                        $maxOrder = (int) $this->getOwnerRecord()->questions()->max('sort_order');
                        $data['sort_order'] = $maxOrder + 1;

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Editar')
                    ->icon(Heroicon::OutlinedPencil)
                    ->color('info')
                    ->modalHeading('Editar Categoría y Nominados')
                    ->modalWidth('4xl')
                    ->slideOver(),

                DeleteAction::make()
                    ->label('Eliminar')
                    ->icon(Heroicon::OutlinedTrash),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
