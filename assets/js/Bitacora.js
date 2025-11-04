// assets/js/Bitacora.js
(function () {
  const byId = (id) => document.getElementById(id);
  const bySel = (sel, ctx=document) => ctx.querySelector(sel);

  function pickInput(id, name) {
    return byId(id) || bySel(`[name="${name}"]`);
  }

  const els = {
    tabla:    byId('tablaBitacora'),
    tbody:    bySel('#tablaBitacora tbody'),
    fDesde:   pickInput('f_desde', 'desde'),
    fHasta:   pickInput('f_hasta', 'hasta'),
    fUsuario: pickInput('f_usuario', 'idUsuario'),
    fModulo:  pickInput('f_modulo', 'modulo'),
    fAccion:  pickInput('f_accion', 'accion'),
    fQ:       pickInput('f_q', 'q'),
    btnFiltrar: byId('btnFiltrar'),
    btnLimpiar: byId('btnLimpiar'),
    form:     byId('formFiltros') || bySel('form[data-form="bitacora"]') || bySel('form')
  };

  // NO seteamos fechas por defecto: si el usuario quiere acotar, que lo haga
  function esc(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

  function prettyAction(accion, modulo) {
    const a = String(accion || '').toUpperCase();
    const mod = String(modulo || '').toLowerCase();
    let texto = '', cls = 'dot-other';
    switch (a) {
      case 'CREATE': case 'INSERT': case 'ALTA': case 'REGISTRO': case 'CREAR':
        texto = 'Creó'; cls = 'dot-create'; break;
      case 'UPDATE': case 'EDIT': case 'MODIFY': case 'ACTUALIZO': case 'ACTUALIZAR':
        texto = 'Actualizó'; cls = 'dot-update'; break;
      case 'DELETE': case 'BAJA': case 'REMOVE': case 'ELIMINAR':
        texto = 'Eliminó'; cls = 'dot-delete'; break;
      case 'LOGIN': case 'ACCESS': case 'ACCESO': case 'SIGNIN':
        texto = 'Inició sesión'; cls = 'dot-access'; break;
      case 'LOGOUT': case 'SALIR':
        texto = 'Cerró sesión'; cls = 'dot-access'; break;
      default:
        texto = a || 'Acción'; cls = 'dot-other';
    }
    if (mod && (texto === 'Creó' || texto === 'Actualizó' || texto === 'Eliminó')) {
      const modNice = mod.charAt(0).toUpperCase() + mod.slice(1);
      texto = `${texto} ${modNice}`;
    }
    return `<span class="act-label"><span class="act-dot ${cls}"></span>${esc(texto)}</span>`;
  }

  function fmtFecha(s) {
    if (!s) return '';
    const d = /^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}$/.test(s) ? new Date(s.replace(' ', 'T')) : new Date(s);
    if (isNaN(d)) return esc(s);
    const pad = n => String(n).padStart(2,'0');
    return `${pad(d.getDate())}/${pad(d.getMonth()+1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
  }

  function getVal(el){ return (el && el.value!=null) ? String(el.value).trim() : ''; }

  function getParams() {
    const idUsu = getVal(els.fUsuario);
    return {
      q:         getVal(els.fQ),
      modulo:    getVal(els.fModulo),
      accion:    getVal(els.fAccion),
      idUsuario: idUsu,
      usuario:   idUsu,
      desde:     getVal(els.fDesde),
      hasta:     getVal(els.fHasta),
    };
  }

  function setLoading(text) {
    els.tbody.innerHTML = `
      <tr>
        <td colspan="6" class="text-center py-4">
          <div class="spinner-border spinner-border-sm me-2" role="status"></div>
          ${text || 'Cargando…'}
        </td>
      </tr>`;
  }

  function buildRow(r) {
    const nombre = `${r.usuNombre ?? ''} ${r.usuApellido ?? ''}`.trim();
    return `
      <tr>
        <td class="text-muted">${esc(r.idBitacora)}</td>
        <td>${esc(nombre)}</td>
        <td>${prettyAction(r.accion, r.modulo)}</td>
        <td><span class="chip">${esc(r.modulo ?? '')}</span></td>
        <td><div class="desc-wrap" title="${esc(r.descripcion ?? '')}">${esc(r.descripcion ?? '')}</div></td>
        <td>${fmtFecha(r.fechaAccion)}</td>
      </tr>
    `;
  }

  async function loadCatalogs() {
    try {
      const resp = await fetch('index.php?controller=bitacora&action=catalogs', { headers: { 'Accept': 'application/json' } });
      if (resp.status === 401 || resp.status === 403) { window.location.href = 'login.php'; return; }
      if (!resp.ok) throw new Error('HTTP ' + resp.status);
      const data = await resp.json();
      const opt = (v, t=v) => `<option value="${esc(v)}">${esc(t)}</option>`;
      if (els.fUsuario && Array.isArray(data.usuarios)) {
        els.fUsuario.innerHTML = `<option value="">Todos</option>` + data.usuarios.map(u => opt(u.idUsuario, u.nombre)).join('');
      }
      if (els.fModulo && Array.isArray(data.modulos)) {
        els.fModulo.innerHTML = `<option value="">Todos</option>` + data.modulos.map(m => opt(m, m)).join('');
      }
      if (els.fAccion && Array.isArray(data.acciones)) {
        els.fAccion.innerHTML = `<option value="">Todas</option>` + data.acciones.map(a => opt(a, a)).join('');
      }
    } catch (e) {
      console.error('[Bitacora] Catálogos:', e);
    }
  }

  async function loadRows() {
    try {
      setLoading('Cargando…');
      const p = new URLSearchParams(getParams());
      const url = `index.php?controller=bitacora&action=search&${p.toString()}`;
      const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
      if (resp.status === 401 || resp.status === 403) { window.location.href = 'login.php'; return; }
      if (!resp.ok) throw new Error('HTTP ' + resp.status);
      const data = await resp.json();
      const rows = Array.isArray(data.rows) ? data.rows : [];
      if (!rows.length) {
        els.tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">Sin resultados.</td></tr>`;
        return;
      }
      els.tbody.innerHTML = rows.map(buildRow).join('');
    } catch (e) {
      console.error('[Bitacora] Error:', e);
      els.tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">Ocurrió un error al cargar la bitácora.</td></tr>`;
    }
  }

  function bindEvents() {
    els.btnFiltrar && els.btnFiltrar.addEventListener('click', loadRows);
    els.btnLimpiar && els.btnLimpiar.addEventListener('click', () => {
      if (els.form) els.form.reset();
      // dejamos fechas vacías para traer todo
      loadRows();
    });

    els.fQ && els.fQ.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); loadRows(); }
    });

    if (els.form) {
      els.form.addEventListener('change', (e) => {
        const t = e.target; if (!t) return;
        const n = (t.name || t.id || '').toLowerCase();
        if (['idusuario','usuario','modulo','accion','desde','hasta','q'].includes(n)) loadRows();
      });
    } else {
      [els.fDesde, els.fHasta, els.fUsuario, els.fModulo, els.fAccion].forEach(el => el && el.addEventListener('change', loadRows));
    }
  }

  function init() {
    if (!els.tabla || !els.tbody) return;
    bindEvents();
    loadCatalogs().then(loadRows);
  }

  document.addEventListener('DOMContentLoaded', init);
})();
