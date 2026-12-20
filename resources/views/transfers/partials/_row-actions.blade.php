{{-- Botones de editar y eliminar de una fila. Requiere $transfer y $amountLabel --}}
<div class="gf-row-actions gf-row-detail">
    <button type="button" class="gf-action" title="Editar" aria-label="Editar transferencia"
        data-bs-toggle="modal" data-bs-target="#editTransferModal"
        data-id="{{ $transfer->id }}"
        data-action="{{ route('transfers.update', $transfer) }}"
        data-date="{{ $transfer->date->format('Y-m-d') }}"
        data-amount="{{ $transfer->amount }}"
        data-from="{{ $transfer->from_account_id }}"
        data-to="{{ $transfer->to_account_id }}"
        data-description="{{ $transfer->description }}">
        <i class="bi bi-pencil"></i>
    </button>
    <button type="button" class="gf-action gf-action-danger" title="Eliminar"
        aria-label="Eliminar transferencia"
        data-bs-toggle="modal" data-bs-target="#deleteTransferModal"
        data-action="{{ route('transfers.destroy', $transfer) }}"
        data-summary="{{ 'la transferencia de ' . $amountLabel . ' de ' . ($transfer->fromAccount?->name ?? '—') . ' a ' . ($transfer->toAccount?->name ?? '—') . ' del ' . $transfer->date_label }}">
        <i class="bi bi-trash3"></i>
    </button>
</div>
