<x-filament-panels::page>
    <style>
        .attendance-events-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (min-width: 768px) {
            .attendance-events-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 1.25rem;
            }
        }
        @media (min-width: 1024px) {
            .attendance-events-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .attendance-shell {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            max-width: 56rem;
            width: 100%;
            margin: 0 auto;
        }
        .attendance-event-banner {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            padding: 1rem 1.125rem;
            border-radius: 1rem;
            border: 1px solid rgba(27, 77, 79, 0.22);
            background: linear-gradient(135deg, rgba(27, 77, 79, 0.08) 0%, rgba(217, 119, 6, 0.05) 100%);
        }
        .dark .attendance-event-banner {
            border-color: rgba(255, 255, 255, 0.09);
            background: linear-gradient(135deg, rgba(27, 77, 79, 0.28) 0%, rgba(23, 28, 28, 0.92) 100%);
        }
        .attendance-event-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .attendance-event-title {
            font-size: 1.05rem;
            font-weight: 800;
            line-height: 1.3;
            margin-top: 0.35rem;
        }
        @media (min-width: 640px) {
            .attendance-event-title {
                font-size: 1.25rem;
            }
        }
        .attendance-event-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem 1rem;
            font-size: 0.78rem;
            opacity: 0.78;
        }

        /* Segmented Control (Mobile-First Tabs) */
        .attendance-tabs {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.375rem;
            padding: 0.375rem;
            border-radius: 0.95rem;
            background: rgba(15, 23, 42, 0.06);
            border: 1px solid rgba(15, 23, 42, 0.08);
        }
        .dark .attendance-tabs {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.08);
        }
        .attendance-tab-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            min-height: 2.85rem;
            padding: 0.55rem 0.75rem;
            border-radius: 0.7rem;
            border: none;
            background: transparent;
            color: inherit;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s ease;
            opacity: 0.72;
        }
        .attendance-tab-btn:hover {
            opacity: 0.95;
        }
        .attendance-tab-btn.is-active {
            background: #1B4D4F;
            color: #ffffff;
            opacity: 1;
            box-shadow: 0 4px 12px rgba(27, 77, 79, 0.28);
        }
        .attendance-tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.45rem;
            height: 1.35rem;
            padding: 0 0.4rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 800;
            background: rgba(217, 119, 6, 0.16);
            color: #d97706;
        }
        .attendance-tab-btn.is-active .attendance-tab-count {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        .attendance-search-card {
            max-width: 36rem;
            width: 100%;
            margin: 0 auto;
        }
        .attendance-flex-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 2.5rem 1.25rem;
        }
        .attendance-actions-row {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }
        @media (min-width: 480px) {
            .attendance-actions-row {
                flex-direction: row;
            }
        }
        .attendance-result-item {
            cursor: pointer;
            padding: 0.85rem 1rem;
            border-radius: 0.75rem;
            border: 1px solid rgba(156, 163, 175, 0.22);
            background-color: rgba(156, 163, 175, 0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            transition: all 0.15s ease;
        }
        .attendance-result-item:hover,
        .attendance-result-item:active {
            border-color: rgba(217, 119, 6, 0.65);
            background-color: rgba(217, 119, 6, 0.08);
        }
        .attendance-helper-banner {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.75rem 0.9rem;
            border-radius: 0.75rem;
            font-size: 0.78rem;
            line-height: 1.35;
            background: rgba(27, 77, 79, 0.08);
            border: 1px solid rgba(27, 77, 79, 0.2);
            color: #1B4D4F;
        }
        .dark .attendance-helper-banner {
            background: rgba(27, 77, 79, 0.22);
            border-color: rgba(45, 212, 191, 0.25);
            color: #99f6e4;
        }
    </style>

    @if (!$selectedEventId)
        {{-- SECTION 1: EVENT SELECTION --}}
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <div>
                <h2 style="font-size: 1.125rem; font-weight: 700; color: inherit;">Selecciona un Evento</h2>
                <p style="font-size: 0.875rem; opacity: 0.7;">Elige el encuentro para comenzar a tomar asistencia.</p>
            </div>

            @php $events = $this->getEvents(); @endphp

            @if ($events->isEmpty())
                <x-filament::section>
                    <div class="attendance-flex-center">
                        <x-filament::icon
                            icon="heroicon-o-calendar-days"
                            style="height: 3rem; width: 3rem; opacity: 0.5; margin-bottom: 1rem;"
                        />
                        <h3 style="font-size: 1rem; font-weight: 700;">No hay eventos disponibles</h3>
                        <p style="font-size: 0.875rem; opacity: 0.7; margin-top: 0.25rem; max-width: 28rem;">
                            Solo se puede tomar asistencia para eventos que estén en estado <strong>Publicado</strong>. Crea o publica un evento para comenzar.
                        </p>
                    </div>
                </x-filament::section>
            @else
                <div class="attendance-events-grid">
                    @foreach ($events as $event)
                        <x-filament::section>
                            <x-slot name="heading">
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                                    <x-filament::badge color="warning">
                                        {{ $event->eventType?->name ?? 'Sin Tipo' }}
                                    </x-filament::badge>
                                    <x-filament::badge :color="$event->modality === 'in_person' ? 'warning' : 'info'">
                                        {{ $event->modality === 'in_person' ? 'Presencial' : 'Virtual' }}
                                    </x-filament::badge>
                                </div>
                                <div style="margin-top: 0.75rem; font-size: 1rem; font-weight: 700; line-height: 1.4rem; min-height: 2.8rem;">
                                    {{ $event->title }}
                                </div>
                            </x-slot>

                            <div style="display: flex; flex-direction: column; gap: 0.9rem;">
                                <p style="font-size: 0.85rem; opacity: 0.7; min-height: 2.4rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    {{ $event->short_description ?? 'Sin descripción corta disponible.' }}
                                </p>

                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                    <div style="display: flex; align-items: center; gap: 0.375rem; font-size: 0.75rem; opacity: 0.75;">
                                        <x-filament::icon icon="heroicon-o-clock" style="height: 1rem; width: 1rem; flex-shrink: 0;" />
                                        <span>{{ $event->start_datetime->format('d/m/Y H:i') }}</span>
                                    </div>

                                    @if($event->modality === 'in_person' && $event->venue_name)
                                        <div style="display: flex; align-items: center; gap: 0.375rem; font-size: 0.75rem; opacity: 0.75; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <x-filament::icon icon="heroicon-o-map-pin" style="height: 1rem; width: 1rem; flex-shrink: 0;" />
                                            <span>{{ $event->venue_name }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div style="margin-top: 0.25rem;">
                                    <x-filament::button
                                        wire:click="selectEvent({{ $event->id }})"
                                        style="width: 100%; justify-content: center;"
                                        color="primary"
                                        icon="heroicon-o-check-circle"
                                    >
                                        Tomar Asistencia
                                    </x-filament::button>
                                </div>
                            </div>
                        </x-filament::section>
                    @endforeach
                </div>
            @endif
        </div>
    @else
        {{-- SECTION 2: ATTENDANCE CHECK-IN (MOBILE-FIRST TABS) --}}
        @php $registeredCount = $this->getRegisteredCount(); @endphp

        <div class="attendance-shell">
            {{-- COMPACT EVENT HEADER --}}
            <div class="attendance-event-banner">
                <div class="attendance-event-top">
                    <div style="min-width: 0; flex: 1;">
                        <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                            <x-filament::badge color="warning" size="sm">
                                {{ $selectedEvent->eventType?->name ?? 'Sin Tipo' }}
                            </x-filament::badge>
                            <x-filament::badge :color="$selectedEvent->modality === 'in_person' ? 'warning' : 'info'" size="sm">
                                {{ $selectedEvent->modality === 'in_person' ? 'Presencial' : 'Virtual' }}
                            </x-filament::badge>
                        </div>
                        <div class="attendance-event-title">
                            {{ $selectedEvent->title }}
                        </div>
                    </div>

                    <x-filament::button
                        wire:click="deselectEvent"
                        color="gray"
                        icon="heroicon-o-arrow-left"
                        size="sm"
                        style="flex-shrink: 0;"
                    >
                        Eventos
                    </x-filament::button>
                </div>

                <div class="attendance-event-meta">
                    <div style="display: flex; align-items: center; gap: 0.35rem;">
                        <x-filament::icon icon="heroicon-o-calendar" style="height: 0.95rem; width: 0.95rem; flex-shrink: 0;" />
                        <span>{{ $selectedEvent->start_datetime->format('d/m/Y H:i') }}</span>
                    </div>
                    @if($selectedEvent->modality === 'in_person' && $selectedEvent->venue_name)
                        <div style="display: flex; align-items: center; gap: 0.35rem;">
                            <x-filament::icon icon="heroicon-o-map-pin" style="height: 0.95rem; width: 0.95rem; flex-shrink: 0;" />
                            <span>{{ $selectedEvent->venue_name }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- SEGMENTED TABS: REGISTRAR vs REGISTRADOS --}}
            <div class="attendance-tabs" role="tablist" aria-label="Modo de asistencia">
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeTab === 'register' ? 'true' : 'false' }}"
                    wire:click="setActiveTab('register')"
                    class="attendance-tab-btn {{ $activeTab === 'register' ? 'is-active' : '' }}"
                >
                    <x-filament::icon icon="heroicon-o-user-plus" style="height: 1.15rem; width: 1.15rem; flex-shrink: 0;" />
                    <span>Registrar</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeTab === 'list' ? 'true' : 'false' }}"
                    wire:click="setActiveTab('list')"
                    class="attendance-tab-btn {{ $activeTab === 'list' ? 'is-active' : '' }}"
                >
                    <x-filament::icon icon="heroicon-o-users" style="height: 1.15rem; width: 1.15rem; flex-shrink: 0;" />
                    <span>Registrados</span>
                    <span class="attendance-tab-count">{{ $registeredCount }}</span>
                </button>
            </div>

            @if ($activeTab === 'register')
                {{-- TAB 1: SOLO REGISTRO DE ASISTENCIA --}}
                <div class="attendance-search-card" wire:key="attendance-tab-register-{{ $selectedEventId }}">
                    <x-filament::section>
                        <x-slot name="heading">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                <span style="font-weight: 800; font-size: 1rem;">Tomar Asistencia</span>
                                <x-filament::badge color="success" size="sm">
                                    {{ $registeredCount }} {{ $registeredCount === 1 ? 'registrado' : 'registrados' }}
                                </x-filament::badge>
                            </div>
                        </x-slot>

                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <p style="font-size: 0.82rem; opacity: 0.78; margin: 0;">
                                Digita la <strong>cédula</strong> o el <strong>nombre</strong> de la persona para marcar su asistencia o crearla si es nueva.
                            </p>

                            <x-filament::input.wrapper>
                                <x-slot name="prefix">
                                    <x-filament::icon icon="heroicon-o-magnifying-glass" style="height: 1.25rem; width: 1.25rem; opacity: 0.6;" />
                                </x-slot>
                                <x-filament::input
                                    type="text"
                                    wire:model.live.debounce.400ms="searchDocument"
                                    placeholder="Escribe cédula o nombre..."
                                    autofocus
                                    style="font-size: 1rem; padding-top: 0.65rem; padding-bottom: 0.65rem;"
                                />
                                @if(!empty($searchDocument))
                                    <x-slot name="suffix">
                                        <button
                                            type="button"
                                            wire:click="cancelSearch"
                                            style="border: none; background: transparent; cursor: pointer; display: flex; align-items: center; opacity: 0.7; padding: 0.25rem;"
                                            title="Limpiar búsqueda"
                                        >
                                            <x-filament::icon icon="heroicon-m-x-mark" style="height: 1.25rem; width: 1.25rem;" />
                                        </button>
                                    </x-slot>
                                @endif
                            </x-filament::input.wrapper>

                            @if(empty($searchDocument))
                                <div class="attendance-helper-banner">
                                    <x-filament::icon icon="heroicon-o-information-circle" style="height: 1.15rem; width: 1.15rem; flex-shrink: 0;" />
                                    <span>
                                        Si te equivocaste al marcar a alguien, entra en la pestaña <strong>Registrados ({{ $registeredCount }})</strong> para buscarlo y eliminarlo.
                                    </span>
                                </div>
                            @endif

                            @if(!empty($searchDocument))
                                <div style="border-top: 1px solid rgba(156,163,175,0.18); padding-top: 1rem; text-align: left;">
                                    @if($isSearchingByName && empty($searchedAssistant))
                                        {{-- RESULTADOS DE BÚSQUEDA POR NOMBRE / APELLIDO --}}
                                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 0 0.25rem;">
                                                <span style="font-size: 0.78rem; font-weight: 700; opacity: 0.75;">
                                                    Coincidencias encontradas ({{ count($nameSearchResults) }})
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="cancelSearch"
                                                    style="font-size: 0.78rem; color: #ef4444; background: none; border: none; cursor: pointer; text-decoration: underline; font-weight: 600;"
                                                >
                                                    Limpiar
                                                </button>
                                            </div>

                                            @if(!empty($nameSearchResults))
                                                <div style="display: flex; flex-direction: column; gap: 0.55rem; max-height: 22rem; overflow-y: auto; padding-right: 0.15rem;">
                                                    @foreach($nameSearchResults as $result)
                                                        <div
                                                            wire:key="assistant-result-{{ $result['id'] }}"
                                                            wire:click="selectAssistant({{ $result['id'] }})"
                                                            class="attendance-result-item"
                                                        >
                                                            <div style="display: flex; flex-direction: column; gap: 0.2rem; min-width: 0;">
                                                                <div style="font-weight: 700; font-size: 0.92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                                    {{ $result['name'] }}
                                                                </div>
                                                                <div style="font-size: 0.76rem; opacity: 0.72; display: flex; gap: 0.45rem; flex-wrap: wrap;">
                                                                    <span>Cédula: <strong>{{ $result['document'] }}</strong></span>
                                                                    @if(!empty($result['phone']))
                                                                        <span>• {{ $result['phone'] }}</span>
                                                                    @endif
                                                                </div>
                                                            </div>

                                                            <div style="flex-shrink: 0;">
                                                                @if($result['has_attended'])
                                                                    <x-filament::badge color="warning" size="sm">
                                                                        Ya asistió
                                                                    </x-filament::badge>
                                                                @else
                                                                    <x-filament::badge color="primary" size="sm">
                                                                        Seleccionar
                                                                    </x-filament::badge>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <p style="font-size: 0.75rem; opacity: 0.65; text-align: center; margin: 0;">
                                                    Toca una persona para confirmar su asistencia.
                                                </p>
                                            @else
                                                <div style="padding: 1.5rem 1rem; text-align: center; background-color: rgba(156,163,175,0.05); border: 1px dashed rgba(156,163,175,0.28); border-radius: 0.75rem;">
                                                    <x-filament::icon icon="heroicon-o-user-minus" style="height: 2rem; width: 2rem; margin: 0 auto 0.5rem auto; opacity: 0.45;" />
                                                    <div style="font-size: 0.9rem; font-weight: 700;">No se encontraron resultados</div>
                                                    <div style="font-size: 0.78rem; opacity: 0.72; margin-top: 0.25rem;">
                                                        No hay nadie registrado con el nombre "<strong>{{ $searchDocument }}</strong>". Si es nuevo, digita su <strong>número de cédula</strong> para crearlo.
                                                    </div>
                                                    <div style="margin-top: 0.85rem;">
                                                        <x-filament::button
                                                            type="button"
                                                            wire:click="cancelSearch"
                                                            color="gray"
                                                            size="sm"
                                                        >
                                                            Limpiar búsqueda
                                                        </x-filament::button>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @elseif($assistantExists && $searchedAssistant)
                                        {{-- PREVIEW ASSISTANT --}}
                                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                                            <div style="padding: 1rem; background-color: rgba(156,163,175,0.06); border: 1px solid rgba(156,163,175,0.2); border-radius: 0.75rem;">
                                                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(156,163,175,0.16); padding-bottom: 0.55rem; margin-bottom: 0.65rem;">
                                                    <span style="font-size: 0.75rem; font-weight: 700; opacity: 0.65;">
                                                        {{ $isSearchingByName ? 'Asistente Seleccionado' : 'Asistente Encontrado' }}
                                                    </span>
                                                    <div style="display: flex; gap: 0.55rem; align-items: center;">
                                                        @if($isSearchingByName)
                                                            <button
                                                                type="button"
                                                                wire:click="reOpenNameResults"
                                                                style="font-size: 0.78rem; color: #d97706; background: none; border: none; cursor: pointer; text-decoration: underline; font-weight: 600;"
                                                            >
                                                                Cambiar
                                                            </button>
                                                        @endif
                                                        <x-filament::badge color="success" size="sm">Activo</x-filament::badge>
                                                    </div>
                                                </div>
                                                <div style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.88rem;">
                                                    <div style="font-weight: 800; font-size: 1rem;">{{ $searchedAssistant->name }}</div>
                                                    <div style="font-size: 0.8rem; opacity: 0.78;">Cédula: <strong>{{ $searchedAssistant->document }}</strong></div>
                                                    @if($searchedAssistant->phone)
                                                        <div style="font-size: 0.78rem; opacity: 0.72;">Teléfono: {{ $searchedAssistant->phone }}</div>
                                                    @endif
                                                    <div style="font-size: 0.78rem; opacity: 0.72;">Correo: {{ $searchedAssistant->email ?? 'No registrado' }}</div>
                                                    <div style="font-size: 0.78rem; opacity: 0.72;">Nacimiento: {{ $searchedAssistant->birth_date ? \Carbon\Carbon::parse($searchedAssistant->birth_date)->format('d/m/Y') : 'No registrada' }}</div>
                                                </div>
                                            </div>

                                            @if($hasAttended)
                                                <div style="display: flex; align-items: center; gap: 0.55rem; padding: 0.9rem 1rem; background-color: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.28); color: rgb(217,119,6); border-radius: 0.75rem;">
                                                    <x-filament::icon icon="heroicon-o-exclamation-triangle" style="height: 1.25rem; width: 1.25rem; flex-shrink: 0;" />
                                                    <span style="font-size: 0.82rem; font-weight: 600;">Esta persona ya registró su asistencia a este evento.</span>
                                                </div>
                                                <div class="attendance-actions-row">
                                                    <x-filament::button
                                                        wire:click="cancelSearch"
                                                        color="gray"
                                                        size="lg"
                                                        style="width: 100%; justify-content: center;"
                                                    >
                                                        Limpiar Búsqueda
                                                    </x-filament::button>
                                                </div>
                                            @else
                                                <div class="attendance-actions-row">
                                                    <x-filament::button
                                                        wire:click="markAttendance"
                                                        color="success"
                                                        icon="heroicon-o-check"
                                                        size="lg"
                                                        style="width: 100%; justify-content: center;"
                                                    >
                                                        Confirmar Asistencia
                                                    </x-filament::button>
                                                    <x-filament::button
                                                        wire:click="cancelSearch"
                                                        color="gray"
                                                        size="lg"
                                                        style="width: 100%; justify-content: center;"
                                                    >
                                                        Cancelar
                                                    </x-filament::button>
                                                </div>
                                            @endif
                                        </div>
                                    @elseif($showRegisterForm)
                                        {{-- REGISTRATION FORM --}}
                                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                                            <div style="display: flex; align-items: center; gap: 0.55rem; padding: 0.85rem; background-color: rgba(59,130,246,0.09); border: 1px solid rgba(59,130,246,0.24); color: rgb(59,130,246); border-radius: 0.75rem;">
                                                <x-filament::icon icon="heroicon-o-user-plus" style="height: 1.25rem; width: 1.25rem; flex-shrink: 0;" />
                                                <span style="font-size: 0.8rem; font-weight: 600;">Asistente nuevo. Completa sus datos para registrarlo y marcar su asistencia.</span>
                                            </div>

                                            <form wire:submit.prevent="registerAndMarkAttendance" style="display: flex; flex-direction: column; gap: 0.9rem;">
                                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                    <label style="font-size: 0.78rem; font-weight: 600; opacity: 0.8;">Cédula / Documento</label>
                                                    <x-filament::input.wrapper>
                                                        <x-filament::input
                                                            type="text"
                                                            wire:model="newAssistantDocument"
                                                            disabled
                                                        />
                                                    </x-filament::input.wrapper>
                                                </div>

                                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                    <label style="font-size: 0.78rem; font-weight: 600; opacity: 0.8;">Nombre Completo <span style="color: #ef4444;">*</span></label>
                                                    <x-filament::input.wrapper :valid="!$errors->has('newAssistantName')">
                                                        <x-filament::input
                                                            type="text"
                                                            wire:model="newAssistantName"
                                                            placeholder="Ej. Juan Pérez"
                                                            required
                                                        />
                                                    </x-filament::input.wrapper>
                                                    @error('newAssistantName')
                                                        <span style="font-size: 0.75rem; color: #ef4444;">{{ $message }}</span>
                                                    @enderror
                                                </div>

                                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                    <label style="font-size: 0.78rem; font-weight: 600; opacity: 0.8;">Fecha de Nacimiento <span style="color: #ef4444;">*</span></label>
                                                    <x-filament::input.wrapper :valid="!$errors->has('newAssistantBirthDate')">
                                                        <x-filament::input
                                                            type="date"
                                                            wire:model="newAssistantBirthDate"
                                                            max="{{ date('Y-m-d') }}"
                                                            required
                                                        />
                                                    </x-filament::input.wrapper>
                                                    @error('newAssistantBirthDate')
                                                        <span style="font-size: 0.75rem; color: #ef4444;">{{ $message }}</span>
                                                    @enderror
                                                </div>

                                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                    <label style="font-size: 0.78rem; font-weight: 600; opacity: 0.8;">Teléfono</label>
                                                    <x-filament::input.wrapper :valid="!$errors->has('newAssistantPhone')">
                                                        <x-filament::input
                                                            type="text"
                                                            wire:model="newAssistantPhone"
                                                            placeholder="Ej. 300 123 4567"
                                                        />
                                                    </x-filament::input.wrapper>
                                                    @error('newAssistantPhone')
                                                        <span style="font-size: 0.75rem; color: #ef4444;">{{ $message }}</span>
                                                    @enderror
                                                </div>

                                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                    <label style="font-size: 0.78rem; font-weight: 600; opacity: 0.8;">Correo Electrónico</label>
                                                    <x-filament::input.wrapper :valid="!$errors->has('newAssistantEmail')">
                                                        <x-filament::input
                                                            type="email"
                                                            wire:model="newAssistantEmail"
                                                            placeholder="ejemplo@correo.com"
                                                        />
                                                    </x-filament::input.wrapper>
                                                    @error('newAssistantEmail')
                                                        <span style="font-size: 0.75rem; color: #ef4444;">{{ $message }}</span>
                                                    @enderror
                                                </div>

                                                <div class="attendance-actions-row" style="margin-top: 0.4rem;">
                                                    <x-filament::button
                                                        type="submit"
                                                        color="success"
                                                        icon="heroicon-o-check"
                                                        size="lg"
                                                        style="width: 100%; justify-content: center;"
                                                    >
                                                        Registrar y Asistir
                                                    </x-filament::button>
                                                    <x-filament::button
                                                        type="button"
                                                        wire:click="cancelSearch"
                                                        color="gray"
                                                        size="lg"
                                                        style="width: 100%; justify-content: center;"
                                                    >
                                                        Cancelar
                                                    </x-filament::button>
                                                </div>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </x-filament::section>
                </div>
            @else
                {{-- TAB 2: SOLO LISTADO DE ASISTENTES YA REGISTRADOS --}}
                <div wire:key="attendance-tab-list-{{ $selectedEventId }}">
                    <x-filament::section>
                        <x-slot name="heading">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                                <span style="font-weight: 800; font-size: 1rem;">Ya Registrados en este Evento</span>
                                <x-filament::badge color="warning" size="sm">
                                    Total: {{ $registeredCount }}
                                </x-filament::badge>
                            </div>
                        </x-slot>

                        <x-slot name="description">
                            Usa este listado únicamente para consultar quiénes ya asistieron o eliminar un registro equivocado.
                        </x-slot>

                        {{ $this->table }}
                    </x-filament::section>
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>
