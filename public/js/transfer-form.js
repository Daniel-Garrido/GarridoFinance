// Modales de transferencia (transfers/partials/_modals), compartidos por
// las vistas de transferencias y transacciones
function initTransferModals() {
    // Editar: llena el modal con los datos del botón que lo abrió
    document.getElementById('editTransferModal').addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (!button) return; // reabierto tras un error: ya trae los datos enviados

        const d = button.dataset;
        document.getElementById('editTransferForm').setAttribute('action', d.action);
        document.getElementById('edit_transfer_id').value = d.id;
        document.getElementById('edit_transfer_date').value = d.date;
        document.getElementById('edit_transfer_amount').value = d.amount;
        document.getElementById('edit_transfer_from_account_id').value = d.from;
        document.getElementById('edit_transfer_to_account_id').value = d.to;
        document.getElementById('edit_transfer_description').value = d.description;

        // Limpia errores de un intento anterior
        this.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        this.querySelectorAll('.gf-form-error').forEach(el => el.remove());
    });

    // Eliminar: pasa la ruta y el resumen de la transferencia al modal
    document.getElementById('deleteTransferModal').addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        document.getElementById('deleteTransferSummary').textContent = button.dataset.summary;
        document.getElementById('deleteTransferForm').setAttribute('action', button.dataset.action);
    });
}
