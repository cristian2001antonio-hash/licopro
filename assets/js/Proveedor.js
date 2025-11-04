// assets/js/Proveedor.js
console.log('[Proveedor.js] cargado');

// Fallback simple si por alguna razón no se cargó SweetAlert2
const Pop = (title, text = '', icon = 'info') => {
  if (window.Swal && Swal.fire) Swal.fire({ title, text, icon });
  else alert(`${title}${text ? '\n\n' + text : ''}`);
};

document.addEventListener('DOMContentLoaded', () => {
  /* ========== Máscara teléfono 0000-0000 ========== */
  const maskPhone = (el) => {
    if (!el) return;
    let v = (el.value || '').replace(/[^0-9]/g, '');
    v = v.slice(0, 8);
    if (v.length > 4) v = v.slice(0, 4) + '-' + v.slice(4);
    el.value = v;
  };
  document.querySelectorAll('.phone-mask').forEach(inp => {
    inp.addEventListener('input', () => maskPhone(inp));
    inp.addEventListener('blur', () => maskPhone(inp));
  });

  /* ========== Modal Editar: cargar datos al abrir ========== */
  const editModal = document.getElementById('modalEditarProv');
  if (editModal) {
    editModal.addEventListener('show.bs.modal', (ev) => {
      const btn = ev.relatedTarget;
      if (!btn) return;
      const id         = btn.getAttribute('data-id') || '';
      const nombre     = btn.getAttribute('data-nombre') || '';
      const telefono   = btn.getAttribute('data-telefono') || '';
      const correo     = btn.getAttribute('data-correo') || '';
      const direccion  = btn.getAttribute('data-direccion') || '';

      const inId   = document.getElementById('edit_idProveedor');
      const inNom  = document.getElementById('edit_nombre');
      const inTel  = document.getElementById('edit_telefono');
      const inCor  = document.getElementById('edit_correo');
      const inDir  = document.getElementById('edit_direccion');

      if (inId)  inId.value  = id;
      if (inNom) inNom.value = nombre;
      if (inTel) inTel.value = telefono;
      if (inCor) inCor.value = correo;
      if (inDir) inDir.value = direccion;

      if (inTel) maskPhone(inTel);
    });
  }

  /* ========== Modal Crear: limpiar campos/errores + máscara ========== */
  const crearModal = document.getElementById('modalCrearProv');
  const formCrear  = document.getElementById('formCrearProv');

  const clearCrearFields = () => {
    if (!formCrear) return;
    // Reset valores
    formCrear.reset();
    formCrear.querySelectorAll('input[type="text"], input[type="email"], textarea')
      .forEach(el => { el.value = ''; });

    // Quitar estilos de error y mensajes por campo
    formCrear.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    formCrear.querySelectorAll('.invalid-feedback').forEach(el => el.remove());

    // Reaplicar máscara al teléfono
    const tel = formCrear.querySelector('.phone-mask');
    if (tel) { tel.value = ''; maskPhone(tel); }
  };

  if (crearModal) {
    crearModal.addEventListener('show.bs.modal', () => {
      const hasErrors = crearModal.dataset.hasErrors === '1';
      if (!hasErrors) clearCrearFields();
    });

    crearModal.addEventListener('hidden.bs.modal', () => {
      clearCrearFields();
      crearModal.setAttribute('data-has-errors', '0');
    });

    // Si el servidor reportó errores, abrir auto (señal desde pages/Proveedor.php)
    if (crearModal.dataset.hasErrors === '1') {
      // Bootstrap modal API
      const modal = bootstrap.Modal.getOrCreateInstance(crearModal);
      modal.show();
    }

    crearModal.addEventListener('shown.bs.modal', () => {
      const tel = crearModal.querySelector('.phone-mask');
      if (tel) maskPhone(tel);
    });
  }

  /* ========== Helpers para Estado/Acciones ========== */
  const table = document.getElementById('datatablesSimple');

  // Localizar la celda "Estado" (usa .td-estado o la 6a col)
  const getEstadoCell = (rowEl) => {
    const td = rowEl.querySelector('.td-estado');
    if (td) return td;
    return rowEl && rowEl.cells ? rowEl.cells[5] : null;
  };

  const setButtonIconAndColor = (btn, activo) => {
    if (!btn) return;
    btn.classList.add('px-2', 'py-1');
    if (activo) {
      btn.classList.remove('btn-success');
      btn.classList.add('btn-danger');
      btn.title = 'Desactivar';
    } else {
      btn.classList.remove('btn-danger');
      btn.classList.add('btn-success');
      btn.title = 'Activar';
    }
    const icon = btn.querySelector('i') || document.createElement('i');
    icon.className = `fas ${activo ? 'fa-user-slash' : 'fa-user-check'}`;
    if (!btn.contains(icon)) btn.appendChild(icon);
  };

  const updateEstadoDot = (row, activo) => {
    const tdEstado = getEstadoCell(row);
    if (!tdEstado) return;
    const dot = tdEstado.querySelector('.estado-dot');
    if (dot) {
      dot.classList.toggle('activo',   activo);
      dot.classList.toggle('inactivo', !activo);
      dot.setAttribute('title', activo ? 'Activo' : 'Inactivo');
      return;
    }
    // Fallback: crear dot si no existiera
    const wrap = tdEstado.querySelector('.estado-cell') || tdEstado;
    const span = document.createElement('span');
    span.className = `estado-dot ${activo ? 'activo' : 'inactivo'}`;
    span.title = activo ? 'Activo' : 'Inactivo';
    wrap.appendChild(span);
  };

  const setEditButtonAppearance = (editBtn, activo) => {
    if (!editBtn) return;
    editBtn.classList.add('px-2', 'py-1');
    if (activo) {
      editBtn.classList.remove('btn-secondary');
      editBtn.classList.add('btn-warning');
      editBtn.title = 'Editar';
      editBtn.dataset.active = '1';
      editBtn.setAttribute('data-bs-toggle', 'modal');
      editBtn.setAttribute('data-bs-target', '#modalEditarProv');
    } else {
      editBtn.classList.remove('btn-warning');
      editBtn.classList.add('btn-secondary');
      editBtn.title = 'Solo se puede editar si el Proveedor está Activo';
      editBtn.dataset.active = '0';
      editBtn.removeAttribute('data-bs-toggle');
      editBtn.removeAttribute('data-bs-target');
    }
  };

  /* ========== Bloquear apertura de Editar si está Inactivo ========== */
  if (table) {
    table.addEventListener('click', (e) => {
      const editBtn = e.target.closest('.btn-edit');
      if (!editBtn) return;

      if (editBtn.dataset.active === '0') {
        e.preventDefault();
        e.stopPropagation();
        Pop('No disponible', 'Solo se puede editar si el Proveedor está Activo', 'info');
      }
    });
  }

  /* ========== Toggle estado (AJAX) con SweetAlert2 ========== */
  if (table) {
    table.addEventListener('click', async (e) => {
      const btn = e.target.closest('.btn-toggle-estado');
      if (!btn) return;

      const id = btn.getAttribute('data-id');
      if (!id) return;

      const row = btn.closest('tr');
      const tdEstado = getEstadoCell(row);

      // Determinar estado actual
      let estabaActivo = false;
      const dot = tdEstado ? tdEstado.querySelector('.estado-dot') : null;
      if (dot) estabaActivo = dot.classList.contains('activo');
      else estabaActivo = btn.classList.contains('btn-danger'); // btn-danger = estaba Activo (desactivar)

      const pregunta = estabaActivo
        ? '¿Seguro que quiere Dar de Baja al Proveedor?'
        : '¿Seguro que quiere Activar al Proveedor?';
      const msgFinal = estabaActivo
        ? 'El Proveedor se ha dado de Baja'
        : 'El Proveedor está Activo';

      let ok = { isConfirmed: true };
      if (window.Swal && Swal.fire) {
        ok = await Swal.fire({
          title: 'Confirmación',
          text: pregunta,
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: 'Sí',
          cancelButtonText: 'No',
          reverseButtons: true
        });
      } else {
        // Fallback confirm nativo
        ok.isConfirmed = confirm(pregunta);
      }

      if (!ok.isConfirmed) return;

      btn.disabled = true;
      try {
        const resp = await fetch(`index.php?controller=proveedor&action=toggle&id=${encodeURIComponent(id)}`, {
          method: 'POST'
        });
        const data = await resp.json();

        if (!data || !data.success) {
          Pop('Error', (data && data.message) ? data.message : 'No se pudo actualizar', 'error');
          return;
        }

        const nuevo = (data.estado || '').trim();
        const ahoraActivo = (nuevo.toLowerCase() === 'activo');

        // Actualizar UI
        setButtonIconAndColor(btn, ahoraActivo);
        updateEstadoDot(row, ahoraActivo);

        // Ajustar botón Editar según estado
        const editBtn = row.querySelector('.btn-edit');
        setEditButtonAppearance(editBtn, ahoraActivo);

        if (window.Swal && Swal.fire) {
          Swal.fire({
            title: 'Éxito',
            text: msgFinal,
            icon: 'success',
            timer: 1800,
            showConfirmButton: false
          });
        } else {
          alert(msgFinal);
        }
      } catch (err) {
        Pop('Error', 'Error en la petición: ' + err, 'error');
      } finally {
        btn.disabled = false;
      }
    });
  }
});

// ====== Limpiar errores de modales al cerrar ======
document.addEventListener("DOMContentLoaded", function(){
  const crearModal = document.getElementById("modalCrearProv");
  const editModal  = document.getElementById("modalEditarProv");

  // Helper: limpiar errores (clases y mensajes)
  function clearFieldErrors(modalEl){
    if (!modalEl) return;
    modalEl.querySelectorAll(".is-invalid").forEach(el => el.classList.remove("is-invalid"));
    modalEl.querySelectorAll(".invalid-feedback").forEach(el => el.remove());
  }

  // Crear
  if (crearModal) {
    crearModal.addEventListener("hidden.bs.modal", function(){
      clearFieldErrors(crearModal);
      crearModal.setAttribute("data-has-errors", "0");
    });
  }

  // Editar
  if (editModal) {
    editModal.addEventListener("hidden.bs.modal", function(){
      clearFieldErrors(editModal);
      editModal.setAttribute("data-open", "0");
    });

    // Auto-abrir si viene con errores
    if (editModal.dataset.open === "1") {
      const m = bootstrap.Modal.getOrCreateInstance(editModal);
      m.show();
    }
  }
});