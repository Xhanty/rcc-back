<?php

namespace App\Filament\Resources\AttendanceResource\Pages;

use App\Filament\Resources\AttendanceResource;
use App\Models\Event;
use App\Models\Assistant;
use App\Models\Attendance;
use Filament\Resources\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;

class ManageAttendances extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = AttendanceResource::class;

    protected string $view = 'filament.resources.attendance-resource.pages.manage-attendances';

    // State properties
    public ?int $selectedEventId = null;
    public ?Event $selectedEvent = null;
    public string $activeTab = 'register';
    
    public string $searchDocument = '';
    public ?Assistant $searchedAssistant = null;
    public bool $assistantExists = false;
    public bool $showRegisterForm = false;
    public bool $hasAttended = false;
    public bool $isSearchingByName = false;
    public array $nameSearchResults = [];

    // Registration Form Fields
    public string $newAssistantDocument = '';
    public string $newAssistantName = '';
    public ?string $newAssistantBirthDate = '';
    public string $newAssistantEmail = '';
    public ?string $newAssistantPhone = '';

    public function getTitle(): string
    {
        return 'Control de Asistencia';
    }

    public function selectEvent(int $eventId): void
    {
        $event = Event::find($eventId);
        if ($event && in_array($event->status, ['published', 'not_published'])) {
            $this->selectedEventId = $eventId;
            $this->selectedEvent = $event;
            $this->activeTab = 'register';
            $this->resetSearch();
            $this->resetTable();
        } else {
            Notification::make()
                ->title('Evento inválido o no disponible para registro')
                ->danger()
                ->send();
        }
    }

    public function deselectEvent(): void
    {
        $this->selectedEventId = null;
        $this->selectedEvent = null;
        $this->activeTab = 'register';
        $this->resetSearch();
        $this->resetTable();
    }

    public function setActiveTab(string $tab): void
    {
        if (in_array($tab, ['register', 'list'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function getRegisteredCount(): int
    {
        if (! $this->selectedEventId) {
            return 0;
        }

        return Attendance::query()
            ->where('event_id', $this->selectedEventId)
            ->count();
    }

    public function updatedSearchDocument($value): void
    {
        $value = trim($value);
        if (empty($value)) {
            $this->cancelSearch();
            return;
        }

        // Determinar si la búsqueda es numérica (cédula/documento) o de texto (nombre/apellido)
        $isNumeric = preg_match('/^[0-9]+$/', str_replace(['.', '-', ' '], '', $value));

        if ($isNumeric) {
            $this->isSearchingByName = false;
            $this->nameSearchResults = [];

            $assistant = Assistant::where('document', $value)->first();

            if ($assistant) {
                $this->setFoundAssistant($assistant);
            } else {
                $this->searchedAssistant = null;
                $this->assistantExists = false;
                $this->showRegisterForm = true;
                $this->hasAttended = false;
                $this->newAssistantDocument = $value;
                $this->newAssistantName = '';
                $this->newAssistantBirthDate = '';
                $this->newAssistantEmail = '';
                $this->newAssistantPhone = '';
            }
        } else {
            // Búsqueda por texto (nombre o apellido)
            $this->isSearchingByName = true;
            $this->searchedAssistant = null;
            $this->assistantExists = false;
            $this->showRegisterForm = false;
            $this->hasAttended = false;

            $assistants = Assistant::query()
                ->where('name', 'like', '%' . $value . '%')
                ->orderBy('name')
                ->limit(10)
                ->get();

            $this->nameSearchResults = $assistants->map(function ($ast) {
                $alreadyAttended = Attendance::where('event_id', $this->selectedEventId)
                    ->where('assistant_id', $ast->id)
                    ->exists();

                return [
                    'id' => $ast->id,
                    'name' => $ast->name,
                    'document' => $ast->document,
                    'phone' => $ast->phone,
                    'birth_date' => $ast->birth_date ? \Carbon\Carbon::parse($ast->birth_date)->format('d/m/Y') : null,
                    'has_attended' => $alreadyAttended,
                ];
            })->toArray();
        }
    }

    public function selectAssistant(int $assistantId): void
    {
        $assistant = Assistant::find($assistantId);
        if ($assistant) {
            $this->setFoundAssistant($assistant);
            $this->nameSearchResults = [];
        }
    }

    public function reOpenNameResults(): void
    {
        $this->searchedAssistant = null;
        $this->assistantExists = false;
        $this->hasAttended = false;
        $this->updatedSearchDocument($this->searchDocument);
    }

    protected function setFoundAssistant(Assistant $assistant): void
    {
        $this->searchedAssistant = $assistant;
        $this->assistantExists = true;
        $this->showRegisterForm = false;
        $this->hasAttended = Attendance::where('event_id', $this->selectedEventId)
            ->where('assistant_id', $assistant->id)
            ->exists();
    }

    public function markAttendance(): void
    {
        if (!$this->selectedEventId || !$this->searchedAssistant) {
            return;
        }

        if ($this->hasAttended) {
            Notification::make()
                ->title('Este asistente ya registró su asistencia')
                ->warning()
                ->send();
            return;
        }

        Attendance::create([
            'event_id' => $this->selectedEventId,
            'assistant_id' => $this->searchedAssistant->id,
        ]);

        Notification::make()
            ->title('Asistencia registrada con éxito')
            ->success()
            ->send();

        $this->resetSearch();
    }

    public function registerAndMarkAttendance(): void
    {
        $this->validate([
            'newAssistantDocument' => 'required|string|max:255|unique:assistants,document',
            'newAssistantName' => 'required|string|max:255',
            'newAssistantBirthDate' => 'required|date|before_or_equal:today',
            'newAssistantEmail' => 'nullable|email|max:255|unique:assistants,email',
            'newAssistantPhone' => 'nullable|string|max:30',
        ], [
            'newAssistantDocument.unique' => 'Esta cédula ya está registrada.',
            'newAssistantEmail.unique' => 'Este correo electrónico ya está registrado.',
            'newAssistantName.required' => 'El nombre completo es obligatorio.',
            'newAssistantBirthDate.required' => 'La fecha de nacimiento es obligatoria.',
            'newAssistantBirthDate.date' => 'La fecha de nacimiento no es válida.',
            'newAssistantBirthDate.before_or_equal' => 'La fecha de nacimiento no puede ser una fecha futura.',
        ]);

        $email = trim($this->newAssistantEmail);
        $email = $email === '' ? null : $email;

        $assistant = Assistant::create([
            'document' => $this->newAssistantDocument,
            'name' => $this->newAssistantName,
            'email' => $email,
            'phone' => $this->newAssistantPhone,
            'birth_date' => $this->newAssistantBirthDate,
        ]);

        Attendance::create([
            'event_id' => $this->selectedEventId,
            'assistant_id' => $assistant->id,
        ]);

        Notification::make()
            ->title('Asistente registrado y asistencia marcada')
            ->success()
            ->send();

        $this->resetSearch();
    }

    public function cancelSearch(): void
    {
        $this->resetSearch();
    }

    private function resetSearch(): void
    {
        $this->searchDocument = '';
        $this->searchedAssistant = null;
        $this->assistantExists = false;
        $this->showRegisterForm = false;
        $this->hasAttended = false;
        $this->isSearchingByName = false;
        $this->nameSearchResults = [];
        
        $this->newAssistantDocument = '';
        $this->newAssistantName = '';
        $this->newAssistantBirthDate = '';
        $this->newAssistantEmail = '';
        $this->newAssistantPhone = '';
    }

    public function getEvents(): \Illuminate\Database\Eloquent\Collection
    {
        return Event::query()
            ->whereIn('status', ['published', 'not_published'])
            ->orderBy('start_datetime', 'desc')
            ->get();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Attendance::query()
                    ->where('event_id', $this->selectedEventId)
                    ->with('assistant')
            )
            ->columns([
                TextColumn::make('assistant.document')
                    ->label('Cédula / Documento')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('assistant.name')
                    ->label('Nombre Completo')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Hora de Registro')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                DeleteAction::make()
                    ->label('Eliminar')
                    ->tooltip('Eliminar asistencia de este evento')
                    ->modalHeading('Eliminar Asistencia')
                    ->modalDescription('¿Estás seguro que deseas eliminar este resucitado del evento?')
                    ->modalSubmitActionLabel('Sí, eliminar')
                    ->successNotificationTitle('Asistencia eliminada correctamente')
                    ->after(fn () => $this->resetSearch()),
            ])
            ->headerActions([
                Action::make('refresh')
                    ->label('Refrescar')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->action(fn () => null),
            ])
            ->searchPlaceholder('Buscar entre los ya registrados...')
            ->emptyStateHeading('Aún no hay asistentes registrados')
            ->emptyStateDescription('Cambia a la pestaña «Registrar» para tomar asistencia por cédula o nombre.');
    }
}
