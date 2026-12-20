@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/transfers.css') }}?v={{ filemtime(public_path('css/transfers.css')) }}">
@endpush

@section('content')
    @php
        $hasFilters = request()->filled('period') || $search !== '';

        // Si falló una validación, se vuelve a abrir el modal que la envió
        $reopen = $errors->any() ? old('_form') : null;
    @endphp

    <div class="gf-page">

        {{-- Encabezado --}}
        <header class="gf-header">
            <div>
                <h1>Lista de transferencias</h1>
                <p>Administra tus transferencias registradas en GarridoFinance</p>
            </div>
            <button type="button" class="gf-btn gf-btn-primary gf-transfers-create" data-bs-toggle="modal"
                data-bs-target="#createTransferModal">
                <i class="bi bi-plus-circle"></i> Crear una transferencia
            </button>
        </header>

        {{-- Alerta de éxito --}}
        @if (session('success'))
            <div class="gf-alert alert alert-dismissible fade show mb-0" role="alert">
                <i class="bi bi-check-circle"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        {{-- Filtros --}}
        <form method="GET" action="{{ route('transfers.index') }}" id="filterForm" class="gf-filter gf-filter-compact gf-card">
            <x-period-filter />

            <div class="gf-filter-actions">
                <button type="submit" class="gf-btn gf-btn-primary">
                    <i class="bi bi-funnel"></i><span class="gf-btn-label">Filtrar</span>
                </button>
                <a href="{{ route('transfers.index') }}" class="gf-btn gf-btn-icon" title="Limpiar filtros"
                    aria-label="Limpiar filtros">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>

        {{-- Tabla de transferencias --}}
        <section class="gf-panel">
            <div class="gf-panel-head">
                <div class="gf-panel-title">
                    <span class="gf-icon gf-tone-primary"><i class="bi bi-arrow-left-right"></i></span>
                    <div>
                        <h2>Transferencias registradas</h2>
                        <p>{{ $transfers->total() }} {{ $transfers->total() === 1 ? 'transferencia encontrada' : 'transferencias encontradas' }}</p>
                    </div>
                </div>

                {{-- El buscador pertenece al formulario de filtros: se envía junto con el periodo --}}
                <label class="gf-search gf-search-wide">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" form="filterForm" value="{{ $search }}"
                        placeholder="Buscar por cuenta o descripción" aria-label="Buscar por cuenta o descripción">
                </label>
            </div>

            <div class="gf-table gf-table-compact gf-table-collapsible gf-transfers-table">
                <div class="gf-table-head">
                    <span>Fecha</span>
                    <span>Monto</span>
                    <span>Cuenta origen</span>
                    <span>Cuenta destino</span>
                    <span>Descripción</span>
                    <span class="gf-cell-end">Opciones</span>
                </div>

                @forelse ($transfers as $transfer)
                    @php $amountLabel = '$' . number_format($transfer->amount, 2) . ' MXN'; @endphp
                    {{-- En móvil la fila se contrae (.gf-table-collapsible): fecha corta, origen, "→ destino" y monto;
                         el botón ">" despliega el resto. data-label es la etiqueta del detalle desplegado. --}}
                    <div class="gf-table-row" id="transfer-{{ $transfer->id }}">
                        {{-- Fecha corta a la izquierda: solo en móvil ("10" / "NOV") --}}
                        <div class="gf-row-day" aria-hidden="true">
                            <strong>{{ $transfer->date->day }}</strong>
                            <span>{{ $transfer->date_month_short }}</span>
                        </div>

                        {{-- Fecha --}}
                        <div class="gf-date-cell gf-row-detail" data-label="Fecha" title="{{ $transfer->date->format('Y-m-d') }}">
                            <strong>{{ $transfer->date_label }}</strong>
                            <span>{{ $transfer->date_hint }}</span>
                        </div>

                        {{-- Monto (en móvil siempre visible, debajo del ">") --}}
                        <span class="gf-cell-amount gf-row-amount">{{ $amountLabel }}</span>

                        {{-- Cuenta origen (sale el dinero) --}}
                        <div class="gf-cell-account gf-cell-from gf-row-title">
                            <span class="gf-icon gf-tone-expense"><i class="bi bi-arrow-down"></i></span>
                            <span class="gf-cell-text gf-cell-strong" title="{{ $transfer->fromAccount?->name }}">{{ $transfer->fromAccount?->name }}</span>
                        </div>

                        {{-- Cuenta destino (entra el dinero) --}}
                        <div class="gf-cell-account gf-cell-to gf-row-subtitle">
                            <span class="gf-icon gf-tone-income"><i class="bi bi-arrow-up"></i></span>
                            <span class="gf-cell-text gf-cell-strong" title="{{ $transfer->toAccount?->name }}">{{ $transfer->toAccount?->name }}</span>
                        </div>

                        {{-- Descripción (en móvil se oculta si está vacía) --}}
                        <span class="gf-cell-text gf-cell-muted gf-row-detail gf-row-desc {{ $transfer->description ? '' : 'is-empty' }}" data-label="Descripción" title="{{ $transfer->description }}">{{ $transfer->description ?: '—' }}</span>

                        {{-- Botón ">" para desplegar el detalle: solo en móvil --}}
                        <button type="button" class="gf-row-toggle" aria-expanded="false"
                            aria-controls="transfer-{{ $transfer->id }}" aria-label="Ver detalles">
                            <i class="bi bi-chevron-right"></i>
                        </button>

                        @include('transfers.partials._row-actions')
                    </div>
                @empty
                    <div class="gf-table-empty">
                        @if ($hasFilters)
                            <h3>Sin transferencias</h3>
                            <p>Ajusta el periodo o la búsqueda.</p>
                        @else
                            <h3>No hay transferencias registradas</h3>
                            <p>Agrega tu primera transferencia para comenzar.</p>
                            <button type="button" class="gf-btn gf-btn-primary" data-bs-toggle="modal"
                                data-bs-target="#createTransferModal">
                                <i class="bi bi-plus-circle"></i> Crear una transferencia
                            </button>
                        @endif
                    </div>
                @endforelse
            </div>

            <x-pagination :paginator="$transfers" label="transferencias" />
        </section>

    </div>

    {{-- Modales: crear, editar y eliminar --}}
    @include('transfers.partials._modals')
@endsection

@push('scripts')
    <script src="{{ asset('js/filters.js') }}?v={{ filemtime(public_path('js/filters.js')) }}"></script>
    <script src="{{ asset('js/transfer-form.js') }}?v={{ filemtime(public_path('js/transfer-form.js')) }}"></script>
    <script src="{{ asset('js/collapsible-rows.js') }}?v={{ filemtime(public_path('js/collapsible-rows.js')) }}"></script>
    <script>
        (function () {
            initTransferModals();

            // Si el servidor devolvió errores, reabre el modal correspondiente
            @if ($reopen === 'create_transfer')
                new bootstrap.Modal(document.getElementById('createTransferModal')).show();
            @elseif ($reopen === 'edit_transfer')
                new bootstrap.Modal(document.getElementById('editTransferModal')).show();
            @endif
        })();
    </script>
@endpush
