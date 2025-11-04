<?php // elements/sbadmin_layout.php ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title><?= htmlspecialchars($title ?? 'Dashboard - SB Admin') ?></title>

    <!-- Bootstrap CSS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>


    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <!-- DataTables + Bootstrap 5 theme -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">

    <!-- (Opcional) tu css -->
    <link rel="stylesheet" href="assets/css/custom-reportes.css">


    <?php if (!empty($useJqueryDataTables)) : ?>
    <!-- jQuery + DataTables core -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.3/css/dataTables.dataTables.min.css" />
    <script src="https://cdn.datatables.net/2.1.3/js/dataTables.min.js"></script>

    <!-- Extensiones: Buttons (+export/print/colvis), Responsive, FixedHeader -->
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.1.1/css/buttons.dataTables.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/3.0.2/css/responsive.dataTables.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/fixedheader/4.0.1/css/fixedHeader.dataTables.min.css" />

    <script src="https://cdn.datatables.net/buttons/3.1.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.1.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.1.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.1.1/js/buttons.colVis.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/3.0.2/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/fixedheader/4.0.1/js/dataTables.fixedHeader.min.js"></script>




    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

    <!-- Buttons + dependencias -->
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <?php else: ?>
    <!-- Simple Datatables (cuando NO usamos jQuery DataTables) -->
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js"
        crossorigin="anonymous"></script>
    <script src="assets/js/datatables-simple-demo.js"></script>
    <?php endif; ?>


    <!-- Estilos propios -->
    <link href="assets/css/styles.css" rel="stylesheet" />

    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        referrerpolicy="no-referrer" />
</head>
<?php
$ctl = $_GET['controller'] ?? '';
$act = $_GET['action'] ?? '';
  // Detectar controlador actual para resaltar menú
  $curr = $_GET['controller'] ?? '';
  $isInicio     = ($curr === null || $curr === '');
  $isUsuario    = ($curr === 'usuario' || $curr === 'rol');
  $isRol        = ($curr === 'rol');
  $isProveedor  = ($curr === 'proveedor');
  $isProducto   = ($curr === 'producto' || $curr === 'categoria');
  $isCategoria  = ($curr === 'categoria');
  $isReporte        = ($ctl === 'reportes');                 // abre/cierra el acordeón
$isVentasTotales  = ($isReporte && $act === 'ventasResumen'); // item activo (ejemplo)
$isReporte = true;
$isGanancias = true;
$title = 'Reporte · Ganancias y Utilidades';
?>

<body class="sb-nav-fixed">
    <nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark">
        <a class="navbar-brand ps-3" href="index.php">Licoreria Mamá Fina</a>

        <!-- Botón para colapsar el sidenav -->
        <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Espaciador -->
        <form class="d-none d-md-inline-block form-inline ms-auto me-0 me-md-3 my-2 my-md-0">
            <div class="input-group"></div>
        </form>

        <!-- Usuario (solo icono; nombre/rol dentro del dropdown) -->
        <ul class="navbar-nav ms-auto ms-md-0 me-3 me-lg-4">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center" id="userDropdown" href="#" role="button"
                    data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-user fa-fw"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userDropdown">
                    <li class="dropdown-header">
                        <div class="fw-semibold">
                            <?php
                  $nombre = trim(($_SESSION['nombre'] ?? '').' '.($_SESSION['apellido'] ?? ''));
                  echo htmlspecialchars($nombre !== '' ? $nombre : 'Usuario');
                ?>
                        </div>
                        <div class="text-muted">
                            <?php echo htmlspecialchars($_SESSION['rol'] ?? ''); ?>
                        </div>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Cerrar sesión
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>

    <div id="layoutSidenav">
        <div id="layoutSidenav_nav">
            <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
                <div class="sb-sidenav-menu">
                    <div class="nav">
                        <img src="./assets/img/logo.jpg" alt="Logo"
                            class="img-fluid rounded-circle mb-2 d-block mx-auto"
                            style="width:80px;height:80px;object-fit:cover;border:1px solid #fff;" />
                        <div class="sb-sidenav-menu-heading"></div>

                        <a class="nav-link fw-bold text-white <?= $isInicio ? 'active' : '' ?>" href="index.php">
                            <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt text-white"></i></div>
                            INICIO
                        </a>

                        <!-- Usuarios -->
                        <a class="nav-link collapsed fw-bold text-white <?= $isUsuario ? '' : '' ?>" href="#"
                            data-bs-toggle="collapse" data-bs-target="#collapseUsuario"
                            aria-expanded="<?= $isUsuario ? 'true' : 'false' ?>" aria-controls="collapseUsuario">
                            <div class="sb-nav-link-icon"><i class="fas fa-users text-white"></i></div>
                            Usuarios
                            <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down text-white"></i></div>
                        </a>
                        <div class="collapse <?= $isUsuario ? 'show' : '' ?>" id="collapseUsuario"
                            data-bs-parent="#sidenavAccordion">
                            <nav class="sb-sidenav-menu-nested nav">
                                <a class="nav-link fw-bold text-white <?= $isRol ? 'active' : '' ?>"
                                    href="index.php?controller=rol&action=index">
                                    <div class="sb-nav-link-icon"><i class="fas fa-user-shield text-white"></i></div>
                                    Roles
                                </a>
                                <a class="nav-link fw-bold text-white <?= ($curr === 'usuario') ? 'active' : '' ?>"
                                    href="index.php?controller=usuario&action=index">
                                    <div class="sb-nav-link-icon"><i class="fas fa-user text-white"></i></div>Usuario
                                </a>
                            </nav>
                        </div>

                        <!-- Proveedores -->
                        <a class="nav-link fw-bold text-white <?= $isProveedor ? 'active' : '' ?>"
                            href="index.php?controller=proveedor&action=index">
                            <div class="sb-nav-link-icon"><i class="fas fa-truck text-white"></i></div>
                            Proveedores
                        </a>

                        <!-- Productos -->
                        <a class="nav-link collapsed fw-bold text-white" href="#" data-bs-toggle="collapse"
                            data-bs-target="#collapseProductos" aria-expanded="<?= $isProducto ? 'true' : 'false' ?>"
                            aria-controls="collapseProductos">
                            <div class="sb-nav-link-icon"><i class="fas fa-wine-bottle text-white"></i></div>
                            Productos
                            <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down text-white"></i></div>
                        </a>
                        <div class="collapse <?= $isProducto ? 'show' : '' ?>" id="collapseProductos"
                            data-bs-parent="#sidenavAccordion">
                            <nav class="sb-sidenav-menu-nested nav">
                                <a class="nav-link fw-bold text-white <?= $isCategoria ? 'active' : '' ?>"
                                    href="index.php?controller=categoria&action=index">
                                    <div class="sb-nav-link-icon"><i class="fas fa-tags text-white"></i></div>Categoría
                                </a>
                                <a class="nav-link fw-bold text-white <?= ($curr === 'producto') ? 'active' : '' ?>"
                                    href="index.php?controller=producto&action=index">
                                    <div class="sb-nav-link-icon"><i class="fas fa-wine-glass text-white"></i></div>
                                    Producto
                                </a>
                            </nav>
                        </div>

                        <a class="nav-link fw-bold text-white <?= ($ctl==='compra' ? 'active' : '') ?>"
                            href="index.php?controller=compra&action=index">
                            <div class="sb-nav-link-icon"><i class="fas fa-cart-plus text-white"></i></div>
                            Compras
                        </a>

                        <!-- Ventas -->
                        <a class="nav-link fw-bold text-white <?= ($ctl==='venta' ? 'active' : '') ?>"
                            href="index.php?controller=venta&action=index">
                            <div class="sb-nav-link-icon"><i class="fas fa-cash-register text-white"></i></div>
                            Ventas
                        </a>
                        <!-- Reportes -->
                        <a class="nav-link collapsed fw-bold text-white" href="#" data-bs-toggle="collapse"
                            data-bs-target="#collapseReportes" aria-expanded="<?= $isReporte ? 'true' : 'false' ?>"
                            aria-controls="collapseReportes">
                            <div class="sb-nav-link-icon"><i class="fas fa-file-invoice text-white"></i></div>
                            Reportes
                            <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down text-white"></i></div>
                        </a>
                        <div class="collapse <?= $isReporte ? 'show' : '' ?>" id="collapseReportes"
                            data-bs-parent="#sidenavAccordion">
                            <nav class="sb-sidenav-menu-nested nav">

                                <!-- Ventas Totales -->
                                <a class="nav-link fw-bold text-white <?= $isVentasTotales ? 'active' : '' ?>"
                                    href="index.php?controller=reportes&action=ventasResumen">
                                    <div class="sb-nav-link-icon"><i class="fas fa-chart-line text-white"></i></div>
                                    Ventas Totales
                                </a>

                                <!-- Ganancias y Utilidades -->
                                <a class="nav-link fw-bold text-white <?= $isGanancias ? 'active' : '' ?>"
                                    href="index.php?controller=reportes&action=reporteGanancias">
                                    <div class="sb-nav-link-icon"><i class="fas fa-dollar-sign text-white"></i></div>
                                    Ganancias y Utilidades
                                </a>


                                <!-- Bajo movimiento -->
                                <a class="nav-link fw-bold text-white <?= !empty($isBajoMovimiento) ? 'active' : '' ?>"
                                    href="index.php?controller=reportes&action=reporteBajoMovimiento">
                                    <div class="sb-nav-link-icon"><i class="fas fa-box-open text-white"></i></div>
                                    Bajo movimiento
                                </a>

                                <a class="nav-link fw-bold text-white <?= !empty($isComprasProveedor) ? 'active' : '' ?>"
                                    href="index.php?controller=reportes&action=reporteComprasProveedor">
                                    <div class="sb-nav-link-icon"><i class="fas fa-file-invoice-dollar text-white"></i>
                                    </div>
                                    Compras por proveedor
                                </a>

                                <a class="nav-link fw-bold text-white <?= !empty($isFlujoCaja) ? 'active' : '' ?>"
                                    href="index.php?controller=reportes&action=reporteFlujoCaja">
                                    <div class="sb-nav-link-icon"><i class="fas fa-exchange-alt text-white"></i></div>
                                    Flujo de caja
                                </a>
                                <!-- Aquí podrás ir agregando más enlaces con su variable $isX correspondiente -->


                            </nav>
                        </div>
                        <!-- Inventario -->
                        <a class="nav-link fw-bold text-white <?= ($ctl==='inventario' ? 'active' : '') ?>"
                            href="index.php?controller=inventario&action=index">
                            <div class="sb-nav-link-icon"><i class="fas fa-boxes-stacked text-white"></i></div>
                            Inventario
                        </a>
                        <!-- Bitácora -->
                        <a class="nav-link fw-bold text-white <?= ($ctl==='bitacora' ? 'active' : '') ?>"
                            href="index.php?controller=bitacora&action=index">
                            <div class="sb-nav-link-icon"><i class="fas fa-clipboard-list text-white"></i></div>
                            Bitácora
                        </a>
                    </div>
                </div>
                <!-- FOOTER CON NOMBRE + ROL -->
                <div class="sb-sidenav-footer">
                    <div class="small">Logged in as:</div>
                    <?php
              $nombreCompleto = trim(($_SESSION['nombre'] ?? ''));
              $rol            = $_SESSION['rol'] ?? '';
              if ($nombreCompleto === '' && $rol === '') {
                echo 'Usuario';
              } else {
                echo htmlspecialchars($nombreCompleto).($rol ? ' ('.htmlspecialchars($rol).')' : '');
              }
            ?>
                </div>
            </nav>
        </div>

        <div id="layoutSidenav_content">
            <main>
                <!-- Bloque universal de Flash messages -->
                <div class="container-fluid px-4 pt-3">
                    <?php if (!empty($_SESSION['flash_success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert"
                        id="flash-success">
                        <?= htmlspecialchars($_SESSION['flash_success']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['flash_success']); ?>
                    <?php endif; ?>

                    <?php if (!empty($_SESSION['flash_error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert" id="flash-error">
                        <?= htmlspecialchars($_SESSION['flash_error']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['flash_error']); ?>
                    <?php endif; ?>
                </div>

                <!-- Contenido de la página -->
                <?= $content ?? '' ?>
            </main>

            <footer class="py-4 bg-light mt-auto">
                <div class="container-fluid px-4">
                    <div class="d-flex align-items-center justify-content-between small">
                        <div class="text-muted">Copyright &copy; Licorería Mamá Fina 2025 · Todos los derechos
                            reservados</div>
                        <div><a href="#">Politica</a> &middot; <a href="#">Terminos &amp; Condiciones</a></div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- JS base (orden correcto) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous">
    </script>

    <?php if (!empty($useJqueryDataTables)) : ?>
    <!-- jQuery + DataTables.net (usado por páginas que lo requieran) -->

    <?php else: ?>
    <!-- Simple Datatables (cuando NO usamos jQuery DataTables) -->
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js"
        crossorigin="anonymous"></script>
    <script src="assets/js/datatables-simple-demo.js"></script>
    <?php endif; ?>

    <script src="assets/js/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="assets/css/custom-reportes.css">


    <!-- Auto-cerrar flashes tras 4s -->
    <script>
    (function() {
        const closeAfter = 4000; // ms
        ['flash-success', 'flash-error'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                setTimeout(() => {
                    const alert = bootstrap.Alert.getOrCreateInstance(el);
                    alert.close();
                }, closeAfter);
            }
        });

        // Abrir colapsables activos si el servidor marcó active (ya lo hacemos con la clase 'show')
        // Extra: si deseas forzar scroll al top cuando hay flash:
        if (document.getElementById('flash-success') || document.getElementById('flash-error')) {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
    })();
    </script>

    <!-- Scripts específicos de la página -->
    <?= $pageScripts ?? '' ?>
</body>

</html>