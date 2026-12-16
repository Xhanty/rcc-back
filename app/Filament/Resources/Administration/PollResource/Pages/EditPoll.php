<?php

namespace App\Filament\Resources\Administration\PollResource\Pages;

use App\Filament\Resources\Administration\PollResource;
use App\Models\Poll;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPoll extends EditRecord
{
    protected static string $resource = PollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('results')
                ->label(fn (Poll $record): string => $record->requires_registration ? 'Ver inscritos' : 'Ver estadísticas')
                ->icon(Heroicon::OutlinedChartBar)
                ->color('warning')
                ->modalHeading(fn (Poll $record): string => $record->requires_registration ? 'Personas Inscritas' : 'Estadísticas y Conteo de Votos')
                ->modalWidth('4xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Cerrar')
                ->modalContent(fn (Poll $record) => view('filament.components.poll-results', ['poll' => $record])),

            DeleteAction::make()
                ->label('Eliminar')
                ->color('danger'),
            ForceDeleteAction::make()
                ->label('Eliminar permanentemente'),
            RestoreAction::make()
                ->label('Restaurar')
                ->color('success'),
        ];
    }
}
