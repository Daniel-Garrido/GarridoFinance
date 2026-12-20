{{--
    Modales de transferencia, compartidos por las vistas de transferencias y transacciones.
    Los conecta initTransferModals() (public/js/transfer-form.js).
    $reopen:   'create_transfer' | 'edit_transfer' si el formulario volvió con errores
    $accounts: cuentas del usuario
--}}
@php $editId = old('_transfer_id'); @endphp

{{-- Modal: crear transferencia --}}
<div class="modal fade gf-modal" id="createTransferModal" tabindex="-1" aria-labelledby="createTransferModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <span class="gf-icon gf-tone-primary"><i class="bi bi-arrow-left-right"></i></span>
                <h5 class="modal-title" id="createTransferModalLabel">Crear una transferencia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('transfers.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_form" value="create_transfer">

                <div class="modal-body">
                    @include('transfers.partials._form-fields', [
                        'prefix' => 'create_transfer',
                        'showErrors' => $reopen === 'create_transfer',
                        'onlyActive' => true,
                        'values' => ['date' => now()->toDateString()],
                    ])
                </div>

                <div class="modal-footer">
                    <button type="button" class="gf-btn gf-btn-ghost" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="gf-btn gf-btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar transferencia
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: editar transferencia (uno solo, se llena con los datos del botón) --}}
<div class="modal fade gf-modal" id="editTransferModal" tabindex="-1" aria-labelledby="editTransferModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <span class="gf-icon gf-tone-primary"><i class="bi bi-pencil"></i></span>
                <h5 class="modal-title" id="editTransferModalLabel">Editar transferencia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="editTransferForm" method="POST"
                action="{{ $reopen === 'edit_transfer' && $editId ? route('transfers.update', $editId) : '' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="edit_transfer">
                <input type="hidden" name="_transfer_id" id="edit_transfer_id"
                    value="{{ $reopen === 'edit_transfer' ? $editId : '' }}">

                <div class="modal-body">
                    @include('transfers.partials._form-fields', [
                        'prefix' => 'edit_transfer',
                        'showErrors' => $reopen === 'edit_transfer',
                        'onlyActive' => false,
                        'values' => [],
                    ])
                </div>

                <div class="modal-footer">
                    <button type="button" class="gf-btn gf-btn-ghost" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="gf-btn gf-btn-primary">
                        <i class="bi bi-check-lg"></i> Actualizar transferencia
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: confirmar eliminación --}}
<div class="modal fade gf-modal" id="deleteTransferModal" tabindex="-1" aria-labelledby="deleteTransferModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body gf-confirm">
                <span class="gf-icon gf-tone-expense"><i class="bi bi-trash3"></i></span>
                <h3 id="deleteTransferModalLabel">¿Eliminar esta transferencia?</h3>
                <p>Vas a eliminar <strong id="deleteTransferSummary"></strong>.</p>
                <p>El saldo de ambas cuentas se recalculará. Esta acción no se puede deshacer.</p>
            </div>

            <div class="modal-footer justify-content-center">
                <button type="button" class="gf-btn gf-btn-ghost" data-bs-dismiss="modal">Cancelar</button>
                <form id="deleteTransferForm" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="gf-btn gf-btn-danger">
                        <i class="bi bi-trash3"></i> Sí, eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
