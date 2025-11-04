// assets/js/Compra.js
// ------------------------------------------------------------
//  Compras con:
//  - Alerta si producto INACTIVO (confirmar Sí/No)
//  - Confirmación si compra > venta con 3 botones
//  - Mapa update_pv_json -> backend
//  - Soporte: '0000-00-00' se TRATA como producto con vencimiento
// ------------------------------------------------------------
console.log('[Compra.js] listo');

(function () {
  const MIN_MARGIN = 0.20;

  const $  = (s, ctx = document) => ctx.querySelector(s);
  const $$ = (s, ctx = document) => Array.from(ctx.querySelectorAll(s));

  // Cabecera
  const selCat    = $('#filtroCategoria');
  const inpProd   = $('#inpProducto');
  const dlProd    = $('#dlProductos');
  const inpCant   = $('#inpCantidad');
  const inpPrec   = $('#inpPrecio');
  const helpFV    = $('#ayudaFV');
  const wrapVence = $('#wrapVenceMain');
  const inpVence  = $('#inpVence');

  // Tabla / totales / hidden
  const tblBody = $('#tblCompra tbody');
  const totalEl = $('#compraTotal');
  const hiddenItems  = $('#items_json');
  const hiddenUpdate = $('#update_pv_json');

  // Modal Nuevo Producto
  const modalEl   = $('#modalNuevoProd');
  const formNP    = $('#formNuevoProd');
  const npAlert   = $('#npAlert');
  const npNombre  = $('#npNombre');
  const npCat     = $('#npIdCategoria');
  const npManeja  = $('#npManejaFV');
  const grpFechaBase = $('#grpFechaBase');
  const npFechaBase  = $('#npFechaBase');
  const npCant     = $('#npCant');
  const npPrecioC  = $('#npPrecioCompra');
  const grpVenceLt = $('#grpVenceLote');
  const npVenceLt  = $('#npVenceLote');
  const btnGuardarYAgregar = $('#btnGuardarYAgregar');

  // Modal Detalle
  const modalDet    = $('#modalDetalleCompra');
  const detId       = $('#detc_id');
  const detFecha    = $('#detc_fecha');
  const detProv     = $('#detc_proveedor');
  const detUsu      = $('#detc_usuario');
  const detTotal    = $('#detc_total');
  const detTbody    = $('#detc_tbody');
  const detLoader   = $('#detc_loader');
  const detAlert    = $('#detc_alert');

  const lines = [];
  const updatePvMap = {};

  // Alerts
  async function swalModal({ title='Aviso', text='', icon='info', autoclose=true, ms=1600 } = {}) {
    if (window.Swal?.fire) {
      const opts = { icon, title, text };
      if (autoclose) Object.assign(opts, { showConfirmButton:false, timer:ms, timerProgressBar:true });
      else Object.assign(opts, { confirmButtonText:'Aceptar' });
      return Swal.fire(opts);
    } else if (!autoclose) { alert(`${title}${text?'\n\n'+text:''}`); }
  }
  const swalWarn = (t, x='') => swalModal({ icon:'warning', title:t, text:x, autoclose:true });
  const swalOk   = (t, x='') => swalModal({ icon:'success', title:t, text:x, autoclose:true });
  const swalErr  = (t, x='') => swalModal({ icon:'error',   title:t, text:x, autoclose:false });

  async function swalConfirm3({title, text, icon='warning', confirmText='Agregar', denyText='Actualizar el Precio de Venta y agregar', cancelText='No'} = {}) {
    if (!window.Swal?.fire) {
      const ok = confirm(`${title}\n\n${text}`);
      return { isConfirmed: ok, isDenied: false };
    }
    return Swal.fire({
      icon, title, text,
      showCancelButton: true,
      showDenyButton: true,
      confirmButtonText: confirmText,
      denyButtonText: denyText,
      cancelButtonText: cancelText,
      reverseButtons: true
    });
  }

  // Utils
  const money = (n) => Number(n || 0).toFixed(2);
  const parseIdFromInput = v => ((v || '').match(/#?\s*(\d+)/) ? parseInt(RegExp.$1, 10) : null);
  function toISO(s){ if(!s) return ''; if(/^\d{4}-\d{2}-\d{2}$/.test(s)) return s; const m=s.match(/^(\d{2})\/(\d{2})\/(\d{4})$/); return m?`${m[3]}-${m[2]}-${m[1]}`:''; }
  function fmtFechaCell(iso){ if(!iso) return '-'; if(iso==='0000-00-00') return '00/00/0000'; const d=new Date(iso); return isNaN(d.getTime())?'-':d.toLocaleDateString('es-ES'); }

  const optById = id => $$('#dlProductos option').find(o => parseInt(o.dataset.id||'0',10)===id) || null;
  const productRequiresFVById = id => !!optById(id) && optById(id).dataset.fv === '1';
  const productEstadoById = id => (optById(id)?.dataset.estado || '').trim();
  const productBaseFVById = id => {
    const opt = optById(id);
    return opt ? (opt.dataset.vencebase || opt.dataset.base || '') : '';
  };

  // Filtro por categoría
  function filtrarDatalistPorCategoria(){
    const cat = selCat?.value || '';
    $$('#dlProductos option').forEach(opt=>{
      const c = opt.getAttribute('data-cat') || '';
      opt.disabled = (cat !== '' && c !== cat);
    });
  }

  // Mostrar/ocultar UI FV
  function actualizarFVdeCabecera(){
    const id = parseIdFromInput(inpProd.value);
    const base = id ? productBaseFVById(id) : '';
    // REGLA: si maneja FV o su base es '0000-00-00' => pedir fecha
    const req = (!!id && productRequiresFVById(id)) || base === '0000-00-00';

    helpFV.hidden    = !req;
    wrapVence.hidden = !req;
    if (!req && inpVence) inpVence.value = '';
    if (req && helpFV) helpFV.textContent = 'Este producto maneja vencimiento. Indica la fecha del lote.';
  }

  // Render detalle
  function render(){
    tblBody.innerHTML=''; let total=0;
    lines.forEach((l,i)=>{
      total += l.subtotal;
      const tr=document.createElement('tr');
      tr.innerHTML = `
        <td>${l.idProducto}</td>
        <td>${l.nombre}</td>
        <td><input type="number" min="1" value="${l.cantidad}" class="form-control form-control-sm qty"></td>
        <td><input type="number" min="0.01" step="0.01" value="${l.precio}" class="form-control form-control-sm price"></td>
        <td>${fmtFechaCell(l.vencimiento)}</td>
        <td>${money(l.cantidad*l.precio)}</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger del">&times;</button></td>`;
      tblBody.appendChild(tr);

      tr.querySelector('.qty').addEventListener('input',e=>{
        l.cantidad=Math.max(1,parseInt(e.target.value||'1',10));
        l.subtotal=l.cantidad*l.precio; render();
      });
      tr.querySelector('.price').addEventListener('input',e=>{
        l.precio=Math.max(0.01,parseFloat(e.target.value||'0.01'));
        l.subtotal=l.cantidad*l.precio; render();
      });
      tr.querySelector('.del').addEventListener('click', async ()=>{
        lines.splice(i,1); render(); await swalOk('Eliminado', 'Renglón eliminado del detalle.');
      });
    });
    totalEl.textContent = money(total);
    hiddenItems.value = JSON.stringify(lines);
    hiddenUpdate.value = JSON.stringify(updatePvMap);
  }

  function addLineManual(id,nombre,cant,prec,vencISO){
    const key = vencISO || null;
    const ex = lines.find(l=>l.idProducto===id && (l.vencimiento||null)===key);
    if(ex){ ex.cantidad += cant; ex.subtotal = ex.cantidad * ex.precio; render(); return { merged:true }; }
    lines.push({idProducto:id,nombre,cantidad:cant,precio:prec,vencimiento:key,subtotal:cant*prec});
    render(); return { merged:false };
  }

  // Agregar desde cabecera
  async function addLineFromInputs(){
    const id = parseIdFromInput(inpProd.value);
    if(!id){ await swalWarn('Dato inválido', 'Seleccione un producto válido (#ID).'); return; }

    const estado = productEstadoById(id);
    if (estado && estado.toLowerCase() === 'inactivo') {
      const r = await Swal.fire({
        icon: 'warning',
        title: 'Producto inactivo',
        text: 'Este producto está inactivo. ¿Deseas agregarlo de todas formas?',
        showCancelButton: true,
        confirmButtonText: 'Sí, agregar',
        cancelButtonText: 'No',
        reverseButtons: true
      });
      if (!r.isConfirmed) return;
    }

    let nombre = inpProd.value.replace(/^#\s*\d+\s*-\s*/,'').trim() || ('Producto '+id);
    const cant = Math.max(1, parseInt(inpCant.value||'1',10));
    const precCompra = Math.max(0.01, parseFloat(inpPrec.value||'1'));

    const opt = optById(id);
    const precioVenta = opt ? parseFloat(opt.dataset.precio || 'NaN') : NaN;

    // Fecha de vencimiento
    let venc='';
    const base = productBaseFVById(id);
    const req  = productRequiresFVById(id) || base === '0000-00-00';

    if (req) {
      venc = toISO(inpVence.value);
      if (!venc){
        await swalWarn('Falta la fecha', 'Este producto maneja vencimiento. Indica la fecha del lote.');
        return;
      }
    } else {
      if (!wrapVence.hidden && inpVence?.value) venc = toISO(inpVence.value);
    }

    // Compra > Venta => 3 botones
    if (Number.isFinite(precioVenta) && precCompra > precioVenta) {
      const sugerido = +(precCompra * (1 + MIN_MARGIN)).toFixed(2);
      const resp = await swalConfirm3({
        title: 'Costo de Compra Mayor al Precio de Venta',
        text: `Precio de venta actual:$${money(precioVenta)} | Costo de compra:$${money(precCompra)}  Sugerido: $${money(sugerido)}`
      });

      if (!resp.isConfirmed && !resp.isDenied) return;
      if (resp.isDenied) {
        updatePvMap[id] = sugerido;
        if (opt) opt.dataset.precio = String(sugerido);
      }
    }

    const res = addLineManual(id,nombre,cant,precCompra,venc);
    inpProd.value=''; inpCant.value='1'; inpPrec.value='1'; if (inpVence) inpVence.value='';
    actualizarFVdeCabecera();

    if (res.merged) await swalOk('Actualizado', 'Cantidad aumentada para el producto seleccionado.');
    else await swalOk('Agregado', 'Producto agregado al detalle.');
  }

  // Modal Nuevo Producto
  function showNpAlert(msg){ if(!npAlert) return; npAlert.textContent=msg||''; npAlert.classList.toggle('d-none',!msg); }
  function hideNpAlert(){ showNpAlert(''); }
  function toggleUIFVModal(){
    const on = (npManeja.value === '1');
    grpFechaBase?.classList.add('d-none'); if (npFechaBase) npFechaBase.value = '';
    grpVenceLt?.classList.toggle('d-none', !on);
    if (npVenceLt){ npVenceLt.required = on; if(!on) npVenceLt.value=''; }
  }
  function resetModal(){
    hideNpAlert();
    formNP?.reset();
    npManeja.value='0';
    toggleUIFVModal();
  }
  async function quickCreateAndAdd(){
    hideNpAlert();
    const nombre = (npNombre.value||'').trim();
    const idCat  = parseInt(npCat.value||'0',10);
    const maneja = (npManeja.value === '1');
    const vencLt = maneja ? toISO(npVenceLt.value) : '';
    if(!nombre) return showNpAlert('Indica el nombre del producto.');
    if(!idCat)  return showNpAlert('Selecciona la categoría.');
    if(maneja && !vencLt) return showNpAlert('Indica la fecha de vencimiento del lote.');

    const precioCompra = Math.max(0.01, parseFloat(npPrecioC.value || '0.01'));
    const precioVenta  = +(precioCompra * (1 + MIN_MARGIN)).toFixed(2);

    const body = new URLSearchParams({
      idCategoria: idCat,
      nombre: nombre,
      precioCompra: String(precioCompra),
      precioVenta: String(precioVenta),
      fechaVencimiento: maneja ? vencLt : ''
    });

    let data;
    try{
      const resp = await fetch('index.php?controller=compra&action=quick_product', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body
      });
      data = await resp.json();
      if(!resp.ok || !data?.ok) throw new Error(data?.error || 'No se pudo crear el producto.');
    }catch(err){ return showNpAlert(err.message || 'No se pudo crear el producto.'); }

    const p = data.producto;
    const opt = document.createElement('option');
    opt.value = `#${p.id} - ${p.nombre}`;
    opt.dataset.id = String(p.id);
    opt.dataset.cat = String(p.idCategoria);
    opt.dataset.precio = String(p.precioVenta || precioVenta);
    opt.dataset.fv = (npManeja.value === '1') ? '1' : '0';
    opt.dataset.estado = 'Activo';
    if (p.fechaVencimientoBase === '0000-00-00' || p.venceBase === '0000-00-00') {
      opt.dataset.vencebase = '0000-00-00';
    }
    dlProd.appendChild(opt);

    const cant = Math.max(1, parseInt(npCant.value||'1',10));
    const res  = addLineManual(p.id, p.nombre, cant, precioCompra, maneja ? vencLt : '');

    if (window.bootstrap?.Modal) window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    resetModal();
    if (res.merged) await swalOk('Actualizado', 'Cantidad aumentada para el producto seleccionado.');
    else await swalOk('Creado y agregado', 'Producto creado y agregado al detalle.');
  }

  // Detalle AJAX
  async function loadDetalleCompra(id){
    if (!detTbody || !detLoader || !detAlert) return;
    detAlert.classList.add('d-none'); detTbody.innerHTML = ''; detLoader.classList.remove('d-none');
    try{
      const resp = await fetch(`index.php?controller=compra&action=detalle&id=${encodeURIComponent(id)}`, { headers: { 'X-Requested-With':'XMLHttpRequest' }});
      const data = await resp.json();
      if (!resp.ok) throw new Error(data?.error || 'No se pudo obtener el detalle.');

      const items = Array.isArray(data?.items) ? data.items : Array.isArray(data?.detalle) ? data.detalle : null;
      if (!items) throw new Error('Respuesta inválida: sin items.');

      detTbody.innerHTML = items.map(it=>{
        const nombre = it.producto || it.nombre || `#${it.idProducto||''}`;
        const cant   = Number(it.cantidad || it.cant || 0);
        const precio = Number(it.precio || it.precioCompra || 0);
        // tolera distintas claves
        const vence  = it.vence || it.vencimiento || it.fechaVencimiento || it.loteFecha || '';
        const sub    = ('subtotal' in it) ? Number(it.subtotal) : (cant * precio);
        return `
          <tr>
            <td>${nombre}</td>
            <td class="text-end">${cant}</td>
            <td class="text-end">$${money(precio)}</td>
            <td>${fmtFechaCell(vence)}</td>
            <td class="text-end">$${money(sub)}</td>
          </tr>`;
      }).join('') || '<tr><td colspan="5" class="text-center text-muted">Sin ítems</td></tr>';
    }catch(err){
      detAlert.textContent = err.message || 'Error al cargar el detalle.';
      detAlert.classList.remove('d-none'); await swalErr('Error', detAlert.textContent);
    }finally{ detLoader.classList.add('d-none'); }
  }

  // Binds
  selCat?.addEventListener('change', filtrarDatalistPorCategoria);
  inpProd?.addEventListener('input', actualizarFVdeCabecera);
  $('#btnAgregarCompra')?.addEventListener('click', addLineFromInputs);

  $('#formCompra')?.addEventListener('submit', async (e)=>{
    e.preventDefault();
    if(lines.length===0){ await swalWarn('Sin productos', 'Agrega al menos un producto a la compra.'); return; }
    const ok = await Swal.fire({ icon:'question', title:'Confirmación', text:'¿Seguro que deseas guardar la compra?',
      showCancelButton:true, confirmButtonText:'Sí', cancelButtonText:'No', reverseButtons:true });
    if (ok.isConfirmed) e.target.submit();
  });

  npManeja?.addEventListener('change', toggleUIFVModal);
  btnGuardarYAgregar?.addEventListener('click', quickCreateAndAdd);
  modalEl?.addEventListener('hidden.bs.modal', resetModal);

  modalDet?.addEventListener('show.bs.modal', (ev)=>{
    const btn = ev.relatedTarget; if (!btn) return;
    const id=btn.getAttribute('data-id')||'', fecha=btn.getAttribute('data-fecha')||'-',
          prov=btn.getAttribute('data-proveedor')||'-', usuario=btn.getAttribute('data-usuario')||'-',
          total=btn.getAttribute('data-total')||'0.00';
    if (detId) detId.textContent = `#${id}`;
    if (detFecha) detFecha.textContent = fecha;
    if (detProv)  detProv.textContent  = prov;
    if (detUsu)   detUsu.textContent   = usuario;
    if (detTotal) detTotal.textContent = `$${money(total)}`;
    loadDetalleCompra(id);
  });
  modalDet?.addEventListener('hidden.bs.modal', ()=>{ if (detTbody) detTbody.innerHTML=''; detAlert?.classList.add('d-none'); });

  // Init
  filtrarDatalistPorCategoria();
  actualizarFVdeCabecera();
})();
