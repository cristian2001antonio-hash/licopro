// assets/js/Venta.js
console.log('[Venta.js] cargado con SweetAlert2');

(function () {
  const $ = (s, c = document) => c.querySelector(s);

  // Elementos
  const tblBody    = $('#tblVenta tbody');
  const totalEl    = $('#ventaTotal');
  const hidden     = $('#v_items_json');

  const inpProd    = $('#v_inpProducto');
  const inpCant    = $('#v_inpCantidad');
  const btnAgregar = $('#v_btnAgregar');
  const formVenta  = $('#formVenta');

  // Estado local
  const lines = [];

  // ===== SweetAlert2 =====
  function swalConfirm({title = 'Confirmación', text = '¿Deseas continuar?', icon = 'question'} = {}) {
    return Swal.fire({ title, text, icon, showCancelButton: true, confirmButtonText: 'Sí', cancelButtonText: 'No', reverseButtons: true, allowOutsideClick: false });
  }
  //  swalAlert 
function swalAlert({ title = 'Aviso', text = '', icon = 'info', timer = 1600 } = {}) {
  return Swal.fire({
    title,
    text,
    icon,
    timer,                 // ⏱️ autocierre
    timerProgressBar: true,
    showConfirmButton: false,
    allowOutsideClick: false,
    allowEscapeKey: true,
  });
}


  // ===== Utilidades =====
  function getOptionByValue(val) {
    const opts = document.querySelectorAll('#dlProdV option');
    for (const o of opts) {
      if ((o.value || '').trim() === (val || '').trim()) return o;
    }
    return null;
  }
  function parseLeadingId(v) {
    const m = (v || '').match(/^\s*#?\s*(\d+)\b/);
    return m ? parseInt(m[1], 10) : null;
  }
  function getOptById(id) {
    return document.querySelector(`#dlProdV option[data-id="${id}"]`);
  }
  function precioFromDatalist(id) {
    const opt = getOptById(id);
    const p = parseFloat(opt?.getAttribute('data-precio') || 'NaN');
    return Number.isFinite(p) ? p : NaN;
  }
  function nombreFromOption(opt) {
    if (!opt) return '';
    return (opt.value || '').replace(/^#\s*\d+\s*-\s*/,'').trim();
  }

  // Estado del producto (inyectado por Venta.php)
  function getEstado(id) {
    return (window.PROD_ESTADO && window.PROD_ESTADO[id]) || '';
  }
  function isInactivo(id) {
    return getEstado(id).toLowerCase() === 'inactivo';
  }

  // ==== STOCK ====
  function stockInventario(id) {
    // stock reportado desde el servidor (puede ser 0 si no hay fila en inventario)
    return (window.PROD_STOCK && Number.isFinite(window.PROD_STOCK[id])) ? Number(window.PROD_STOCK[id]) : 0;
  }
  function qtyEnCarrito(id) {
    const l = lines.find(x => x.idProducto === id);
    return l ? l.cantidad : 0;
  }
  function stockDisponibleParaAgregar(id) {
    // Lo disponible real es lo que queda después de considerar lo ya agregado en el carrito
    const disp = stockInventario(id) - qtyEnCarrito(id);
    return Math.max(0, disp);
  }

  // ===== Acciones =====
  async function addLine() {
    const raw = inpProd?.value || '';
    let opt = getOptionByValue(raw);
    let id  = opt ? parseInt(opt.getAttribute('data-id'), 10) : parseLeadingId(raw);

    if (!id) {
      await swalAlert({ title: 'Selecciona un producto', text: 'Usa la lista y elige una opción válida.', icon: 'warning' });
      return;
    }
    if (!opt) {
      await swalAlert({ title: 'No disponible', text: 'El producto escrito no está disponible (puede estar inactivo o no existe).', icon: 'warning' });
      return;
    }
    if (isInactivo(id)) {
      await swalAlert({ title: 'Producto inactivo', text: 'Ese producto está inactivo. No se puede agregar a la venta.', icon: 'error' });
      return;
    }

    const nombre = nombreFromOption(opt);
    const precio = precioFromDatalist(id);
    let cantReq  = Math.max(1, parseInt(inpCant?.value || '1', 10));

    if (!Number.isFinite(precio) || precio <= 0) {
      await swalAlert({ title: 'Precio no disponible', text: 'No se pudo determinar el precio del producto.', icon: 'error' });
      return;
    }

    // === Control de STOCK ===
    const disp = stockDisponibleParaAgregar(id);
    if (disp <= 0) {
      await swalAlert({
        title: 'Sin stock',
        text: 'No hay stock disponible para este producto.',
        icon: 'error'
      });
      return;
    }
    if (cantReq > disp) {
      // limitar a lo disponible
      cantReq = disp;
      await swalAlert({
        title: 'Stock insuficiente',
        text: `Solo hay ${disp} en inventario. Se agregará esa cantidad.`,
        icon: 'warning'
      });
    }

    // Merge si ya existe
    const ex = lines.find(l => l.idProducto === id);
    if (ex) {
      ex.cantidad += cantReq;
      ex.subtotal = ex.cantidad * ex.precioUnitario;
      render();
      return swalAlert({ title: 'Actualizado', text: `Cantidad ajustada según stock disponible.`, icon: 'success', timer: 1200 });
    }

    lines.push({
      idProducto: id,
      nombre,
      cantidad: cantReq,
      precioUnitario: precio,
      subtotal: cantReq * precio
    });
    render();
    swalAlert({ title: 'Agregado', text: 'Producto agregado a la venta.', icon: 'success', timer: 1000 });
  }

  async function removeAt(idx) {
    const l = lines[idx];
    if (!l) return;
    const { isConfirmed } = await swalConfirm({
      title: 'Confirmación',
      text: `¿Deseas quitar "${l.nombre}" de la venta?`,
      icon: 'warning'
    });
    if (!isConfirmed) return;

    lines.splice(idx, 1);
    render();
    swalAlert({ title: 'Eliminado', text: 'El producto fue retirado de la venta.', icon: 'success', timer: 900 });
  }

  function render() {
    if (!tblBody || !totalEl || !hidden) return;

    tblBody.innerHTML = '';
    let total = 0;

    lines.forEach((l, i) => {
      // Recalcular con tope por stock si alguien edita a mano
      const maxDisp = stockInventario(l.idProducto) + (qtyEnCarrito(l.idProducto) - l.cantidad); // lo ya reservado por este mismo item cuenta
      if (l.cantidad > maxDisp) l.cantidad = Math.max(1, maxDisp);

      const sub = l.cantidad * l.precioUnitario;
      total += sub;

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td class="text-center tabular-nums">${l.idProducto}</td>
        <td class="cell-prod"><span title="${l.nombre}">${l.nombre}</span></td>
        <td class="text-center">
          <input type="number" min="1" value="${l.cantidad}" class="form-control form-control-sm qty">
        </td>
        <td class="text-end tabular-nums">${Number(l.precioUnitario).toFixed(2)}</td>
        <td class="text-end tabular-nums">${Number(sub).toFixed(2)}</td>
        <td class="text-center">
          <button type="button" class="btn btn-sm btn-outline-danger del" title="Eliminar">&times;</button>
        </td>
      `;
      tblBody.appendChild(tr);

      const qty = tr.querySelector('.qty');
      const del = tr.querySelector('.del');

      qty?.addEventListener('input', () => {
        let nv = Math.max(1, parseInt(qty.value || '1', 10));

        // tope según stock disponible total
        const dispGlobal = stockInventario(l.idProducto);
        if (nv > dispGlobal) {
          nv = dispGlobal;
          swalAlert({ title: 'Stock insuficiente', text: `Solo hay ${dispGlobal} disponibles.`, icon: 'warning', timer: 1500 });
        }

        l.cantidad = nv;
        l.subtotal = l.cantidad * l.precioUnitario;
        render();
      });

      del?.addEventListener('click', () => removeAt(i));
    });

    totalEl.textContent = Number(total).toFixed(2);
    hidden.value = JSON.stringify(lines);
  }

  // ===== Eventos UI =====
  btnAgregar?.addEventListener('click', addLine);

  inpProd?.addEventListener('change', () => {
    const raw = inpProd.value || '';
    const opt = getOptionByValue(raw);

    if (!opt) {
      const idGuess = parseLeadingId(raw);
      if (idGuess && isInactivo(idGuess)) {
        swalAlert({ title: 'Producto inactivo', text: 'No se puede vender este producto.', icon: 'info', timer: 1500 });
      } else {
        swalAlert({ title: 'No disponible', text: 'El producto escrito no está en la lista.', icon: 'warning', timer: 1300 });
      }
      inpProd.value = '';
      inpProd.focus();
      return;
    }

    const id = parseInt(opt.getAttribute('data-id'), 10);
    if (isInactivo(id)) {
      swalAlert({ title: 'Producto inactivo', text: 'No se puede vender este producto.', icon: 'info', timer: 1500 });
      inpProd.value = '';
      inpProd.focus();
    }
  });

  formVenta?.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (formVenta.dataset.submitting === '1') return;

    if (lines.length === 0) {
      await swalAlert({ title: 'Sin productos', text: 'Agrega al menos un producto a la venta.', icon: 'warning' });
      return;
    }

    // Último chequeo de stock antes de enviar
    for (const it of lines) {
      const disp = stockInventario(it.idProducto);
      if (it.cantidad > disp) {
        await swalAlert({ title: 'Stock insuficiente', text: `El producto "${it.nombre}" solo tiene ${disp} disponibles. Ajusta la cantidad.`, icon: 'error' });
        return;
      }
    }

    const { isConfirmed } = await swalConfirm({
      title: 'Confirmación',
      text: '¿Seguro que deseas guardar la venta?',
      icon: 'question'
    });
    if (!isConfirmed) return;

    formVenta.dataset.submitting = '1';
    formVenta.querySelector('button[type="submit"]')?.setAttribute('disabled','disabled');

    Swal.fire({ title: 'Guardando…', text: 'Procesando la venta', icon: 'info', allowOutsideClick: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });
    formVenta.submit();
  });

  // Exponer para el modal
  window.verDetalleVenta = function (idVenta) {
    const modalEl = document.getElementById('modalDetalleVenta');
    const content = document.getElementById('detalleVentaContent');
    if (!modalEl || !content) {
      swalAlert({ title: 'No disponible', text: 'No se encontró el modal de detalle (modalDetalleVenta).', icon: 'error' });
      return;
    }
    content.innerHTML = '<p class="text-muted text-center">Cargando…</p>';
    fetch(`index.php?controller=venta&action=detalle&id=${encodeURIComponent(idVenta)}`, { credentials: 'same-origin' })
      .then(r => r.text())
      .then(html => {
        content.innerHTML = html;
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
      })
      .catch(() => {
        content.innerHTML = '<div class="alert alert-danger text-center mb-0">No se pudo cargar el detalle.</div>';
        swalAlert({ title: 'Error', text: 'No fue posible cargar el detalle de la venta.', icon: 'error' });
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
      });
  };
})();
