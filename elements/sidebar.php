<?php @session_start(); ?>
<ul id="slide-out" class="sidenav">

    <li>
        <div class="user-view">
            <div class="background">
                <img src="../assets/img/rim.jpg">
            </div>
            <a href="#"><span class="black-text name"><?php print $_SESSION['nombre'] ?></span></a>
            <a href="#"><span class="black-text email"><?php print $_SESSION['email'] ?></span></a>
        </div>
    </li>

    <li><a href="../pages/inicio.php" class="waves-effect"><i class="material-icons">home</i>Inicio</a></li>
    <li><a href="../pages/inicio.php" class="waves-effect "><i class="material-icons">dashboard</i>Dashboard</a></li>

    <li>
        <div class="divider"></div>
    </li>
    <li>
        <ul class="collapsible collapsible-accordion">
            <li>
                <a class="collapsible-header">Operaciones<i class="material-icons">arrow_drop_down</i></a>

                <div class="collapsible-body">
                    <ul>
                        <li><a href="compra.php" class="waves-effect"><i class="material-icons">shopping_cart</i>Compras</a>
                        </li>
                        <li><a href="venta.php" class="waves-effect"><i class="material-icons">real_estate_agent</i>Ventas</a>
                        </li>
                        <li><a href="reservacion.php" class="waves-effect"><i class="material-icons">post_add</i>Reservaciones</a>
                        </li>
                        <li><a href="proveedores.php" class="waves-effect"><i class="material-icons">engineering</i>Proveedores</a>
                        </li>
                        <li><a href="cliente.php" class="waves-effect"><i class="material-icons">person</i>Clientes</a>
                        </li>
                        <li><a href="usuario.php" class="waves-effect"><i class="material-icons">group</i>Usuarios</a>
                        </li>
                        <li><a href="insumo.php" class="waves-effect"><i class="material-icons">inventory</i>Insumos</a>
                        </li>
                        <li><a href="categoria.php" class="waves-effect"><i class="material-icons">category</i>Categorias</a>
                        </li>
                        <li><a href="productos.php" class="waves-effect"><i class="material-icons">local_florist</i>Productos</a>
                        </li>
                        <li><a href="bitacora.php" class="waves-effect"><i class="material-icons">history</i>Bitacora</a>
                        </li>
                        <li><a href="backup.php" class="waves-effect"><i class="material-icons">backup</i>Backup</a>
                        </li>
                    </ul>
                </div>
            </li>
        </ul>
    </li>

    <li>
        <ul class="collapsible collapsible-accordion">
            <li>
                <a class="collapsible-header">Reportes<i class="material-icons">arrow_drop_down</i></a>
                <div class="collapsible-body">
                    <ul>
                        <li><a href="reporteVenta.php" class="waves-effect"><i class="material-icons">shopping_cart</i>Reporte de Ventas</a></li>
                        <li><a href="reporteCompra.php" class="waves-effect"><i class="material-icons">shopping_bag</i>Reporte de Compras</a></li>
                        <li><a href="reporteReservacion.php" class="waves-effect"><i class="material-icons">event</i>Reporte de Reservaciones</a></li>
                    </ul>
                </div>
            </li>
        </ul>
    </li>

    <li><a id="cerrar" class="waves-effect"><i class="material-icons">close</i>Cerrar menu</a></li>
</ul>