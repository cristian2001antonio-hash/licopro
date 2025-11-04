// assets/js/Usuario.js
'use strict';
console.log('[Usuario.js] cargado');

/* ===== Helper de Toast (SweetAlert2) ===== */
const Toast = (title, icon = 'info') => {
  if (window.Swal && typeof Swal.fire === 'function') {
    Swal.fire({
      icon,
      title,
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3500,
      timerProgressBar: true
    });
  } else {
    alert(title);
  }
};

/* ===== Helper de MODAL (SweetAlert2 grande centrado) ===== */
const Modal = (title, text = '', icon = 'info') => {
  const run = () => {
    if (window.Swal && typeof Swal.fire === 'function') {
      Swal.fire({ icon, title, text, confirmButtonText: 'OK' });
    } else {
      alert(`${title}${text ? '\n\n' + text : ''}`);
    }
  };
  if (!(window.Swal && typeof Swal.fire === 'function')) {
    const s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
    s.onload = run;
    s.onerror = run;
    document.head.appendChild(s);
  } else run();
};

document.addEventListener('DOMContentLoaded', () => {

  /* ======= Estilos mínimos para el feedback de contraseña ======= */
  (function injectPwdStyles(){
    if (document.getElementById('pwd-feedback-style')) return;
    const css = `
      .password-feedback{display:none;margin-top:.25rem}
      .password-feedback ul{margin:0;padding-left:1.25rem}
      .password-feedback li{list-style:disc;line-height:1.2}
      .pwd-bad{color:#dc3545}
      .pwd-ok{color:#198754}
    `;
    const st = document.createElement('style');
    st.id = 'pwd-feedback-style';
    st.textContent = css;
    document.head.appendChild(st);
  })();

  /* ======= Máscaras ======= */
  const maskPhone = (el) => {
    if (!el) return;
    let v = (el.value || '').replace(/[^0-9]/g, '');
    v = v.slice(0, 8);
    if (v.length > 4) v = v.slice(0,4) + '-' + v.slice(4);
    el.value = v;
  };
  const maskDui = (el) => {
    if (!el) return;
    let v = (el.value || '').replace(/[^0-9]/g, '').slice(0,9);
    if (v.length > 8) v = v.slice(0,8) + '-' + v.slice(8);
    el.value = v;
  };
  document.querySelectorAll('.phone-mask').forEach(inp => {
    inp.addEventListener('input', () => maskPhone(inp));
    inp.addEventListener('blur', () => maskPhone(inp));
  });
  document.querySelectorAll('.dui-mask').forEach(inp => {
    inp.addEventListener('input', () => maskDui(inp));
    inp.addEventListener('blur', () => maskDui(inp));
  });

  // Toggle ver contraseña (Crear/Editar)
  document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
      const target = document.querySelector(btn.dataset.target);
      if (!target) return;
      target.type = (target.type === 'password') ? 'text' : 'password';
    });
  });

  /* ======= Validadores y helpers UI ======= */
  const isTelValid = (v) => /^\d{4}-\d{4}$/.test((v || '').trim());
  const isDuiValid = (v) => /^\d{8}-\d$/.test((v || '').trim());
  const isEmail    = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test((v || '').trim());
  const min2       = (v) => (v || '').trim().length >= 2;

  const showError = (input, msg) => {
    if (!input) return;
    input.classList.add('is-invalid');
    let fb = input.nextElementSibling;
    if (!fb || !fb.classList.contains('invalid-feedback')) {
      fb = document.createElement('div');
      fb.className = 'invalid-feedback';
      input.parentNode.appendChild(fb);
    }
    fb.textContent = msg;
  };
  const clearError = (input) => {
    if (!input) return;
    input.classList.remove('is-invalid');
    const fb = input.nextElementSibling;
    if (fb && fb.classList.contains('invalid-feedback')) fb.remove();
  };
  const clearErrors = (form) => {
    if (!form) return;
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
  };

  /* ======= Reglas y feedback de contraseña ======= */
  const passwordRules = {
    length: { regex: /^.{8,}$/,      msg: "Mínimo 8 caracteres" },
    upper:  { regex: /[A-Z]/,        msg: "Al menos una mayúscula" },
    number: { regex: /[0-9]/,        msg: "Al menos un número" },
    symbol: { regex: /[^A-Za-z0-9]/, msg: "Al menos un símbolo" }
  };
  const validatePassword = (pwd) => ({
    length: passwordRules.length.regex.test(pwd || ''),
    upper:  passwordRules.upper.regex.test(pwd || ''),
    number: passwordRules.number.regex.test(pwd || ''),
    symbol: passwordRules.symbol.regex.test(pwd || '')
  });

  const attachPasswordFeedback = (inputSelector, feedbackId) => {
    const input = document.querySelector(inputSelector);
    if (!input) return;

    const wrapper =
      input.closest('.mb-3') ||
      input.closest('.form-group') ||
      input.parentElement;

    let feedback = document.getElementById(feedbackId);
    if (!feedback) {
      feedback = document.createElement('div');
      feedback.id = feedbackId;
      feedback.className = 'password-feedback';
      wrapper.insertAdjacentElement('afterend', feedback);
    }

    const render = () => {
      const res  = validatePassword(input.value);
      const item = (ok, text) => `<li class="${ok ? 'pwd-ok' : 'pwd-bad'}">${text}</li>`;
      feedback.innerHTML =
        `<ul class="mb-0">
          ${item(res.length, passwordRules.length.msg)}
          ${item(res.upper,  passwordRules.upper.msg)}
          ${item(res.number, passwordRules.number.msg)}
          ${item(res.symbol, passwordRules.symbol.msg)}
        </ul>`;
    };
    const show = () => { feedback.style.display = 'block'; };
    const hide = () => { feedback.style.display = 'none'; };

    input.addEventListener('focus', () => { render(); show(); });
    input.addEventListener('input', () => { render(); if (input.value.length) show(); else hide(); });
    input.addEventListener('blur',  () => { if (!input.value.length) hide(); });

    hide();
  };

  attachPasswordFeedback('#crear_pass', 'crearPassFeedback');
  attachPasswordFeedback('#edit_pass',  'editPassFeedback');

  /* ======= Normalizador de fecha para <input type="date"> ======= */
  const toISODate = (str) => {
    if (!str) return '';
    if (/^\d{4}-\d{2}-\d{2}$/.test(str)) return str;
    const m = str.match(/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/);
    if (m) return `${m[3]}-${m[2]}-${m[1]}`;
    return str;
  };

  /* ======= Modales: Editar ======= */
  const editModal  = document.getElementById('modalEditarUsu');
  const formEditar = document.getElementById('formEditarUsu');

  if (editModal) {
    editModal.addEventListener('show.bs.modal', (ev) => {
      const btn = ev.relatedTarget; if (!btn) return;
      clearErrors(formEditar);

      const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
      setVal('edit_idUsuario', btn.getAttribute('data-id'));
      setVal('edit_codigo',   btn.getAttribute('data-codigo'));
      setVal('edit_nombre',   btn.getAttribute('data-nombre'));
      setVal('edit_apellido', btn.getAttribute('data-apellido'));
      setVal('edit_email',    btn.getAttribute('data-email'));
      setVal('edit_telefono', btn.getAttribute('data-telefono'));
      setVal('edit_dui',      btn.getAttribute('data-dui'));
      setVal('edit_direccion',btn.getAttribute('data-direccion'));

      const rawFecha = btn.getAttribute('data-fecha') || '';
      const isoFecha = toISODate(rawFecha);
      setVal('edit_fecha', isoFecha);
      setVal('edit_fechaNacimiento', isoFecha);

      const pass = document.getElementById('edit_pass'); if (pass) pass.value = '';

      const rid = btn.getAttribute('data-idrol');
      const sel = document.getElementById('edit_idRol');
      if (sel && rid) sel.value = String(rid);

      maskPhone(document.getElementById('edit_telefono'));
      maskDui(document.getElementById('edit_dui'));
    });

    if (editModal.dataset.open === '1') {
      const m = bootstrap.Modal.getOrCreateInstance(editModal);
      m.show();
    }

    editModal.addEventListener('hidden.bs.modal', () => {
      clearErrors(formEditar);
      if (formEditar) formEditar.reset();
    });
  }

  /* ======= Modal Crear: limpiar campos/errores ======= */
  const crearModal = document.getElementById('modalCrearUsu');
  const formCrear  = document.getElementById('formCrearUsu');

  const clearCrear = () => {
    if (!formCrear) return;
    formCrear.reset();
    clearErrors(formCrear);
    const tel = formCrear.querySelector('.phone-mask'); if (tel) { tel.value=''; maskPhone(tel); }
    const dui = formCrear.querySelector('.dui-mask');   if (dui) { dui.value=''; maskDui(dui); }
  };

  if (crearModal) {
    crearModal.addEventListener('show.bs.modal', () => {
      const hasErrors = crearModal.dataset.hasErrors === '1';
      if (!hasErrors) clearCrear();
    });
    crearModal.addEventListener('hidden.bs.modal', () => {
      clearCrear();
      crearModal.setAttribute('data-has-errors','0');
    });
    if (crearModal.dataset.hasErrors === '1') {
      const m = bootstrap.Modal.getOrCreateInstance(crearModal);
      m.show();
    }
  }

  /* ======= Validación en vivo ======= */
  function attachLive(form){
    if(!form) return;
    const q=(sel)=>form.querySelector(sel);
    const rules={
      'input[name="nombre"]':{fn:min2,msg:"El nombre debe tener al menos 2 caracteres."},
      'input[name="apellido"]':{fn:min2,msg:"El apellido debe tener al menos 2 caracteres."},
      'select[name="idRol"]':{fn:v=>(v||'')!=='',msg:"Selecciona un rol."},
      'input[name="email"]':{fn:isEmail,msg:"Ingresa un correo válido."},
      'input[name="telefono"]':{fn:isTelValid,msg:"Teléfono en formato 0000-0000."},
      'input[name="dui"]':{fn:isDuiValid,msg:"DUI en formato 00000000-0."},
      'input[name="fechaNacimiento"]':{fn:v=>(v||'').trim()!=='',msg:"La fecha es obligatoria."}
    };
    Object.keys(rules).forEach(sel=>{
      const el=q(sel); if(!el) return;
      const handler=()=>{ if(rules[sel].fn(el.value)) clearError(el); else showError(el,rules[sel].msg); };
      el.addEventListener('input', handler);
      el.addEventListener('blur',  handler);
    });
  }

  /* ======= Validación al enviar (Crear) ======= */
  if (formCrear) {
    formCrear.addEventListener('submit', (e) => {
      clearErrors(formCrear);
      const tel   = formCrear.querySelector('input[name="telefono"]');
      const dui   = formCrear.querySelector('input[name="dui"]');
      const fecha = formCrear.querySelector('input[name="fechaNacimiento"]');
      const pass  = formCrear.querySelector('#crear_pass') || formCrear.querySelector('input[name="contrasena"]');

      let ok = true;

      if (!fecha || !fecha.value) { showError(fecha, 'La fecha de nacimiento es obligatoria.'); ok = false; }
      if (tel && tel.value.trim() !== '' && !isTelValid(tel.value)) { showError(tel, 'El teléfono debe tener el formato 0000-0000.'); ok = false; }
      if (dui && (dui.value.trim() === '' || !isDuiValid(dui.value))) { showError(dui, 'El DUI es obligatorio y debe tener el formato 00000000-0.'); ok = false; }

      if (pass) {
        const res = validatePassword(pass.value);
        if (!res.length || !res.upper || !res.number || !res.symbol) {
          showError(pass, 'La contraseña no cumple con los requisitos.');
          ok = false;
        }
      }

      if (!ok) {
        e.preventDefault();
        if (window.Swal && typeof Swal.fire === 'function') {
          Swal.fire({ icon:'error', title:'Revisa el formulario', text:'Corrige los campos marcados en rojo.' });
        } else {
          alert('Revisa el formulario\n\nCorrige los campos marcados en rojo.');
        }
      }
    });
  }

  /* ======= Validación al enviar (Editar) ======= */
  if (formEditar) {
    formEditar.addEventListener('submit', (e) => {
      clearErrors(formEditar);
      const tel   = formEditar.querySelector('input[name="telefono"]');
      const dui   = formEditar.querySelector('input[name="dui"]');
      const fecha = formEditar.querySelector('input[name="fechaNacimiento"]') || document.getElementById('edit_fecha');
      const pass  = formEditar.querySelector('#edit_pass') || formEditar.querySelector('input[name="contrasena"]');

      let ok = true;

      if (!fecha || !fecha.value) { showError(fecha, 'La fecha de nacimiento es obligatoria.'); ok = false; }
      if (tel && tel.value.trim() !== '' && !isTelValid(tel.value)) { showError(tel, 'El teléfono debe tener el formato 0000-0000.'); ok = false; }
      if (dui && (dui.value.trim() === '' || !isDuiValid(dui.value))) { showError(dui, 'El DUI es obligatorio y debe tener el formato 00000000-0.'); ok = false; }

      // Contraseña en editar: opcional
      if (pass && pass.value.trim() !== '') {
        const res = validatePassword(pass.value);
        if (!res.length || !res.upper || !res.number || !res.symbol) {
          showError(pass, 'La contraseña no cumple con los requisitos.');
          ok = false;
        }
      }

      if (!ok) {
        e.preventDefault();
        if (window.Swal && typeof Swal.fire === 'function') {
          Swal.fire({ icon:'error', title:'Revisa el formulario', text:'Corrige los campos marcados en rojo.' });
        } else {
          alert('Revisa el formulario\n\nCorrige los campos marcados en rojo.');
        }
      }
    });
  }

  /* ======= Helpers tabla ======= */
  const table = document.getElementById('datatablesSimple');
  const getEstadoCell = (row) =>
    row?.querySelector('.td-estado') || (row?.cells ? row.cells[6] : null);

  const setButtonIconAndColor = (btn, activo) => {
    if (!btn) return;
    btn.classList.add('px-2','py-1');
    if (activo) {
      btn.classList.remove('btn-success'); btn.classList.add('btn-danger');
      btn.title='Desactivar';
    } else {
      btn.classList.remove('btn-danger'); btn.classList.add('btn-success');
      btn.title='Activar';
    }
    const icon = btn.querySelector('i') || document.createElement('i');
    icon.className = `fas ${activo ? 'fa-user-slash' : 'fa-user-check'}`;
    if (!btn.contains(icon)) btn.appendChild(icon);
  };

  const updateEstadoDot = (row, activo) => {
    const td = getEstadoCell(row); if (!td) return;
    const dot = td.querySelector('.estado-dot');
    if (dot) {
      dot.classList.toggle('activo', activo);
      dot.classList.toggle('inactivo', !activo);
      dot.title = activo ? 'Activo' : 'Inactivo';
    }
  };

  const setEditButtonAppearance = (editBtn, activo) => {
    if (!editBtn) return;
    editBtn.classList.add('px-2','py-1');
    if (activo) {
      editBtn.classList.remove('btn-secondary'); editBtn.classList.add('btn-warning');
      editBtn.title = 'Editar'; editBtn.dataset.active='1';
      editBtn.setAttribute('data-bs-toggle','modal'); editBtn.setAttribute('data-bs-target','#modalEditarUsu');
    } else {
      editBtn.classList.remove('btn-warning'); editBtn.classList.add('btn-secondary');
      editBtn.title = 'Solo se puede editar si el Usuario está Activo'; editBtn.dataset.active='0';
      editBtn.removeAttribute('data-bs-toggle'); editBtn.removeAttribute('data-bs-target');
    }
  };

  // Bloquear abrir Editar si inactivo → usa MODAL grande (no toast)
  if (table) {
    table.addEventListener('click', (e) => {
      const editBtn = e.target.closest('.btn-edit');
      if (!editBtn) return;
      if (editBtn.dataset.active === '0') {
        e.preventDefault(); e.stopPropagation();
        Modal('No disponible', 'Solo se puede editar si el Usuario está Activo', 'info');
      }
    });
  }

  /* ======= Toggle estado (AJAX) con confirmación + MODAL ======= */
  if (table) {
    table.addEventListener('click', async (e) => {
      const btn = e.target.closest('.btn-toggle-estado'); if (!btn) return;
      const id  = btn.getAttribute('data-id'); if (!id) return;

      const row = btn.closest('tr');
      const tdE = getEstadoCell(row);
      const dot = tdE ? tdE.querySelector('.estado-dot') : null;
      const estabaActivo = dot ? dot.classList.contains('activo') : btn.classList.contains('btn-danger');

      const pregunta = estabaActivo
        ? '¿Seguro que quiere Dar de Baja al Usuario?'
        : '¿Seguro que quiere Activar al Usuario?';
      const msgFinal = estabaActivo
        ? 'El Usuario se ha dado de Baja'
        : 'El Usuario está Activo';

      let ok = { isConfirmed: true };
      if (window.Swal && typeof Swal.fire === 'function') {
        ok = await Swal.fire({
          title:'Confirmación', text:pregunta, icon:'question',
          showCancelButton:true, confirmButtonText:'Sí', cancelButtonText:'No', reverseButtons:true
        });
      } else {
        ok.isConfirmed = confirm(pregunta);
      }
      if (!ok.isConfirmed) return;

      btn.disabled = true;
      try {
        const resp = await fetch(`index.php?controller=usuario&action=toggle&id=${encodeURIComponent(id)}`, { method: 'POST' });

        let data;
        const ct = resp.headers.get('content-type') || '';
        if (ct.includes('application/json')) data = await resp.json();
        else { const text = await resp.text(); throw new Error(`Respuesta no-JSON: ${text}`); }

        if (!data || !data.success) {
          const msg = (data && data.message) ? data.message : 'No se pudo actualizar el estado';
          Modal('Error', msg, 'error'); // <— modal grande
          return;
        }

        const ahoraActivo = (String(data.estado || '').toLowerCase() === 'activo');
        setButtonIconAndColor(btn, ahoraActivo);
        updateEstadoDot(row, ahoraActivo);
        setEditButtonAppearance(row.querySelector('.btn-edit'), ahoraActivo);

        Modal('Éxito', msgFinal, 'success'); // <— modal grande de éxito
      } catch (err) {
        Modal('Error', 'Error en la petición: ' + err.message, 'error'); // <— modal grande error
      } finally {
        btn.disabled = false;
      }
    });
  }

  /* ======= Ver detalle (modal) ======= */
  const detalleModal = document.getElementById('modalDetalleUsu');
  if (detalleModal) {
    detalleModal.addEventListener('show.bs.modal', (ev) => {
      const btn = ev.relatedTarget; if (!btn) return;
      const row = btn.closest('tr');
      const estadoDot = row?.querySelector('.estado-dot');
      const estado = estadoDot?.classList.contains('activo') ? 'Activo' : 'Inactivo';

      const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val ?? ''; };

      setText('det_id',       btn.getAttribute('data-id'));
      setText('det_codigo',   btn.getAttribute('data-codigo'));
      setText('det_rol',      btn.getAttribute('data-rol'));
      setText('det_estado',   estado);

      setText('det_nombre',   btn.getAttribute('data-nombre'));
      setText('det_apellido', btn.getAttribute('data-apellido'));
      setText('det_email',    btn.getAttribute('data-email'));
      setText('det_telefono', btn.getAttribute('data-telefono'));
      setText('det_dui',      btn.getAttribute('data-dui'));
      setText('det_fecha',    btn.getAttribute('data-fecha'));
      setText('det_direccion',btn.getAttribute('data-direccion'));
    });
  }

  /* ======= Límite de fecha: 2007-12-31 (solo mayores de edad) ======= */
  const MAX_DATE = '2007-12-31';
  const crearFecha  = document.getElementById('crear_fechaNacimiento');
  const editarFecha = document.getElementById('edit_fecha') || document.getElementById('edit_fechaNacimiento');

  [crearFecha, editarFecha].forEach(inp => {
    if (!inp) return;
    inp.setAttribute('max', MAX_DATE);
    if (inp.value && inp.value > MAX_DATE) inp.value = MAX_DATE;
    inp.addEventListener('change', () => { if (inp.value > MAX_DATE) inp.value = MAX_DATE; });
  });

  // Validación en vivo para ambos formularios
  (function attachLiveBoth(){
    const f1 = document.getElementById('formCrearUsu');
    const f2 = document.getElementById('formEditarUsu');
    function attachLive(form){
      if(!form) return;
      const q=(sel)=>form.querySelector(sel);
      const rules={
        'input[name="nombre"]':{fn:min2,msg:"El nombre debe tener al menos 2 caracteres."},
        'input[name="apellido"]':{fn:min2,msg:"El apellido debe tener al menos 2 caracteres."},
        'select[name="idRol"]':{fn:v=>(v||'')!=='',msg:"Selecciona un rol."},
        'input[name="email"]':{fn:isEmail,msg:"Ingresa un correo válido."},
        'input[name="telefono"]':{fn:isTelValid,msg:"Teléfono en formato 0000-0000."},
        'input[name="dui"]':{fn:isDuiValid,msg:"DUI en formato 00000000-0."},
        'input[name="fechaNacimiento"]':{fn:v=>(v||'').trim()!=='',msg:"La fecha es obligatoria."}
      };
      Object.keys(rules).forEach(sel=>{
        const el=q(sel); if(!el) return;
        const handler=()=>{ if(rules[sel].fn(el.value)) clearError(el); else showError(el,rules[sel].msg); };
        el.addEventListener('input', handler);
        el.addEventListener('blur',  handler);
      });
    }
    attachLive(f1);
    attachLive(f2);
  })();

});
