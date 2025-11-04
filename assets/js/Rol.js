// assets/js/Rol.js
document.addEventListener('DOMContentLoaded', () => {
  const modalEl = document.getElementById('modalCrearRol');
  const formEl  = document.getElementById('formCrearRol');
  if (!modalEl || !formEl) return;

  const hasErrors = modalEl.dataset.hasErrors === '1';

  const clearForm = () => {
    formEl.reset();
    formEl.querySelectorAll('input, textarea').forEach(el => {
      if (!['hidden','submit','button'].includes(el.type)) el.value = '';
    });
    const alert = document.getElementById('alertCrearRol');
    if (alert) alert.remove();
  };

  modalEl.addEventListener('show.bs.modal', () => { if (!hasErrors) clearForm(); });
  modalEl.addEventListener('hidden.bs.modal', clearForm);

  if (hasErrors) {
    // Abrir modal si el servidor reportó errores de validación
    new bootstrap.Modal(modalEl).show();
  }
});