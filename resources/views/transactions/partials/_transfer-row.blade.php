{{--
    Fila de una transferencia dentro de la lista de transacciones.
    No tiene categoría, método de pago ni "histórica": esas celdas van con "—" y en móvil se ocultan.
--}}
@php $amountLabel = '$' . number_format($transfer->amount, 2) . ' MXN'; @endphp
<div class="gf-table-row gf-transfer-row" id="transfer-{{ $transfer->id }}">
    {{-- Fecha corta a la izquierda: solo en móvil --}}
    <div class="gf-row-day" aria-hidden="true">
        <strong>{{ $transfer->date->day }}</strong>
        <span>{{ $transfer->date_month_short }}</span>
    </div>

    {{-- Fecha --}}
    <div class="gf-date-cell gf-row-detail" data-label="Fecha" title="{{ $transfer->date->format('Y-m-d') }}">
        <strong>{{ $transfer->date_label }}</strong>
        <span>{{ $transfer->date_hint }}</span>
    </div>

    {{-- Tipo --}}
    <div class="gf-row-detail" data-label="Tipo">
        <span class="gf-pill gf-pill-sm gf-pill-primary">Transferencia</span>
    </div>

    {{-- Monto sin signo: no es ingreso ni gasto, solo mueve dinero entre cuentas --}}
    <span class="gf-cell-amount gf-row-amount">{{ $amountLabel }}</span>

    {{-- Cuenta origen arriba y destino abajo --}}
    <div class="gf-transfer-accounts gf-row-title">
        <span class="gf-cell-text gf-cell-strong" title="{{ $transfer->fromAccount?->name }}">{{ $transfer->fromAccount?->name }}</span>
        <span class="gf-cell-text gf-transfer-to" title="{{ $transfer->toAccount?->name }}">→ {{ $transfer->toAccount?->name }}</span>
    </div>

    <span class="gf-cell-muted gf-transfer-empty">—</span>
    <span class="gf-cell-muted gf-transfer-empty">—</span>
    <span class="gf-cell-muted gf-transfer-empty">—</span>

    {{-- Descripción (en móvil se oculta si está vacía) --}}
    <span class="gf-cell-text gf-cell-muted gf-row-detail gf-row-desc {{ $transfer->description ? '' : 'is-empty' }}" data-label="Descripción" title="{{ $transfer->description }}">{{ $transfer->description ?: '—' }}</span>

    {{-- Botón ">" para desplegar el detalle: solo en móvil --}}
    <button type="button" class="gf-row-toggle" aria-expanded="false"
        aria-controls="transfer-{{ $transfer->id }}" aria-label="Ver detalles">
        <i class="bi bi-chevron-right"></i>
    </button>

    @include('transfers.partials._row-actions')
</div>
