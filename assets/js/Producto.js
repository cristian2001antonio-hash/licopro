// assets/js/Producto.js
console.log('[Producto.js] cargado');

(function () {
  const $  = (s, ctx=document) => ctx.querySelector(s);

  // ===== Datos desde PHP =====
  const BOOT = window.PRODUCT_PAGE || {};
  const PROD = Array.isArray(BOOT.PROD) ? BOOT.PROD : [];
  const CFG  = BOOT.CFG || {minStock:5, daysBeforeExpiry:15};
  const SHOULD_OPEN_CREATE = !!BOOT.shouldOpenCreate;
  const SHOULD_OPEN_EDIT   = !!BOOT.shouldOpenEdit;

  // Guardamos el botón que abrió el modal de editar para saber qué fila actualizar
  let LAST_EDIT_BTN = null;

  // ===== Helpers =====
  const Pop = (title, text = '', icon = 'info') =>
    (window.Swal?.fire ? Swal.fire({title, text, icon}) : alert(`${title}${text?'\n\n'+text:''}`));
  const isPlaceholderFV = v => v === '0000-00-00';
  const isRealDate = v => !!v && !isPlaceholderFV(v);
  const money = n => Number(n||0).toFixed(2);

  function venceToCellText(val){
    if (!val) return '-';
    if (isPlaceholderFV(val)) return '00/00/0000';
    const d = new Date(val);
    return Number.isNaN(d.getTime()) ? '-' : d.toLocaleDateString('es-ES');
  }

  // Normaliza para comparaciones (quita acentos y baja a minúsculas)
  function norm(s){
    return (s||'')
      .toString()
      .normalize?.('NFD')
      .replace?.(/\p{Diacritic}/gu, '') // navegadores modernos
      .toLowerCase() || (s||'').toString().toLowerCase();
  }

  // Debounce simple
  function debounce(fn, ms=150){
    let t; return (...args)=>{ clearTimeout(t); t=setTimeout(()=>fn(...args), ms); };
  }

  /* ===========================
     Alarmas: panel + filtros
     =========================== */
  const escapeHtml = s => (s ?? '').toString().replace(/[&<>"']/g, c => (
    {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]
  ));
  let ALERT_FILTER = 'all'; // 'all' | 'stock' | 'expiry'

  function collectAlerts() {
    const today = new Date();
    const res = { stock: [], expiry: [] };

    (PROD || []).forEach(p => {
      if (!p.activo) return;

      // Stock bajo
      const stock = Number(p.stock ?? 0);
      if (Number.isFinite(stock) && stock <= Number(CFG.minStock)) {
        res.stock.push(
          `⚠️ El producto <strong>${escapeHtml(p.nombre)}</strong> tiene stock bajo: ` +
          `<strong>${stock}</strong> (mínimo: ${CFG.minStock}).`
        );
      }

      // Por vencer
      if (isRealDate(p.vence)) {
        const d = new Date(p.vence);
        if (!Number.isNaN(d.getTime())) {
          const diff = Math.ceil((d - today) / 86400000);
          if (diff > 0 && diff <= Number(CFG.daysBeforeExpiry)) {
            res.expiry.push(
              `⏳ <strong>${escapeHtml(p.nombre)}</strong> vence en <strong>${diff} día(s)</strong>.`
            );
          }
        }
      }
    });

    return res;
  }

  function renderAlertsPanel() {
    const cont   = $('#alertasInv'); if (!cont) return;
    const badge  = $('#alarmCount');
    const btn    = $('#btnAlarmas');

    // Recuento
    const counts = collectAlerts();
    const total  = counts.stock.length + counts.expiry.length;

    if (badge) {
      badge.textContent = String(total);
      badge.classList.toggle('bg-danger', total > 0);
      badge.classList.toggle('bg-secondary', total === 0);
    }
    if (!btn || btn.dataset.open !== '1') return; // si está cerrado, solo badge

    // Mensajes según filtro
    const filter = ($('#alarmFilter')?.value || ALERT_FILTER);
    const msgs = filter === 'stock'  ? counts.stock
               : filter === 'expiry' ? counts.expiry
               : counts.stock.concat(counts.expiry);

    let html = '';
    if (total === 0) {
      html = `<div class="alert alert-success m-0">✅ No hay alertas pendientes.</div>`;
    } else if (msgs.length === 0) {
      html = `<div class="alert alert-info m-0">ℹ️ No hay alertas para este filtro.</div>`;
    } else {
      html = msgs.map(m => `<div class="alert alert-warning mb-2">${m}</div>`).join('');
    }
    cont.innerHTML = html;
  }

  function bindAlarmPanel() {
    const btn     = $('#btnAlarmas');
    const panel   = $('#alertasInv');
    const filtros = $('#alarmFilters');
    const select  = $('#alarmFilter');

    if (!btn || !panel) return;

    btn.addEventListener('click', () => {
      const isOpen = btn.dataset.open === '1';
      btn.dataset.open = isOpen ? '0' : '1';

      panel.classList.toggle('d-none', isOpen);
      filtros?.classList.toggle('d-none', isOpen);

      if (!isOpen) renderAlertsPanel(); // al abrir, pinta
    });

    select?.addEventListener('change', () => {
      ALERT_FILTER = select.value;
      renderAlertsPanel();
    });

    // Inicial: solo badge
    renderAlertsPanel();
  }

  // ===== Guardar configuración =====
  function bindConfig() {
    const btn = $('#btnGuardarCfg'); if (!btn) return;
    btn.addEventListener('click', async () => {
      const minStock = Number($('#minStockAlert').value || 0);
      const days     = Number($('#daysBeforeExpiryAlert').value || 0);
      try{
        await fetch('index.php?controller=producto&action=ajustes', {
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded'},
          body:`minStock=${encodeURIComponent(minStock)}&daysBeforeExpiry=${encodeURIComponent(days)}`
        });
        CFG.minStock = minStock; CFG.daysBeforeExpiry = days;
        renderAlertsPanel();
        Swal?.fire({ icon:'success', title:'Configuración guardada', timer:1400, showConfirmButton:false });
      }catch{
        Pop('Error','No se pudo guardar la configuración','error');
      }
    });
  }

  /* ================= DETALLE (modal "Ver") ================= */
  function openDetalleFromButton(btn){
    const set = (id, val) => { const el = $('#'+id); if (el) el.textContent = (val ?? ''); };
    const precio = Number(btn.getAttribute('data-precio') || 0);
    const vence  = btn.getAttribute('data-vence') || '';

    set('det_nombre',    btn.getAttribute('data-nombre')    || '');
    set('det_categoria', btn.getAttribute('data-categoria') || '');
    set('det_precio',    '$' + money(precio));
    set('det_stock',     btn.getAttribute('data-stock')     || '0');
    set('det_vence',     venceToCellText(vence));
    set('det_estado',    btn.getAttribute('data-estado')    || 'Activo');
  }

  function bindDetalle() {
    const modal = $('#modalDetalleProd');
    modal?.addEventListener('show.bs.modal', ev => {
      const btn = ev.relatedTarget;
      if (!btn) return;
      if (btn.classList?.contains('btn-view')) openDetalleFromButton(btn);
    });
    document.addEventListener('click', (e) => {
      const btn = e.target.closest?.('.btn-view'); if (!btn) return;
      openDetalleFromButton(btn);
      const hasToggle = btn.hasAttribute('data-bs-toggle');
      const hasTarget = btn.getAttribute('data-bs-target') === '#modalDetalleProd';
      if ((!hasToggle || !hasTarget) && window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance($('#modalDetalleProd')).show();
      }
    });
  }

  /* ================== EDITAR (modal "Editar") ================== */
  function openEditFromButton(btn){
    const isActive = btn.getAttribute('data-active') === '1';
    if (!isActive) { return Pop('No disponible','Solo se puede editar si el Producto está Activo','info'); }
    LAST_EDIT_BTN = btn;

    const setVal = (id,val)=>{ const el = $('#'+id); if (el) el.value = (val ?? ''); };

    // Globales
    setVal('edit_idProducto',  btn.getAttribute('data-id'));
    setVal('edit_nombre',      btn.getAttribute('data-nombre'));
    setVal('edit_idCategoria', btn.getAttribute('data-idcategoria'));
    setVal('edit_precio',      btn.getAttribute('data-precio'));
    setVal('edit_estado',      btn.getAttribute('data-estado') || 'Activo');

    // Stock de la fila
    setVal('edit_unidad', btn.getAttribute('data-stock'));

    // ¿Es lote?
    const loteFecha = btn.getAttribute('data-lote') || '';
    const baseFV    = btn.getAttribute('data-vencebase') || '';

    if (loteFecha !== '') {
      setVal('edit_es_lote', '1');
      setVal('edit_lote_original', loteFecha);
      setVal('edit_vence', isPlaceholderFV(loteFecha) ? '' : loteFecha);
    } else {
      setVal('edit_es_lote', '0');
      setVal('edit_lote_original', '');
      setVal('edit_vence', isPlaceholderFV(baseFV) ? '' : baseFV);
    }

    const modal = $('#modalEditarProd');
    if (window.bootstrap?.Modal && modal) {
      window.bootstrap.Modal.getOrCreateInstance(modal).show();
    }
  }

  function bindEditar() {
    const modal = $('#modalEditarProd');

    modal?.addEventListener('show.bs.modal', ev => {
      const btn = ev.relatedTarget;
      if (!btn) return;
      if (btn.classList?.contains('btn-edit')) openEditFromButton(btn);
    });

    document.addEventListener('click', (e)=>{
      const btn = e.target.closest?.('.btn-edit');
      if (!btn) return;
      openEditFromButton(btn);
    });

    // Actualización optimista
    const formEdit = $('#formEditarProd');
    formEdit?.addEventListener('submit', () => {
      const id        = $('#edit_idProducto')?.value || '';
      const nombre    = $('#edit_nombre')?.value?.trim() || '';
      const idCat     = $('#edit_idCategoria')?.value || '';
      const catTxt    = $('#edit_idCategoria')?.selectedOptions?.[0]?.textContent?.trim() || '';
      const precio    = parseFloat($('#edit_precio')?.value || '0');
      const stock     = parseInt($('#edit_unidad')?.value || '0', 10);
      const venceUI   = $('#edit_vence')?.value || '';
      const estado    = $('#edit_estado')?.value || 'Activo';
      const esLote    = ($('#edit_es_lote')?.value || '0') === '1';

      const targetRow = LAST_EDIT_BTN?.closest?.('tr') || null;

      // Globales para TODAS las filas
      document.querySelectorAll(`#tablaProductos tr[data-id="${id}"]`).forEach(row=>{
        const tds = row.querySelectorAll('td');
        if (tds.length >= 4) {
          tds[1].textContent = nombre;
          tds[2].textContent = catTxt;
          tds[3].textContent = '$' + money(precio);
        }
        // Mantener filtros consistentes
        row.dataset.name = norm(nombre);
        row.dataset.cat  = norm(catTxt);

        row.querySelectorAll('.btn-view, .btn-edit').forEach(b=>{
          b.setAttribute('data-nombre', nombre);
          b.setAttribute('data-idcategoria', idCat);
          b.setAttribute('data-categoria', catTxt);
          b.setAttribute('data-precio', String(precio));
          b.setAttribute('data-estado', estado);
          if (!esLote) b.setAttribute('data-vencebase', venceUI || '');
        });
      });

      // Solo fila origen: stock/vence del lote
      if (targetRow) {
        const newLote = esLote ? ((stock <= 0 || !venceUI) ? '0000-00-00' : venceUI) : null;

        const tds = targetRow.querySelectorAll('td');
        if (tds.length >= 6) {
          tds[4].textContent = String(stock);
          if (newLote !== null) tds[5].textContent = venceToCellText(newLote);
        }

        targetRow.querySelectorAll('.btn-view, .btn-edit').forEach(b=>{
          b.setAttribute('data-stock', String(stock));
          if (esLote) {
            b.setAttribute('data-lote', newLote || '');
            if (b.classList.contains('btn-view')) {
              b.setAttribute('data-vence', newLote || '');
            }
          }
        });
      }

      // Refleja cambios en el array PROD para que las alarmas se actualicen
      (PROD || []).forEach(p => {
        if (Number(p.id) === Number(id)) {
          p.activo = (estado === 'Activo');
          p.stock  = stock;
          if (esLote) p.vence = (stock <= 0 || !venceUI) ? '0000-00-00' : venceUI;
        }
      });

      applyEstadoToProductRows(id, estado === 'Activo');
      applyFilters();
      renderAlertsPanel();
    });
  }

  // ===== Aplicar estado a TODAS las filas del mismo id =====
  function applyEstadoToProductRows(id, activo){
    document.querySelectorAll(`#tablaProductos tr[data-id="${id}"]`).forEach(row=>{
      const dot = row.querySelector('.estado-dot');
      const btnToggle = row.querySelector('.btn-toggle-estado');
      const btnEdit   = row.querySelector('.btn-edit');

      if (activo){
        dot?.classList.add('activo'); dot?.classList.remove('inactivo'); if (dot) dot.title='Activo';
        if (btnToggle){ btnToggle.classList.remove('btn-success'); btnToggle.classList.add('btn-danger'); btnToggle.title='Desactivar'; const i=btnToggle.querySelector('i'); if(i) i.className='fas fa-user-slash'; }
        if (btnEdit){
          btnEdit.classList.remove('btn-secondary'); btnEdit.classList.add('btn-warning');
          btnEdit.title='Editar'; btnEdit.dataset.active='1';
          btnEdit.setAttribute('data-bs-toggle','modal');
          btnEdit.setAttribute('data-bs-target','#modalEditarProd');
        }
      } else {
        dot?.classList.remove('activo'); dot?.classList.add('inactivo'); if (dot) dot.title='Inactivo';
        if (btnToggle){ btnToggle.classList.remove('btn-danger'); btnToggle.classList.add('btn-success'); btnToggle.title='Activar'; const i=btnToggle.querySelector('i'); if(i) i.className='fas fa-user-check'; }
        if (btnEdit){
          btnEdit.classList.remove('btn-warning'); btnEdit.classList.add('btn-secondary');
          btnEdit.title='Solo se puede editar si el Producto está Activo';
          btnEdit.dataset.active='0';
          btnEdit.removeAttribute('data-bs-toggle');
          btnEdit.removeAttribute('data-bs-target');
        }
      }
    });

    (PROD || []).forEach(p => { if (Number(p.id) === Number(id)) p.activo = !!activo; });
  }

  // ===== Toggle estado =====
  function bindToggle(){
    const table = $('#tablaProductos');
    table?.addEventListener('click', async (e) => {
      const btn = e.target.closest('.btn-toggle-estado'); if (!btn) return;
      const id  = btn.getAttribute('data-id');

      const anyRow = document.querySelector(`#tablaProductos tr[data-id="${id}"]`);
      const estabaActivo = anyRow?.querySelector('.estado-dot')?.classList.contains('activo');

      const pregunta = estabaActivo ? '¿Seguro que quiere dar de baja el producto?' : '¿Seguro que quiere activarlo?';
      let ok = { isConfirmed:true };
      if (window.Swal?.fire) ok = await Swal.fire({title:'Confirmación', text:pregunta, icon:'question', showCancelButton:true, confirmButtonText:'Sí', cancelButtonText:'No', reverseButtons:true});
      else if (!confirm(pregunta)) ok.isConfirmed = false;
      if (!ok.isConfirmed) return;

      btn.disabled = true;
      try{
        const nuevoEstado = estabaActivo ? 'Inactivo' : 'Activo';
        const resp = await fetch('index.php?controller=producto&action=toggle', {
          method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
          body:`id=${encodeURIComponent(id)}&estado=${encodeURIComponent(nuevoEstado)}`
        });
        if (!resp.ok) throw new Error('Respuesta no OK');

        applyEstadoToProductRows(id, !estabaActivo);

        Swal?.fire({title:'Éxito', text: estabaActivo ? 'Producto dado de baja' : 'Producto activado', icon:'success', timer:1500, showConfirmButton:false});
        renderAlertsPanel();
        actualizarGrafico();

        // Re-aplicar filtros por si el estado influyera en tu lógica visible
        applyFilters();
      }catch{
        Pop('Error','No se pudo actualizar el estado','error');
      }finally{
        btn.disabled = false;
      }
    });
  }

  /* ================= CREAR: Maneja vencimiento ================= */
  const crearStock    = $('#crear_stock');
  const crearManeja   = $('#crear_maneja_fv');
  const grupoFechaV   = $('#grupoFechaVenc');
  const crearFvUI     = $('#crear_fv_ui');
  const crearFvZeroUI = $('#crear_fv_zero');
  const crearFvHidden = $('#crear_fv');

  const getStockVal = () => {
    const v = parseInt(crearStock?.value ?? '0', 10);
    return Number.isFinite(v) ? v : 0;
  };

  function syncCrearFVUI(){
    if (!crearManeja || !grupoFechaV || !crearFvHidden) return;
    const maneja = crearManeja.value === '1';

    if (!maneja){
      grupoFechaV.classList.add('d-none');
      crearFvHidden.value = '';
      if (crearFvUI) crearFvUI.value = '';
      if (crearFvZeroUI){ crearFvZeroUI.classList.add('d-none'); }
      if (crearFvUI) crearFvUI.classList.remove('d-none');
      return;
    }

    grupoFechaV.classList.remove('d-none');

    const stock = getStockVal();
    if (stock <= 0){
      if (crearFvUI) crearFvUI.classList.add('d-none');
      if (crearFvZeroUI) crearFvZeroUI.classList.remove('d-none');
      crearFvHidden.value = '0000-00-00';
    } else {
      if (crearFvZeroUI) crearFvZeroUI.classList.add('d-none');
      if (crearFvUI) {
        crearFvUI.classList.remove('d-none');
        crearFvHidden.value = crearFvUI.value || '';
      }
    }
  }

  function bindCreateFV(){
    crearManeja?.addEventListener('change', syncCrearFVUI);
    crearStock?.addEventListener('input',  syncCrearFVUI);
    crearFvUI?.addEventListener('change',  () => {
      if (crearManeja?.value === '1' && getStockVal() > 0){
        crearFvHidden.value = crearFvUI.value || '';
      }
    });

    const form = $('#formCrearProd');
    form?.addEventListener('submit', (e)=>{
      if (!crearManeja) return;
      const maneja = crearManeja.value === '1';
      const stock  = getStockVal();

      if (!maneja){ crearFvHidden.value = ''; return; }
      if (stock <= 0){ crearFvHidden.value = '0000-00-00'; return; }
      if (!crearFvUI?.value){
        e.preventDefault();
        e.stopPropagation();
        return Pop('Falta la fecha', 'Si el producto maneja vencimiento y el stock es mayor a 0, debes indicar la fecha.', 'warning');
      }
      crearFvHidden.value = crearFvUI.value;
    });

    $('#modalCrearProd')?.addEventListener('shown.bs.modal', syncCrearFVUI);
  }

  // ===== Gráfico =====
  let chartInv = null;
  function actualizarGrafico(){
    const cv = $('#graficoStock'); if(!cv) return;
    const ctx = cv.getContext('2d');
    const map = new Map();
    (PROD || []).forEach(p=>{
      if(!p.activo) return;
      const cat = (p.categoria || 'Sin categoría').toString();
      const s   = Number(p.stock ?? 0);
      map.set(cat, (map.get(cat)||0) + (Number.isFinite(s) ? s : 0));
    });
    const labels = Array.from(map.keys());
    const data   = Array.from(map.values());
    if (labels.length===0){ labels.push('Sin datos'); data.push(0); }
    if (chartInv) chartInv.destroy();
    chartInv = new Chart(ctx, {
      type:'bar',
      data:{ labels, datasets:[{ data }] },
      options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
    });
  }

  /* ============== Filtros: buscador + categoría ============== */
  const qInput     = $('#prodSearch');
  const catSelect  = $('#prodCatFilter');
  const clearBtn   = $('#prodClear');
  const countInfo  = $('#prodCountInfo');
  const noResults  = $('#prodNoResults');

  function applyFilters() {
    const qRaw   = qInput?.value || '';
    const q      = norm(qRaw);
    const byId   = qRaw.trim().startsWith('#');
    const qId    = byId ? (qRaw.trim().replace(/[^\d]/g,'') || '') : '';
    const cat    = norm(catSelect?.value || '');

    const rows = Array.from(document.querySelectorAll('#tablaProductos tbody tr'))
      .filter(tr => tr.id !== 'prodNoResults');

    const total = rows.length;
    let shown = 0;

    rows.forEach(row => {
      const name = row.dataset.name || '';
      const rcat = row.dataset.cat || '';
      const rid  = row.getAttribute('data-id') || '';

      let ok = true;
      if (q) {
        if (byId) ok = (rid === qId);
        else ok = name.includes(q);
      }
      if (cat) ok = ok && (rcat === cat);

      row.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });

    if (noResults) noResults.classList.toggle('d-none', shown > 0);
    if (countInfo) countInfo.textContent = `Mostrando ${shown} de ${total}`;
  }

  function bindFilters(){
    if (qInput)  qInput.addEventListener('input', debounce(applyFilters, 120));
    if (catSelect) catSelect.addEventListener('change', applyFilters);
    if (clearBtn) clearBtn.addEventListener('click', () => {
      if (qInput) qInput.value = '';
      if (catSelect) catSelect.value = '';
      applyFilters();
      qInput?.focus();
    });

    // Primera aplicación para poblar contador
    applyFilters();
  }

  // ===== Crear: reabrir y limpiar/recargar =====
  function bindCreateModal(){
    const modalEl   = $('#modalCrearProd');
    const formEl    = $('#formCrearProd');
    const btnCancel = $('#btnCancelarCrearProd');

    if (SHOULD_OPEN_CREATE){
      const waitAndShow = ()=>{
        if (window.bootstrap?.Modal && modalEl) window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        else setTimeout(waitAndShow, 25);
      };
      waitAndShow();
    }

    const limpiarYRefrescar = ()=>{
      if (formEl) formEl.reset();
      window.location.replace('index.php?controller=producto&action=index');
    };
    btnCancel?.addEventListener('click', limpiarYRefrescar);
    modalEl?.addEventListener('hidden.bs.modal', limpiarYRefrescar);
  }

  // ===== Editar: reabrir si venías de error =====
  function maybeOpenEdit(){
    if(!SHOULD_OPEN_EDIT) return;
    const modalEl = $('#modalEditarProd');
    const waitAndShow = ()=>{
      if (window.bootstrap?.Modal && modalEl) window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
      else setTimeout(waitAndShow, 25);
    };
    waitAndShow();
  }

  // ===== Init =====
  function init(){
    bindAlarmPanel();      // <— nuevo (panel + filtros)
    bindConfig();
    bindDetalle();
    bindEditar();
    bindToggle();
    bindCreateFV();
    bindCreateModal();
    bindFilters();
    maybeOpenEdit();
    renderAlertsPanel();   // <— nuevo (pinta badge / panel si abierto)
    actualizarGrafico();

    // Estado inicial del combo si el modal ya está abierto por bandera
    const crearManeja = $('#crear_maneja_fv');
    if (crearManeja) syncCrearFVUI();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();