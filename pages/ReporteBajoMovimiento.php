<div class="container-fluid px-4 pt-3">
<h4 class="mb-3 text-secondary">Reportes · Best-seller y Producto bajo en movimiento</h4>

  <div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
      <div class="card shadow-sm border-2">
        <div class="card-body">
          <div class="text-muted small">Producto más vendido (últimos <span id="bmDiasTxt">60</span> días)</div>
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <div class="fw-semibold fs-6" id="bestProdNombre">—</div>
              <div class="text-muted small"> <span id="bestProdUnidades">0</span> uds ·
                <span id="bestProdVenta">$0.00</span> · Margen <span id="bestProdMargen">0%</span>
              </div>
            </div>
            <i class="fas fa-crown fs-2 text-warning"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <h5 class="mb-2">Productos de bajo movimiento</h5>
  <div class="card shadow-sm">
  <div class="card-body">

    <!-- 👇 Este contenedor asegura que el ancho y el scroll pertenezcan a la card -->
    <div class="table-responsive">
      <table id="tblBajoMov" class="table table-striped table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Producto</th>
            <th>Stock</th>
            <th>Costo Promedio</th>
            <th>Valor inmovilizado</th>
            <th>Vendidas (N días)</th>
            <th>Última venta</th>
            <th>Sugerencia</th>
          </tr>
        </thead>
      </table>
    </div>
  </div>
</div>
</div>


<script src="assets/js/ReporteBajoMovimiento.js"></script>

<!-- Estilo y función local para mejorar el contraste de los botones de exportación -->
<style>
  /* Solo afecta a esta página (scoped al wrapper de DataTables de esta tabla) */
  #tblBajoMov_wrapper .dt-buttons {
    margin-bottom: .75rem;
  }
  #tblBajoMov_wrapper .dt-buttons .btn {
    font-size: .95rem;          /* letras más grandes */
    font-weight: 700;           /* negrita */
    letter-spacing: .4px;       /* separa un poco las letras */
    text-transform: uppercase;  /* EXCEL, PDF, PRINT */
    border: none;
    border-radius: 8px;
    color: #fff !important;     /* contraste alto */
    padding: .5rem 1rem;
    margin-right: .5rem;
    box-shadow: 0 2px 5px rgba(0,0,0,.25);
    transition: transform .2s ease, filter .2s ease;
  }
  /* Colores por botón (alto contraste) */
  #tblBajoMov_wrapper .dt-buttons .buttons-excel { background-color: #198754 !important; } /* verde */
  #tblBajoMov_wrapper .dt-buttons .buttons-pdf   { background-color: #dc3545 !important; } /* rojo  */
  #tblBajoMov_wrapper .dt-buttons .buttons-print { background-color: #0d6efd !important; } /* azul  */

  #tblBajoMov_wrapper .dt-buttons .btn:hover {
    filter: brightness(1.12);
    transform: translateY(-2px);
  }
</style>

<script>
  // Llama esto cuando DataTables ya renderizó los botones (después de inicializar la tabla)
  function reforzarContrasteBotonesBajoMov() {
    const wrap = document.querySelector('#tblBajoMov_wrapper .dt-buttons');
    if (!wrap) return;

    // Asegura clases Bootstrap y contraste en caso de que el theme no las ponga
    wrap.querySelectorAll('.btn').forEach(btn => {
      btn.classList.add('text-white', 'fw-bold');
      // Si prefieres usar clases Bootstrap en lugar de colores directos:
      if (btn.classList.contains('buttons-excel')) btn.classList.add('btn', 'btn-success');
      if (btn.classList.contains('buttons-pdf'))   btn.classList.add('btn', 'btn-danger');
      if (btn.classList.contains('buttons-print')) btn.classList.add('btn', 'btn-primary');
    });
  }

  // Intenta estilizar al cargar y reintenta un par de veces por si DataTables tarda
  document.addEventListener('DOMContentLoaded', () => {
    reforzarContrasteBotonesBajoMov();
    setTimeout(reforzarContrasteBotonesBajoMov, 250);
    setTimeout(reforzarContrasteBotonesBajoMov, 600);
  });
</script>
