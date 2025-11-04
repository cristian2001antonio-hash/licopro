<?php
@session_start();

if (empty($_SESSION['loggedin']) || $_SESSION['autentica'] !== 'simon') {
  header('Location: login.php');
  exit;
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// ====== ROUTER (encima del HTML) ======
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Importa DAOs y Modelos (MySQLi)
require_once __DIR__ . '/daos/DAORol.php';
require_once __DIR__ . '/models/ModelRol.php';
require_once __DIR__ . '/daos/DAOProveedor.php';
require_once __DIR__ . '/models/ModelProveedor.php';
require_once __DIR__ . '/daos/DAOUsuario.php';
require_once __DIR__ . '/models/ModelUsuario.php';
require_once __DIR__ . '/phpMailer/Recuperacion.php';
require_once __DIR__ . '/daos/DAOCategoria.php';
require_once __DIR__ . '/models/ModelCategoria.php';
require_once __DIR__ . '/daos/DAOProducto.php';
require_once __DIR__ . '/models/ModelProducto.php';
require_once __DIR__ . '/daos/DAOCompra.php';
require_once __DIR__ . '/models/ModelCompra.php';
require_once __DIR__ . '/daos/DAOVenta.php';
require_once __DIR__ . '/models/ModelVenta.php';
require_once __DIR__ . '/models/ModelFactura.php';
require_once __DIR__ . '/daos/DAOInventario.php';
require_once __DIR__ . '/models/InventarioModel.php';
require_once __DIR__ . '/daos/DAOBitacora.php';
require_once __DIR__ . '/models/ModelBitacora.php'; 

// Detecta controlador/acción
$controller = $_GET['controller'] ?? null;
$action     = $_GET['action'] ?? null;

// Sanitiza POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($_POST as &$v) { if (is_string($v)) $v = trim($v); }
}

/* =========================
   Rutas: ROLES
   ========================= */
if ($controller === 'rol') {
  $title  = 'Roles';
  $errors = [];
  $old    = [];
  $q      = isset($_GET['q']) ? trim($_GET['q']) : '';
  if (!$action) $action = 'index';

  if ($action === 'index') {
    // Compatibilidad por si vienes con ?msg=
    if (!empty($_GET['msg'])) {
      if ($_GET['msg'] === 'creado')      $_SESSION['flash_success'] = '¡Rol creado correctamente!';
      if ($_GET['msg'] === 'actualizado') $_SESSION['flash_success'] = '¡Rol actualizado correctamente!';
      if ($_GET['msg'] === 'eliminado')   $_SESSION['flash_success'] = '¡Rol eliminado correctamente!';
    }

    $roles = DAORol::all($q);
    require __DIR__ . '/pages/Rol.php';
    exit;
  }

  if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre      = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? null;
    $rol = new ModelRol(null, $nombre, $descripcion);

    try {
      DAORol::create($rol);
      $_SESSION['flash_success'] = '¡Rol creado correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=rol&action=index");
      exit;
    } catch (InvalidArgumentException $e) {
      $errors = [$e->getMessage()];
    } catch (mysqli_sql_exception $e) {
      // 1062 = clave duplicada
      if ((int)$e->getCode() === 1062) {
        $errors = ["Ya existe un rol con ese nombre."];
      } else {
        $errors = ["Error DB: " . $e->getMessage()];
      }
    } catch (Exception $e) {
      $errors = ["Error: " . $e->getMessage()];
    }

    // Volver a la lista con el modal abierto y datos previos
    $roles = DAORol::all('');
    $old   = ['nombre' => $nombre, 'descripcion' => $descripcion];
    require __DIR__ . '/pages/Rol.php';
    exit;
  }

  http_response_code(404); echo "Acción no encontrada"; exit;
}

/* =========================
   Rutas: BITÁCORA
   ========================= */
if ($controller === 'bitacora') {
  $title  = 'Bitacora';
  if (!$action) $action = 'index';

  // Página
  if ($action === 'index') {
    require_can_page('bitacora.view');
    require __DIR__ . '/pages/Bitacora.php';
    exit;
  }

  // Catálogos (usuarios, módulos, acciones) -> para llenar selects
  if ($action === 'catalogs') {
    require_can('bitacora.view');
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    try {
      echo json_encode([
        'usuarios' => DAOBitacora::listUsuariosLight(),
        'modulos'  => DAOBitacora::listModulos(),
        'acciones' => DAOBitacora::listAcciones(),
      ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      http_response_code(500);
      echo json_encode(['error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
  }

  // Buscar (AJAX → JSON)
if ($action === 'search') {
  require_can('bitacora.view');
  while (ob_get_level()) { ob_end_clean(); }
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

  // Normaliza valores de filtros
  $idUsu = $_GET['idUsuario'] ?? ($_GET['usuario'] ?? 0);
  if ($idUsu === '') $idUsu = 0;

  $filtros = [
    'q'         => trim($_GET['q'] ?? ''),
    'modulo'    => trim($_GET['modulo'] ?? ''),
    'accion'    => trim($_GET['accion'] ?? ''),
    'usuario'   => (int)$idUsu,    
    'idUsuario' => (int)$idUsu,    
    'desde'     => trim($_GET['desde'] ?? ''),
    'hasta'     => trim($_GET['hasta'] ?? ''),
    'page'      => max(1, (int)($_GET['page'] ?? 1)),
    'pageSize'  => min(200, max(10, (int)($_GET['pageSize'] ?? 25))),
  ];

  try {
    $data = DAOBitacora::search($filtros);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
  } catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['rows'=>[], 'total'=>0, 'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
  }
  exit;
}
  http_response_code(404);
  echo "Acción no encontrada";
  exit;
}
/* =========================
   Rutas: PROVEEDORES
   ========================= */
if ($controller === 'proveedor') {
  $title = 'Proveedores';
  if (!$action) $action = 'index';

  // LISTAR
  if ($action === 'index') {
    // Compatibilidad ?msg=
    if (!empty($_GET['msg'])) {
      if ($_GET['msg'] === 'creado')      $_SESSION['flash_success'] = '¡Proveedor creado correctamente!';
      if ($_GET['msg'] === 'actualizado') $_SESSION['flash_success'] = '¡Proveedor actualizado correctamente!';
      if ($_GET['msg'] === 'eliminado')   $_SESSION['flash_success'] = '¡Proveedor eliminado correctamente!';
    }

    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $proveedores = DAOProveedor::all($q);
    require __DIR__ . '/pages/Proveedor.php';
    exit;
  }

  // CREAR (con validación de duplicados)
  if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $prov = new ModelProveedor(
      null,
      $_POST['nombre'] ?? '',
      $_POST['telefono'] ?? '',
      $_POST['direccion'] ?? '',
      $_POST['correo'] ?? '',
      'Activo'
    );

    // Normaliza (por si vienen espacios)
    $prov->nombre   = trim($prov->nombre);
    $prov->telefono = trim($prov->telefono);
    $prov->correo   = trim($prov->correo);

    // Validaciones de duplicados ANTES de insertar (errores por campo)
    $errorsCreate = [];
    if ($prov->nombre !== ''   && DAOProveedor::existsNombre($prov->nombre))     { $errorsCreate['nombre']   = "No se puede duplicar el Nombre"; }
    if ($prov->telefono !== '' && DAOProveedor::existsTelefono($prov->telefono)) { $errorsCreate['telefono'] = "No se puede duplicar el Teléfono"; }
    if ($prov->correo !== ''   && DAOProveedor::existsCorreo($prov->correo))     { $errorsCreate['correo']   = "No se puede duplicar el Correo"; }

    if (!empty($errorsCreate)) {
      // Volver a la lista y reabrir el modal con datos previos
      $q = isset($_GET['q']) ? trim($_GET['q']) : '';
      $proveedores = DAOProveedor::all($q);
      $oldCreate = [
        'nombre'    => $prov->nombre,
        'telefono'  => $prov->telefono,
        'correo'    => $prov->correo,
        'direccion' => $prov->direccion,
      ];
      require __DIR__ . '/pages/Proveedor.php';
      exit;
    }

    // Intentar insertar
    try {
      DAOProveedor::create($prov);
      $_SESSION['flash_success'] = '¡Proveedor creado correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=proveedor&action=index");
      exit;
    } catch (mysqli_sql_exception $e) {
      // Fallback por si en BD hay índices únicos (1062 = duplicado)
      $errorsCreate = [];
      if ((int)$e->getCode() === 1062) {
        $msg = strtolower($e->getMessage());
        if (strpos($msg, 'nombre') !== false) {
          $errorsCreate['nombre'] = "No se puede duplicar el Nombre";
        }
        if (strpos($msg, 'telefono') !== false || strpos($msg, 'teléfono') !== false) {
          $errorsCreate['telefono'] = "No se puede duplicar el Teléfono";
        }
        if (strpos($msg, 'correo') !== false || strpos($msg, 'email') !== false) {
          $errorsCreate['correo'] = "No se puede duplicar el Correo";
        }
        if (!$errorsCreate) {
          // Si no detectamos columna exacta, un mensaje genérico
          $errorsCreate['nombre'] = "Registro duplicado. Verifique los datos.";
        }
      } else {
        $errorsCreate['db'] = "Error DB: " . $e->getMessage();
      }

      $q = isset($_GET['q']) ? trim($_GET['q']) : '';
      $proveedores = DAOProveedor::all($q);
      $oldCreate = [
        'nombre'    => $prov->nombre,
        'telefono'  => $prov->telefono,
        'correo'    => $prov->correo,
        'direccion' => $prov->direccion,
      ];
      require __DIR__ . '/pages/Proveedor.php';
      exit;
    }
  }

  // ACTUALIZAR (con validación de duplicados)
  if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $prov = new ModelProveedor(
      (int)($_POST['idProveedor'] ?? 0),
      $_POST['nombre'] ?? '',
      $_POST['telefono'] ?? '',
      $_POST['direccion'] ?? '',
      $_POST['correo'] ?? ''
    );

    // Normaliza
    $prov->nombre   = trim($prov->nombre);
    $prov->telefono = trim($prov->telefono);
    $prov->correo   = trim($prov->correo);

    // Validaciones de duplicados EXCLUYENDO el propio id
    $errorsEdit = [];
    if ($prov->idProveedor > 0) {
      if ($prov->nombre !== ''   && DAOProveedor::existsNombreExcept($prov->nombre, $prov->idProveedor))     { $errorsEdit['nombre']   = "No se puede duplicar el Nombre"; }
      if ($prov->telefono !== '' && DAOProveedor::existsTelefonoExcept($prov->telefono, $prov->idProveedor)) { $errorsEdit['telefono'] = "No se puede duplicar el Teléfono"; }
      if ($prov->correo !== ''   && DAOProveedor::existsCorreoExcept($prov->correo, $prov->idProveedor))     { $errorsEdit['correo']   = "No se puede duplicar el Correo"; }
    }

    if (!empty($errorsEdit)) {
      // Volver a la lista con el modal EDITAR abierto y datos previos
      $q = isset($_GET['q']) ? trim($_GET['q']) : '';
      $proveedores = DAOProveedor::all($q);
      $oldEdit = [
        'idProveedor' => $prov->idProveedor,
        'nombre'      => $prov->nombre,
        'telefono'    => $prov->telefono,
        'correo'      => $prov->correo,
        'direccion'   => $prov->direccion,
      ];
      // Flag para auto-abrir el modal de edición
      $openEdit = true;

      require __DIR__ . '/pages/Proveedor.php';
      exit;
    }

    // Si no hay errores, actualiza y redirige
    DAOProveedor::update($prov);
    $_SESSION['flash_success'] = '¡Proveedor actualizado correctamente!';
    if (ob_get_length()) { ob_clean(); }
    header("Location: index.php?controller=proveedor&action=index");
    exit;
  }

  // TOGGLE (AJAX JSON, sin recargar)
  if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
      echo json_encode(["success" => false, "message" => "ID inválido"]);
      exit;
    }

    // Cambia el estado en BD
    $ok = DAOProveedor::toggleEstado($id);
    if (!$ok) {
      echo json_encode(["success" => false, "message" => "No se pudo actualizar"]);
      exit;
    }

    // Vuelve a leer el proveedor actualizado usando el filtro por ID (#ID)
    $arr = DAOProveedor::all("#{$id}");
    $row = (is_array($arr) && !empty($arr)) ? $arr[0] : null;

    // Toma el estado (fallback a 'Inactivo' si no viene)
    $estado = isset($row['estado']) ? $row['estado'] : 'Inactivo';

    echo json_encode([
      "success" => true,
      "estado"  => $estado,
      "id"      => $id
    ]);
    exit;
  }

  http_response_code(404); echo "Acción no encontrada"; exit;
}

/* =========================
   Rutas: USUARIOS
   ========================= */
if ($controller === 'usuario') {
  $title = 'Usuarios';
  if (!$action) $action = 'index';

  // Helper: edad en años desde 'YYYY-MM-DD'
  $calcAge = function (?string $dateStr): ?int {
    if (!$dateStr) return null;
    try {
      $dob = new DateTime($dateStr);
      $now = new DateTime('today');
      return (int)$dob->diff($now)->y;
    } catch (Throwable $e) {
      return null;
    }
  };

  // LISTAR
  if ($action === 'index') {
    // Compatibilidad: mapear ?msg= a flashes
    if (!empty($_GET['msg'])) {
      if ($_GET['msg'] === 'creado')      $_SESSION['flash_success'] = '¡Usuario creado correctamente!';
      if ($_GET['msg'] === 'actualizado') $_SESSION['flash_success'] = '¡Usuario actualizado correctamente!';
      if ($_GET['msg'] === 'eliminado')   $_SESSION['flash_success'] = '¡Usuario eliminado correctamente!';
    }

    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $usuarios = DAOUsuario::all($q);
    require __DIR__ . '/pages/Usuario.php';
    exit;
  }

  // CREAR
  if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = new ModelUsuario(
      null,
      null, // codigoUsu -> se genera en DAO
      $_POST['nombre'] ?? '',
      $_POST['apellido'] ?? '',
      $_POST['email'] ?? '',
      $_POST['contrasena'] ?? '',
      $_POST['fechaNacimiento'] ?? null,
      $_POST['dui'] ?? null,
      $_POST['telefono'] ?? null,
      $_POST['direccion'] ?? null,
      (int)($_POST['idRol'] ?? 0),
      'Activo'
    );

    // Normaliza
    $u->email    = trim(strtolower((string)$u->email));
    $u->telefono = trim((string)$u->telefono);
    $u->dui      = trim((string)$u->dui);

    // ====== VALIDACIONES (crear) ======
    $errorsCreate = [];

    // Fecha de nacimiento obligatoria
    $age = $calcAge($u->fechaNacimiento);
    if ($u->fechaNacimiento === null || $u->fechaNacimiento === '' || $age === null) {
      $errorsCreate['fechaNacimiento'] = 'La fecha de nacimiento es obligatoria.';
    }

    // Email / Código duplicados
    if ($u->email !== '' && DAOUsuario::existsEmail($u->email)) {
      $errorsCreate['email'] = 'Este email ya está registrado.';
    }
    if ($u->codigoUsu && DAOUsuario::existsCodigo($u->codigoUsu)) {
      $errorsCreate['codigoUsu'] = 'El código ya existe.';
    }

    // Teléfono: opcional, pero si viene debe cumplir formato y unicidad
    if ($u->telefono !== '' && !preg_match('/^\d{4}-\d{4}$/', $u->telefono)) {
      $errorsCreate['telefono'] = 'El teléfono debe tener el formato 0000-0000.';
    }
    if ($u->telefono !== '' && DAOUsuario::existsTelefono($u->telefono)) {
      $errorsCreate['telefono'] = 'Este teléfono ya está registrado.';
    }

    // DUI: solo si es mayor o igual a 18 es OBLIGATORIO + formato + unicidad
    if ($age !== null && $age >= 18) {
      if ($u->dui === '' || !preg_match('/^\d{8}-\d$/', $u->dui)) {
        $errorsCreate['dui'] = 'El DUI es obligatorio y debe tener el formato 00000000-0.';
      } elseif (DAOUsuario::existsDui($u->dui)) {
        $errorsCreate['dui'] = 'Este DUI ya está registrado.';
      }
    } else {
      // Menor de 18: limpiar DUI para no guardarlo
      $u->dui = null;
    }

    // Si hay errores, re-render
    if (!empty($errorsCreate)) {
      // Normaliza vacíos a null para la BD luego
      if ($u->telefono === '') $u->telefono = null;

      $usuarios = DAOUsuario::all('');
      $oldCreate = [
        'codigoUsu' => $u->codigoUsu, 'nombre' => $u->nombre, 'apellido' => $u->apellido,
        'email' => $u->email, 'fechaNacimiento' => $u->fechaNacimiento, 'dui' => $u->dui,
        'telefono' => $u->telefono, 'direccion' => $u->direccion, 'idRol' => $u->idRol
      ];
      require __DIR__ . '/pages/Usuario.php';
      exit;
    }

    // Normaliza vacíos a null antes de crear
    if ($u->telefono === '') $u->telefono = null;
    if ($u->dui === '')      $u->dui = null;

    // Crear
    try {
      DAOUsuario::create($u);
      $_SESSION['flash_success'] = '¡Usuario creado correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=usuario&action=index");
      exit;
    } catch (mysqli_sql_exception $e) {
      $errorsCreate = [];
      if ((int)$e->getCode() === 1062) {
        $msg = strtolower($e->getMessage());
        if (strpos($msg, 'email') !== false)     $errorsCreate['email']     = 'Este email ya está registrado.';
        if (strpos($msg, 'codigousu') !== false) $errorsCreate['codigoUsu'] = 'El código ya existe.';
        if (strpos($msg, 'telefono') !== false)  $errorsCreate['telefono']  = 'Este teléfono ya está registrado.';
        if (strpos($msg, 'dui') !== false)       $errorsCreate['dui']       = 'Este DUI ya está registrado.';
        if (!$errorsCreate) $errorsCreate['email'] = 'Registro duplicado.';
      } else {
        $errorsCreate['db'] = "Error DB: ".$e->getMessage();
      }
      $usuarios = DAOUsuario::all('');
      $oldCreate = [
        'codigoUsu' => $u->codigoUsu, 'nombre' => $u->nombre, 'apellido' => $u->apellido,
        'email' => $u->email, 'fechaNacimiento' => $u->fechaNacimiento, 'dui' => $u->dui,
        'telefono' => $u->telefono, 'direccion' => $u->direccion, 'idRol' => $u->idRol
      ];
      require __DIR__ . '/pages/Usuario.php';
      exit;
    }
  }

  // ACTUALIZAR
  if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = new ModelUsuario(
      (int)($_POST['idUsuario'] ?? 0),
      $_POST['codigoUsu'] ?? null, // llega oculto, no editable
      $_POST['nombre'] ?? '',
      $_POST['apellido'] ?? '',
      $_POST['email'] ?? '',
      $_POST['contrasena'] ?? '', // si está vacío, no cambia
      $_POST['fechaNacimiento'] ?? null,
      $_POST['dui'] ?? null,
      $_POST['telefono'] ?? null,
      $_POST['direccion'] ?? null,
      (int)($_POST['idRol'] ?? 0),
      'Activo'
    );
    $u->email    = trim(strtolower((string)$u->email));
    $u->telefono = trim((string)$u->telefono);
    $u->dui      = trim((string)$u->dui);

    // ====== VALIDACIONES (editar) ======
    $errorsEdit = [];

    // Fecha obligatoria
    $age = $calcAge($u->fechaNacimiento);
    if ($u->fechaNacimiento === null || $u->fechaNacimiento === '' || $age === null) {
      $errorsEdit['fechaNacimiento'] = 'La fecha de nacimiento es obligatoria.';
    }

    if ($u->idUsuario > 0) {
      if ($u->email !== '' && DAOUsuario::existsEmailExcept($u->email, $u->idUsuario)) {
        $errorsEdit['email'] = 'Este email ya está registrado.';
      }
      if ($u->codigoUsu && DAOUsuario::existsCodigoExcept($u->codigoUsu, $u->idUsuario)) {
        $errorsEdit['codigoUsu'] = 'El código ya existe.';
      }
    }

    // Teléfono: opcional, pero formato + unicidad (excepto el propio)
    if ($u->telefono !== '' && !preg_match('/^\d{4}-\d{4}$/', $u->telefono)) {
      $errorsEdit['telefono'] = 'El teléfono debe tener el formato 0000-0000.';
    }
    if ($u->telefono !== '' && DAOUsuario::existsTelefonoExcept($u->telefono, $u->idUsuario)) {
      $errorsEdit['telefono'] = 'Este teléfono ya está registrado por otro usuario.';
    }

    // DUI según edad (≥18 requerido; <18 limpiar)
    if ($age !== null && $age >= 18) {
      if ($u->dui === '' || !preg_match('/^\d{8}-\d$/', $u->dui)) {
        $errorsEdit['dui'] = 'El DUI es obligatorio y debe tener el formato 00000000-0.';
      } elseif (DAOUsuario::existsDuiExcept($u->dui, $u->idUsuario)) {
        $errorsEdit['dui'] = 'Este DUI ya está registrado por otro usuario.';
      }
    } else {
      $u->dui = null;
    }

    if (!empty($errorsEdit)) {
      $usuarios = DAOUsuario::all('');
      $oldEdit = [
        'idUsuario' => $u->idUsuario, 'codigoUsu' => $u->codigoUsu,
        'nombre' => $u->nombre, 'apellido' => $u->apellido, 'email' => $u->email,
        'telefono' => $u->telefono, 'dui' => $u->dui, 'direccion' => $u->direccion,
        'fechaNacimiento' => $u->fechaNacimiento, 'idRol' => $u->idRol
      ];
      $openEdit = true;
      require __DIR__ . '/pages/Usuario.php';
      exit;
    }

    // Normaliza vacíos a null antes de update
    if ($u->telefono === '') $u->telefono = null;
    if ($u->dui === '')      $u->dui = null;

    try {
      DAOUsuario::update($u);
      $_SESSION['flash_success'] = '¡Usuario actualizado correctamente!'; // << flash OK
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=usuario&action=index");
      exit;
    } catch (Throwable $e) {
      $_SESSION['flash_error'] = 'No se pudo actualizar el usuario: ' . $e->getMessage();
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=usuario&action=index");
      exit;
    }
  }

  // TOGGLE (AJAX)  —  evita dejar 0 administradores activos
  if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (ob_get_length()) { ob_clean(); }
    header('Content-Type: application/json; charset=utf-8');

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) { echo json_encode(["success"=>false,"message"=>"ID inválido"]); exit; }

    $res = DAOUsuario::toggleEstadoSafe($id);
    if (!$res['ok']) {
      echo json_encode(["success"=>false,"message"=>$res['message'] ?? 'No se pudo actualizar']); exit;
    }

    echo json_encode(["success"=>true, "estado"=>$res['estado'] ?? 'Inactivo', "id"=>$id]);
    exit;
  }

  // Si ninguna ruta anterior coincidió
  http_response_code(404);
  header('Content-Type: text/plain; charset=utf-8');
  echo "Acción no encontrada";
  exit;
}

// Rutas para "categoria" usando DAO y pages/Categoria.php
if ($controller === 'categoria') {
  $title  = 'Categorías';
  $errors = [];
  $old    = [];
  $q      = isset($_GET['q']) ? trim($_GET['q']) : '';
  if (!$action) $action = 'index';

  if ($action === 'index') {
    // Compatibilidad ?msg=
    if (!empty($_GET['msg'])) {
      if ($_GET['msg'] === 'creado')      $_SESSION['flash_success'] = '¡Categoría creado correctamente!';
      if ($_GET['msg'] === 'actualizado') $_SESSION['flash_success'] = '¡Categoría actualizada correctamente!';
      if ($_GET['msg'] === 'eliminado')   $_SESSION['flash_success'] = '¡Categoría eliminada correctamente!';
    }

    $categorias = DAOCategoria::all($q);
    require __DIR__ . '/pages/Categoria.php';
    exit;
  }

  if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre      = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? null;
    $categoria   = new ModelCategoria(null, $nombre, $descripcion);

    try {
      DAOCategoria::create($categoria);
      $_SESSION['flash_success'] = '¡Categoría creada correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=categoria&action=index");
      exit;
    } catch (InvalidArgumentException $e) {
      $errors = [$e->getMessage()];
    } catch (mysqli_sql_exception $e) {
      $errors = ((int)$e->getCode() === 1062)
        ? ["Ya existe una categoría con ese nombre."]
        : ["Error DB: " . $e->getMessage()];
    } catch (Exception $e) {
      $errors = ["Error: " . $e->getMessage()];
    }

    $categorias = DAOCategoria::all('');
    $old        = ['nombre' => $nombre, 'descripcion' => $descripcion];
    require __DIR__ . '/pages/Categoria.php';
    exit;
  }

  // UPDATE
  if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['idCategoria'] ?? 0);
    $nombre      = $_POST['nombre'] ?? '';
    $descripcion = $_POST['descripcion'] ?? null;

    $categoria = new ModelCategoria($id, $nombre, $descripcion);

    try {
      DAOCategoria::update($categoria);
      $_SESSION['flash_success'] = '¡Categoría actualizada correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=categoria&action=index");
      exit;
    } catch (InvalidArgumentException $e) {
      $errorsEdit = [$e->getMessage()];
    } catch (mysqli_sql_exception $e) {
      $errorsEdit = ((int)$e->getCode() === 1062)
        ? ["Ya existe una categoría con ese nombre (y descripción)."]
        : ["Error DB: " . $e->getMessage()];
    } catch (Exception $e) {
      $errorsEdit = ["Error: " . $e->getMessage()];
    }

    $categorias = DAOCategoria::all('');
    $oldEdit    = ['idCategoria'=>$id, 'nombre'=>$nombre, 'descripcion'=>$descripcion];
    require __DIR__ . '/pages/Categoria.php';
    exit;
  }

  // DESTROY
  if ($action === 'destroy' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);

    if (DAOCategoria::countProductos($id) > 0) {
      $errorsDel = ["No puedes eliminar la categoría porque tiene productos asociados."];
      $categorias = DAOCategoria::all('');
      require __DIR__ . '/pages/Categoria.php';
      exit;
    }

    try {
      DAOCategoria::delete($id);
      $_SESSION['flash_success'] = '¡Categoría eliminada correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=categoria&action=index");
      exit;
    } catch (mysqli_sql_exception $e) {
      // 1451 = FK constraint (hay productos usando esta categoría)
      if ((int)$e->getCode() === 1451) {
        $errorsDel = ["No puedes eliminar la categoría porque tiene productos asociados."];
      } else {
        $errorsDel = ["Error DB: " . $e->getMessage()];
      }
    } catch (Throwable $e) {
      $errorsDel = ["Error: " . $e->getMessage()];
    }

    // Re-render con mensaje de error
    $categorias = DAOCategoria::all('');
    require __DIR__ . '/pages/Categoria.php';
    exit;
  }

  // Si no coincidió ninguna acción:
  http_response_code(404);
  echo "Acción no encontrada";
  exit;
}

// -------- Ruta PRODUCTO -------- //
if ($controller === 'producto') {
  $title  = 'Productos';
  $errors = [];
  $old    = [];
  $q      = isset($_GET['q']) ? trim($_GET['q']) : '';
  if (!$action) $action = 'index';

  // AJUSTES (vía fetch)
  if ($action === 'ajustes' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['minStock']         = max(0, (int)($_POST['minStock'] ?? 5));
    $_SESSION['daysBeforeExpiry'] = max(0, (int)($_POST['daysBeforeExpiry'] ?? 15));
    http_response_code(204);
    exit;
  }

  // ===== UPDATE producto (primer bloque que tenías) =====
  if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1) Tomar POST con nombres EXACTOS del form
    $id           = (int)($_POST['idProducto'] ?? 0);
    $idCategoria  = (int)($_POST['idCategoria'] ?? 0);
    $nombre       = trim($_POST['nombre'] ?? '');
    $descripcion  = $_POST['descripcion'] ?? null;
    $unidad       = ($_POST['unidad'] === '' || !isset($_POST['unidad'])) ? 0 : (int)$_POST['unidad'];
    $precioVenta  = ($_POST['precioVenta'] === '' || !isset($_POST['precioVenta'])) ? null : (float)$_POST['precioVenta'];
    $fechaVenc    = $_POST['fechaVencimiento'] ?? null;
    $estado       = ($_POST['estado'] ?? 'Activo');
    $estado       = ($estado === 'Activo') ? 'Activo' : 'Inactivo';

    // 2) Construir SIEMPRE el modelo (evita pasar null al DAO)
    $p = new ModelProducto(
      $id, $idCategoria, $nombre, $descripcion, $unidad, $precioVenta, $fechaVenc, $estado
    );

    try {
      DAOProducto::update($p);
      $_SESSION['flash_success'] = '¡Producto actualizado correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=producto&action=index&msg=actualizado");
      exit;
    } catch (InvalidArgumentException $e) {
      $errorsEdit = [$e->getMessage()];
    } catch (Throwable $e) {
      $errorsEdit = ["Error: " . $e->getMessage()];
    }

    // 3) Si hubo error, recargar vista con datos y reabrir modal editar
    $productos  = DAOProducto::allConLotes($q ?? ''); // NUEVO: usar listado expandido por lotes
    $categorias = DAOCategoria::all('');
    $config = [
      'minStock' => $_SESSION['minStock'] ?? 5,
      'daysBeforeExpiry' => $_SESSION['daysBeforeExpiry'] ?? 15,
    ];
    // Map con campos compatibles + lotes
    $productosJS = array_map(function($r){
      return [
        'id'          => (int)$r['idProducto'],
        'idCategoria' => (int)$r['idCategoria'],
        'nombre'      => $r['nombre'], // puede venir "Nombre vence dd/mm/yyyy"
        'categoria'   => strtolower($r['categoria']),
        'precio'      => $r['precioVenta'] !== null ? (float)$r['precioVenta'] : 0.0,
        'stock'       => (int)($r['unidad'] ?? 0),
        'vence'       => $r['loteFecha'] ?? null,           // NUEVO: fecha del lote
        'venceBase'   => $r['fechaVencimiento'] ?? null,    // NUEVO: fecha base del producto
        'activo'      => (($r['estado'] ?? 'Activo') === 'Activo'),
      ];
    }, $productos);

    // Para que el modal se rellene de nuevo
    $oldEdit = [
      'idProducto'        => $id,
      'idCategoria'       => $idCategoria,
      'nombre'            => $nombre,
      'descripcion'       => $descripcion,
      'unidad'            => $unidad,
      'precioVenta'       => $precioVenta,
      'fechaVencimiento'  => $fechaVenc,
      'estado'            => $estado,
    ];

    require __DIR__ . '/pages/Producto.php';
    exit;
  }

  // LISTAR
  if ($action === 'index') {
    // Compatibilidad ?msg=
    if (!empty($_GET['msg'])) {
      if ($_GET['msg'] === 'creado')      $_SESSION['flash_success'] = '¡Producto creado correctamente!';
      if ($_GET['msg'] === 'actualizado') $_SESSION['flash_success'] = '¡Producto actualizado correctamente!';
      if ($_GET['msg'] === 'eliminado')   $_SESSION['flash_success'] = '¡Producto eliminado correctamente!';
    }

    $productos  = DAOProducto::allConLotes($q); // NUEVO
    $categorias = DAOCategoria::all('');

    $config = [
      'minStock' => $_SESSION['minStock'] ?? 5,
      'daysBeforeExpiry' => $_SESSION['daysBeforeExpiry'] ?? 15,
    ];

    // (opcional) Dejas este map por compatibilidad; la vista nueva también recalcula.
    $productosJS = array_map(function($r){
      return [
        'id'          => (int)$r['idProducto'],
        'idCategoria' => (int)$r['idCategoria'],
        'nombre'      => $r['nombre'],
        'categoria'   => strtolower($r['categoria']),
        'precio'      => $r['precioVenta'] !== null ? (float)$r['precioVenta'] : 0.0,
        'stock'       => (int)($r['unidad'] ?? 0),
        'vence'       => $r['loteFecha'] ?? null,           // NUEVO: fecha del lote
        'venceBase'   => $r['fechaVencimiento'] ?? null,    // NUEVO: fecha base del producto
        'activo'      => (($r['estado'] ?? 'Activo') === 'Activo'),
      ];
    }, $productos);

    // --- FLASH desde sesión ---
    $errors     = $_SESSION['prod_errors']      ?? [];
    $old        = $_SESSION['prod_old']         ?? [];
    $errorsEdit = $_SESSION['prod_errors_edit'] ?? [];
    $oldEdit    = $_SESSION['prod_old_edit']    ?? [];

    // Flags para abrir modal una sola vez (GET tras redirect)
    $openCreate = (($_GET['open'] ?? '') === 'create') && !empty($errors);
    $openEdit   = (($_GET['open'] ?? '') === 'edit')   && !empty($errorsEdit);

    // Limpiar flash para que al RECARGAR no se reabra
    unset($_SESSION['prod_errors'], $_SESSION['prod_old'],
          $_SESSION['prod_errors_edit'], $_SESSION['prod_old_edit']);

    require __DIR__ . '/pages/Producto.php';
    exit;
  }

  // CREAR
  if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCategoria      = (int)($_POST['idCategoria'] ?? 0);
    $nombre           = $_POST['nombre'] ?? '';
    $descripcion      = $_POST['descripcion'] ?? null;
    $unidad           = ($_POST['unidad'] !== '' ? (int)$_POST['unidad'] : 0);
    $precioVenta      = ($_POST['precioVenta'] !== '' ? (float)$_POST['precioVenta'] : null);
    $fechaVencimiento = ($_POST['fechaVencimiento'] ?? '') ?: null;

    $p = new ModelProducto(null, $idCategoria, $nombre, $descripcion, $unidad, $precioVenta, $fechaVencimiento, 'Activo');

    try {
      DAOProducto::create($p);
      $_SESSION['flash_success'] = '¡Producto creado correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=producto&action=index&msg=creado");
      exit;
    } catch (Throwable $e) {
      // FLASH de error + old inputs y redirección a GET
      $_SESSION['prod_errors'] = [$e->getMessage()];
      $_SESSION['prod_old']    = $_POST;
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=producto&action=index&open=create");
      exit;
    }

    // Fallback con errores → volver a renderizar
    $productos  = DAOProducto::allConLotes(''); // NUEVO
    $categorias = DAOCategoria::all('');
    $config = [
      'minStock'         => $_SESSION['minStock'] ?? 5,
      'daysBeforeExpiry' => $_SESSION['daysBeforeExpiry'] ?? 15,
    ];
    $productosJS = array_map(function($r){
      return [
        'id'          => (int)$r['idProducto'],
        'idCategoria' => (int)$r['idCategoria'],
        'nombre'      => $r['nombre'],
        'categoria'   => strtolower($r['categoria']),
        'precio'      => $r['precioVenta'] !== null ? (float)$r['precioVenta'] : 0.0,
        'stock'       => (int)($r['unidad'] ?? 0),
        'vence'       => $r['loteFecha'] ?? null,           // NUEVO
        'venceBase'   => $r['fechaVencimiento'] ?? null,    // NUEVO
        'activo'      => (($r['estado'] ?? 'Activo') === 'Activo'),
      ];
    }, $productos);

    $old = $_POST;
    require __DIR__ . '/pages/Producto.php';
    exit;
  }

  // (Segundo) ACTUALIZAR (tu bloque duplicado + fix)
  if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProducto       = (int)($_POST['idProducto'] ?? ($_POST['id'] ?? 0));
    $idCategoria      = (int)($_POST['idCategoria'] ?? 0);
    $nombre           = $_POST['nombre'] ?? '';
    $descripcion      = $_POST['descripcion'] ?? null;
    $unidad           = ($_POST['unidad'] !== '' ? (int)$_POST['unidad'] : 0);
    $precioVenta      = ($_POST['precioVenta'] !== '' ? (float)$_POST['precioVenta'] : null);
    $fechaVencimiento = ($_POST['fechaVencimiento'] ?? '') ?: null;
    $estado           = $_POST['estado'] ?? 'Activo';

    $p = new ModelProducto($idProducto, $idCategoria, $nombre, $descripcion, $unidad, $precioVenta, $fechaVencimiento, $estado);

    try {
      DAOProducto::update($p);
      $_SESSION['flash_success'] = '¡Producto actualizado correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=producto&action=index&msg=actualizado");
      exit;
    } catch (Throwable $e) {
      $_SESSION['prod_errors_edit'] = [$e->getMessage()];
      $_SESSION['prod_old_edit']    = $_POST;
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=producto&action=index&open=edit");
      exit;
    }

    // Fallback con errores → volver a renderizar
    $productos  = DAOProducto::allConLotes('');
    $categorias = DAOCategoria::all('');
    $config = [
      'minStock'         => $_SESSION['minStock'] ?? 5,
      'daysBeforeExpiry' => $_SESSION['daysBeforeExpiry'] ?? 15,
    ];
    $productosJS = array_map(function($r){
      return [
        'id'          => (int)$r['idProducto'],
        'idCategoria' => (int)$r['idCategoria'],
        'nombre'      => $r['nombre'],
        'categoria'   => strtolower($r['categoria']),
        'precio'      => $r['precioVenta'] !== null ? (float)$r['precioVenta'] : 0.0,
        'stock'       => (int)($r['unidad'] ?? 0),
        'vence'       => $r['loteFecha'] ?? null,          
        'venceBase'   => $r['fechaVencimiento'] ?? null,    
        'activo'      => (($r['estado'] ?? 'Activo') === 'Activo'),
      ];
    }, $productos);

    $oldEdit = $_POST;
    require __DIR__ . '/pages/Producto.php';
    exit;
  }

  // TOGGLE estado (AJAX) NUEVO
  if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $estado = ($_POST['estado'] ?? 'Inactivo') === 'Activo' ? 'Activo' : 'Inactivo';
    try {
      DAOProducto::toggleEstado($id, $estado);
      http_response_code(204); // éxito sin contenido
    } catch (Throwable $e) {
      http_response_code(500);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
  }

  // ELIMINAR
  if ($action === 'destroy') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    if ($id <= 0) {
      http_response_code(400); echo 'ID inválido'; exit;
    }
    try {
      DAOProducto::delete($id);
      // si viene por fetch:
      if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) { http_response_code(204); exit; }
      $_SESSION['flash_success'] = '¡Producto eliminado correctamente!';
      if (ob_get_length()) { ob_clean(); }
      header("Location: index.php?controller=producto&action=index&msg=eliminado"); exit;
    } catch (Throwable $e) {
      // fallback a la lista con error
      $errors = [$e->getMessage()];
      $productos  = DAOProducto::allConLotes(''); // NUEVO
      $categorias = DAOCategoria::all('');
      $config = [
        'minStock'         => $_SESSION['minStock'] ?? 5,
        'daysBeforeExpiry' => $_SESSION['daysBeforeExpiry'] ?? 15,
      ];
      $productosJS = array_map(function($r){
        return [
          'id'          => (int)$r['idProducto'],
          'idCategoria' => (int)$r['idCategoria'],
          'nombre'      => $r['nombre'],
          'categoria'   => strtolower($r['categoria']),
          'precio'      => $r['precioVenta'] !== null ? (float)$r['precioVenta'] : 0.0,
          'stock'       => (int)($r['unidad'] ?? 0),
          'vence'       => $r['loteFecha'] ?? null,           // NUEVO
          'venceBase'   => $r['fechaVencimiento'] ?? null,    // NUEVO
          'activo'      => (($r['estado'] ?? 'Activo') === 'Activo'),
        ];
      }, $productos);
      require __DIR__ . '/pages/Producto.php';
      exit;
    }
  }

  // Si nada coincide:
  http_response_code(404);
  echo "Acción no encontrada";
  exit;
}

/* =========================
   Rutas: COMPRAS
   ========================= */
if ($controller === 'compra') {
  if (!$action) $action = 'index';

  // ===== Pantalla principal
  if ($action === 'index') {
    require_can_page('compras.view');
    $proveedores = DAOProveedor::all('');
    $productos   = DAOProducto::all('');
    $categorias  = DAOCategoria::all('');
    $compras     = DAOCompra::ultimas();
    require __DIR__ . '/pages/Compra.php';
    exit;
  }

  // ===== Guardar compra
  if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
      require_can('compras.realizar');

      $idUsuario   = (int)($_SESSION['idUsuario'] ?? 0);
      $idProveedor = (int)($_POST['idProveedor'] ?? 0);
      $items       = json_decode($_POST['items_json'] ?? '[]', true) ?: [];

      // NUEVO: mapa de actualización de precio de venta (opcional)
      $updateMap   = json_decode($_POST['update_pv_json'] ?? '{}', true) ?: [];

      // Registrar (DAO actualiza inventario / lotes / kardex y PVP si se indicó)
      error_log('REGISTRAR COMPRA ' . date('H:i:s') . ' uniq=' . bin2hex(random_bytes(4)));
      $idCompra = DAOCompra::registrar($idUsuario, $idProveedor, $items, $updateMap);

      $_SESSION['flash_success'] = "¡Compra #$idCompra registrada!";
      header("Location: index.php?controller=compra&action=index");
      exit;

    } catch (Throwable $e) {
      $_SESSION['flash_error'] = $e->getMessage();
      header("Location: index.php?controller=compra&action=index");
      exit;
    }
  }

  // ===== Crear producto "al vuelo" (AJAX)
  if ($action === 'quick_product' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    try {
      require_can('compras.realizar');

      $idCategoria      = (int)($_POST['idCategoria'] ?? 0);
      $nombre           = trim($_POST['nombre'] ?? '');
      $precioCompra     = isset($_POST['precioCompra']) ? (float)$_POST['precioCompra'] : null; // <- NUEVO
      $precioVenta      = ($_POST['precioVenta'] !== '' ? (float)$_POST['precioVenta'] : null);
      $fechaVencimiento = ($_POST['fechaVencimiento'] ?? '') ?: null;

      if ($idCategoria <= 0 || $nombre === '') {
        throw new InvalidArgumentException('Nombre y categoría son obligatorios.');
      }

      // Si no mandaron precioVenta, lo calculamos (20% sobre compra)
      if ($precioVenta === null && $precioCompra !== null) {
        $precioVenta = round(max(0.01, $precioCompra * 1.20), 2);
      }

      // Se crea con stock=0 (el stock entra por la compra)
      // Asegúrate de tener los require de ModelProducto/DAOProducto arriba en tu index.
      $p = new ModelProducto(
        null,
        $idCategoria,
        $nombre,
        null,
        0,
        $precioVenta,        // puede ser null; tu DAOProducto.create debe manejarlo
        $fechaVencimiento,   // NULL, '0000-00-00' o fecha real
        'Activo'
      );
      $idNuevo = DAOProducto::create($p);

      $manejaFV = ($fechaVencimiento !== null && $fechaVencimiento !== '' && $fechaVencimiento !== '0000-00-00');

      echo json_encode([
        'ok' => true,
        'producto' => [
          'id'          => (int)$idNuevo,
          'nombre'      => $nombre,
          'idCategoria' => $idCategoria,
          'precioVenta' => $precioVenta,   // devolvemos el PV definitivo (si quedó)
          'manejaFV'    => $manejaFV,
        ],
      ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      http_response_code(400);
      echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
  }

  // ===== Ver detalle de compra (AJAX JSON para el modal)
  // Soporta ambos alias: 'detalle' (usado por JS) y 'show' (compatibilidad)
  if (($_SERVER['REQUEST_METHOD'] === 'GET') && ($action === 'detalle' || $action === 'show')) {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    try {
      require_can('compras.view');
      $idCompra = (int)($_GET['id'] ?? 0);
      if ($idCompra <= 0) throw new InvalidArgumentException('ID de compra inválido.');

      $det = DAOCompra::detalle($idCompra); // ['cabecera'=>..., 'items'=>...]
      echo json_encode(['ok' => true] + $det, JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      http_response_code(400);
      echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
  }
}

/* =========================
   Rutas: VENTAS
   ========================= */
if ($controller === 'venta') {
  if (!$action) $action = 'index';

  // LISTA / NUEVA VENTA
  if ($action === 'index') {
    require_can_page('ventas.view'); // si usas permisos

    // Traer TODOS los productos (activos e inactivos) para construir window.PROD_ESTADO en la vista.
    // El datalist en pages/Venta.php ya muestra SOLO los Activos.
    require_once __DIR__ . '/assets/config/conexion.php';
    $productos = [];
    if (isset($conexion) && $conexion instanceof mysqli) {
      $qry = "SELECT idProducto, nombre, precioVenta, estado FROM producto";
      if ($rs = $conexion->query($qry)) {
        $productos = $rs->fetch_all(MYSQLI_ASSOC);
      }
    }

    require_once __DIR__ . '/daos/DAOVenta.php';
    $ventas = DAOVenta::ultimas();

    require __DIR__ . '/pages/Venta.php';
    exit;
  }

  // GUARDAR VENTA
  if ($action === 'store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
      require_once __DIR__ . '/models/ModelVenta.php';
      require_once __DIR__ . '/daos/DAOVenta.php';

      $idUsuario = (int)($_SESSION['idUsuario'] ?? 0);

      // Parseo + validaciones básicas desde el modelo
      $venta = ModelVenta::fromPost($_POST, $idUsuario);

      // El DAO hace las validaciones de Activo + normalización de precios + transacción completa
      $out = DAOVenta::registrarConFactura($idUsuario, $venta->items);

      $_SESSION['flash_success'] = "¡Venta #{$out['idVenta']} registrada! Factura: {$out['numeroFactura']}";
      header("Location: index.php?controller=venta&action=index");
      exit;

    } catch (Throwable $e) {
      $_SESSION['flash_error'] = $e->getMessage();
      header("Location: index.php?controller=venta&action=index");
      exit;
    }
  }

  // DETALLE (para el modal de la vista)
  if ($action === 'detalle') {
    header('Content-Type: text/html; charset=utf-8');
    $id = (int)($_GET['id'] ?? 0);

    require_once __DIR__ . '/daos/DAOVenta.php';
    $venta = DAOVenta::obtenerDetalle($id);

    if (!$venta) {
      echo "<div class='alert alert-warning text-center mb-0'>No se encontró la venta.</div>";
      exit;
    }

    echo "<div class='mb-2 small text-muted'>
            Venta #{$venta['encabezado']['idVenta']} — Fecha: " . htmlspecialchars($venta['encabezado']['fechaVenta']) . "
          </div>";

    echo "<table class='table table-sm table-bordered mb-2'>
            <thead class='table-light'>
              <tr>
                <th>Producto</th>
                <th class='text-center'>Cant.</th>
                <th class='text-end'>Precio U.</th>
                <th class='text-end'>Subtotal</th>
              </tr>
            </thead>
            <tbody>";
    foreach ($venta['detalle'] as $d) {
      echo "<tr>
              <td>" . htmlspecialchars($d['nombreProducto']) . "</td>
              <td class='text-center'>" . (int)$d['cantidad'] . "</td>
              <td class='text-end'>$" . number_format((float)$d['precio'], 2) . "</td>
              <td class='text-end'>$" . number_format((float)$d['subtotal'], 2) . "</td>
            </tr>";
    }
    echo "</tbody></table>";

    echo "<div class='text-end fw-bold'>
            Total: $" . number_format((float)$venta['encabezado']['totalVenta'], 2) . "
          </div>";

    echo "<div class='text-end mt-3'>
            <a class='btn btn-sm btn-warning' target='_blank' rel='noopener'
               href='reports/factura.php?idVenta=" . (int)$venta['encabezado']['idVenta'] . "'>
               <i class='fas fa-file-invoice'></i> Imprimir factura
            </a>
          </div>";
    exit;
  }
}


/* =========================
   Rutas: INVENTARIO
   ========================= */
if ($controller === 'inventario') {
  $ctl = 'inventario';
  if (!$action) $action = 'index';

  // JSON: Kardex por producto
  if ($action === 'kardex') {
    // ¡Muy importante!: nada de echo/HTML antes de esto
    header('Content-Type: application/json; charset=utf-8');
    try {
      $idProducto = (int)($_GET['idProducto'] ?? 0);
      if ($idProducto <= 0) {
        echo json_encode(['ok' => true, 'rows' => []]);
        exit;
      }
      $dao = new DAOInventario($conexion);
      $rows = $dao->kardex($idProducto);
      echo json_encode(['ok' => true, 'rows' => $rows], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      http_response_code(500);
      echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
  }

  if ($action === 'index') {
    $dao = new DAOInventario($conexion);
    $dao->index();
    exit;
  }

  if ($action === 'updateCompra' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $idInv = (int)($_POST['idInventario'] ?? 0);
    $pc    = (float)str_replace(',', '.', trim($_POST['precioCompra'] ?? '0'));
    $dao   = new DAOInventario($conexion);
    [$ok, $err] = $dao->updatePrecioCompra($idInv, $pc);
    $_SESSION['flash_success'] = $ok ? 'Precio de compra actualizado.' : ('No se pudo actualizar el precio de compra.' . ($err ? " Detalle: $err" : ''));
    header("Location: index.php?controller=inventario&action=index");
    exit;
  }
}

/* =========================
   Rutas: REPORTES (Ventas)
   ========================= */
if ($controller === 'reportes') {
  if (!$action) $action = 'ventasResumen';

  // Página HTML: Ventas Totales
  if ($action === 'ventasResumen') {
    $title = 'Reporte · Ventas Totales';
    $useJqueryDataTables = true;

    ob_start();
    require __DIR__ . '/pages/VentasResumen.php';
    $content = ob_get_clean();

    require __DIR__ . '/elements/sbadmin_layout.php';
    exit;
  }

  // API JSON: Ventas Totales
  if ($action === 'ventasResumenApi') {
    header('Content-Type: application/json; charset=utf-8');
    date_default_timezone_set('America/El_Salvador');

    $range = $_GET['range'] ?? 'this_month';
    $start = $_GET['start'] ?? null;
    $end   = $_GET['end']   ?? null;

    $resolver = function(string $range, ?string $start, ?string $end): array {
      if ($range==='today') {
        $s = date('Y-m-d 00:00:00'); $e = date('Y-m-d 00:00:00', strtotime('+1 day'));
      } elseif ($range==='this_week') {
        $m = date('Y-m-d 00:00:00', strtotime('monday this week'));
        $s = $m; $e = date('Y-m-d 00:00:00', strtotime($m.' +7 days'));
      } elseif ($range==='this_month') {
        $f = date('Y-m-01 00:00:00'); $s = $f; $e = date('Y-m-d 00:00:00', strtotime($f.' +1 month'));
      } else {
        $s = ($start ? $start.' 00:00:00' : date('Y-m-d 00:00:00'));
        $e = ($end   ? date('Y-m-d 00:00:00', strtotime($end.' +1 day'))
                     : date('Y-m-d 00:00:00', strtotime('+1 day')));
      }
      return [$s,$e];
    };

    [$s,$e] = $resolver($range,$start,$end);

    require_once __DIR__ . '/daos/DAOVentasReporte.php';
    try {
      $total  = DAOVentasReporte::totales($s,$e);
      $porDia = DAOVentasReporte::porDia($s,$e);
      echo json_encode(['ok'=>true,'range'=>$range,'start'=>$s,'end'=>$e,'total'=>$total,'porDia'=>$porDia]);
    } catch (Throwable $ex) {
      http_response_code(500);
      echo json_encode(['ok'=>false,'error'=>$ex->getMessage()]);
    }
    exit;
  }

  // Página HTML: Ganancias y Utilidades
  if ($action === 'reporteGanancias') {
    $isReporte = true;
    $isGanancias = true;
    $title = 'Reporte · Ganancias y Utilidades';
    $useJqueryDataTables = true;

    ob_start();
    require __DIR__ . '/pages/ReporteGanancias.php';
    $content = ob_get_clean();

    require __DIR__ . '/elements/sbadmin_layout.php';
    exit;
  }

  // API JSON: Ganancias y Utilidades  👇 (ahora DENTRO)
  if ($action === 'reporteGananciasApi') {
    header('Content-Type: application/json; charset=utf-8');
    date_default_timezone_set('America/El_Salvador');

    $desde   = $_GET['desde']   ?? date('Y-m-01');
    $hasta   = $_GET['hasta']   ?? date('Y-m-d');
    $dataset = $_GET['dataset'] ?? 'kpis'; // kpis|porDia|porSemana|porMes|topProductos
    $lim     = isset($_GET['lim']) ? (int)$_GET['lim'] : 10;

    require_once __DIR__ . '/assets/config/conexion.php'; // $conexion (mysqli)
    require_once __DIR__ . '/daos/GananciasDao.php';
    $dao = new GananciasDao($conexion);

    try {
      switch ($dataset) {
        case 'kpis':        $data = $dao->kpis($desde,$hasta); break;
        case 'porDia':      $data = $dao->porDia($desde,$hasta); break;
        case 'porSemana':   $data = $dao->porSemana($desde,$hasta); break;
        case 'porMes':      $data = $dao->porMes($desde,$hasta); break;
        case 'topProductos':$data = $dao->topProductos($desde,$hasta,$lim); break;
        case 'porVenta':
  $data = $dao->porVentaRango($desde, $hasta);
  break;

case 'porVentaDia':
  $fecha = $_GET['fecha'] ?? null;
  if (!$fecha) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'fecha requerida']); exit; }
  $data = $dao->porVentaDia($fecha);
  break;

        default:
          http_response_code(400);
          echo json_encode(['ok'=>false,'error'=>'dataset inválido']); exit;
      }
      echo json_encode(['ok'=>true,'desde'=>$desde,'hasta'=>$hasta,'dataset'=>$dataset,'data'=>$data]);
    } catch (Throwable $ex) {
      http_response_code(500);
      echo json_encode(['ok'=>false,'error'=>$ex->getMessage()]);
    }
    exit;
  }

   /* =========================
     Página HTML: Compras por proveedor
     ========================= */
  if ($action === 'reporteComprasProveedor') {
    $isReporte = true;
    $isComprasProveedor = true;              // para marcar el menú activo si quieres
    $title = 'Reporte · Compras por proveedor';
    $useJqueryDataTables = true;

    ob_start();
    require __DIR__ . '/pages/ReporteComprasProveedor.php';
    $content = ob_get_clean();

    require __DIR__ . '/elements/sbadmin_layout.php';
    exit;
  }

  /* =========================
     API JSON: Compras por proveedor
     ========================= */
  if ($action === 'reporteComprasProveedorApi') {
    header('Content-Type: application/json; charset=utf-8');
    require_once __DIR__ . '/assets/config/conexion.php'; // $conexion (mysqli)
    require_once __DIR__ . '/daos/ReporteComprasProveedorDao.php';

    $start   = $_GET['start']   ?? null;     // 'YYYY-MM-DD'
    $end     = $_GET['end']     ?? null;     // 'YYYY-MM-DD'
    $dataset = $_GET['dataset'] ?? 'resumen';// 'resumen' | 'detalle'

    try {
      $dao = new ReporteComprasProveedorDao($conexion);

      if ($dataset === 'detalle') {
        $idProveedor = (int)($_GET['idProveedor'] ?? 0);
        if ($idProveedor <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'idProveedor requerido']); exit; }
        $data = $dao->detalleProveedor($idProveedor, $start, $end);
        echo json_encode(['ok'=>true, 'data'=>$data]); exit;
      }

      // resumen
      $data = $dao->resumenProveedor($start, $end);
      echo json_encode(['ok'=>true, 'data'=>$data]);
    } catch (Throwable $ex) {
      http_response_code(500);
      echo json_encode(['ok'=>false,'error'=>$ex->getMessage()]);
    }
    exit;
  }


  // Página HTML: Ganancias y Utilidades
  if ($action === 'reporteGanancias') {
    $isReporte = true;
    $isGanancias = true;
    $title = 'Reporte · Ganancias y Utilidades';
    $useJqueryDataTables = true;

    ob_start();
    require __DIR__ . '/pages/ReporteGanancias.php';
    $content = ob_get_clean();

    require __DIR__ . '/elements/sbadmin_layout.php';
    exit;
  }

  // API JSON: Ganancias y Utilidades  👇 (ahora DENTRO)
  if ($action === 'reporteGananciasApi') {
    header('Content-Type: application/json; charset=utf-8');
    date_default_timezone_set('America/El_Salvador');

    $desde   = $_GET['desde']   ?? date('Y-m-01');
    $hasta   = $_GET['hasta']   ?? date('Y-m-d');
    $dataset = $_GET['dataset'] ?? 'kpis'; // kpis|porDia|porSemana|porMes|topProductos
    $lim     = isset($_GET['lim']) ? (int)$_GET['lim'] : 10;

    require_once __DIR__ . '/assets/config/conexion.php'; // $conexion (mysqli)
    require_once __DIR__ . '/daos/GananciasDao.php';
    $dao = new GananciasDao($conexion);

    try {
      switch ($dataset) {
        case 'kpis':        $data = $dao->kpis($desde,$hasta); break;
        case 'porDia':      $data = $dao->porDia($desde,$hasta); break;
        case 'porSemana':   $data = $dao->porSemana($desde,$hasta); break;
        case 'porMes':      $data = $dao->porMes($desde,$hasta); break;
        case 'topProductos':$data = $dao->topProductos($desde,$hasta,$lim); break;
        case 'porVenta':
  $data = $dao->porVentaRango($desde, $hasta);
  break;

case 'porVentaDia':
  $fecha = $_GET['fecha'] ?? null;
  if (!$fecha) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'fecha requerida']); exit; }
  $data = $dao->porVentaDia($fecha);
  break;

        default:
          http_response_code(400);
          echo json_encode(['ok'=>false,'error'=>'dataset inválido']); exit;
      }
      echo json_encode(['ok'=>true,'desde'=>$desde,'hasta'=>$hasta,'dataset'=>$dataset,'data'=>$data]);
    } catch (Throwable $ex) {
      http_response_code(500);
      echo json_encode(['ok'=>false,'error'=>$ex->getMessage()]);
    }
    exit;
  }



// =========================
// API JSON: Flujo de caja
// =========================
if ($action === 'reporteFlujoCajaApi') {
  header('Content-Type: application/json; charset=utf-8');
  require_once __DIR__ . '/assets/config/conexion.php';
  require_once __DIR__ . '/daos/FlujoCajaDao.php';

  date_default_timezone_set('America/El_Salvador');

  $start = $_GET['start'] ?? date('Y-m-01');
  $end   = $_GET['end']   ?? date('Y-m-d');

  // Normalizo a [start 00:00:00, end +1d 00:00:00)
  $s = $start . ' 00:00:00';
  $e = date('Y-m-d 00:00:00', strtotime($end . ' +1 day'));

  $dao = new FlujoCajaDao($conexion);

  // Detalle del “+”
  if (($_GET['dataset'] ?? '') === 'detalleDia') {
    $fecha = $_GET['fecha'] ?? null;
    if (!$fecha) { echo json_encode(['ok'=>false,'error'=>'fecha requerida']); exit; }
    try {
      $data = $dao->detalleDia($fecha);
      echo json_encode(['ok'=>true,'data'=>$data]); exit;
    } catch(Throwable $ex) {
      http_response_code(500);
      echo json_encode(['ok'=>false,'error'=>$ex->getMessage()]); exit;
    }
  }

  // Resumen
  try {
    $tot   = $dao->totales($s,$e);
    $rows  = $dao->porDia($s,$e);
    echo json_encode([
      'ok' => true,
      'ventas_total'  => $tot['ventas_total'],
      'compras_total' => $tot['compras_total'],
      'rows'          => $rows
    ]);
  } catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$ex->getMessage()]);
  }
  exit;
}


if ($action === 'reporteFlujoCaja') {
  $isReporte = true;
  $title = 'Reporte · Flujo de caja (Ventas vs Compras)';
  $useJqueryDataTables = true;

  ob_start();
  require __DIR__ . '/pages/ReporteFlujoCaja.php'; // ← este archivo debe existir
  $content = ob_get_clean();

  require __DIR__ . '/elements/sbadmin_layout.php';
  exit;
}





  // Página HTML: Bajo movimiento
if ($action === 'reporteBajoMovimiento') {
  $isReporte = true;
    $isBajoMovimiento = true;
  $title = 'Reporte · Productos de bajo movimiento';
  $useJqueryDataTables = true;

  ob_start();
  require __DIR__ . '/pages/ReporteBajoMovimiento.php';
  $content = ob_get_clean();

  require __DIR__ . '/elements/sbadmin_layout.php';
  exit;
}

if ($action === 'reporteBajoMovimientoApi') {
  header('Content-Type: application/json; charset=utf-8');
  require_once __DIR__ . '/assets/config/conexion.php';
  require_once __DIR__ . '/daos/ReporteBajoMovimientoDao.php';

  $dias = isset($_GET['dias']) ? (int)$_GET['dias'] : 60;
  $min  = isset($_GET['min'])  ? (int)$_GET['min']  : 2;

  try {
    $dao  = new ReporteBajoMovimientoDao($conexion);
    $data = $dao->bajoMovimiento($dias, $min);
    $best = $dao->masVendido($dias);            // << NUEVO

    echo json_encode(['ok'=>true, 'dias'=>$dias, 'min'=>$min, 'data'=>$data, 'bestSeller'=>$best]); // << NUEVO
  } catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false, 'error'=>$e->getMessage()]);
  }
  exit;
}

  // 404 del bloque reportes
  http_response_code(404); echo "Acción no encontrada"; exit;
}

// ====== DASHBOARD (HTML principal por defecto) ======
?>

<?php
$isUsuario   = ($controller === 'usuario');
$isRol       = ($controller === 'rol');
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Licoreria Mamá Fina</title>

    <!-- Bootstrap CSS (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />

    <!-- Simple Datatables CSS -->
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />

    <!-- SB Admin / estilos propios -->
    <link href="assets/css/styles.css" rel="stylesheet" />

    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" referrerpolicy="no-referrer" />
  </head>
  <body class="sb-nav-fixed">
    <?php
      // Variables para resaltar el menú activo por controller/action
      $ctl = $_GET['controller'] ?? '';
      $act = $_GET['action'] ?? '';
    ?>

    <!-- TOPBAR -->
    <nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark">
      <a class="navbar-brand ps-3" href="index.php">Licoreria Mamá Fina</a>

      <!-- Botón para colapsar el sidenav -->
      <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle">
        <i class="fas fa-bars"></i>
      </button>

      <!-- Espaciador -->
      <form class="d-none d-md-inline-block form-inline ms-auto me-0 me-md-3 my-2 my-md-0"><div class="input-group"></div></form>

      <!-- Usuario (solo icono; nombre/rol dentro del dropdown) -->
      <ul class="navbar-nav ms-auto ms-md-0 me-3 me-lg-4">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center" id="userDropdown" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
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
            <li><hr class="dropdown-divider"></li>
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
      <!-- SIDENAV -->
      <div id="layoutSidenav_nav">
        <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
          <div class="sb-sidenav-menu">
            <div class="nav">
              <img src="./assets/img/logo.jpg" alt="Logo" class="img-fluid rounded-circle mb-2 d-block mx-auto"
                   style="width:80px;height:80px;object-fit:cover;border:1px solid #fff;" />
              <div class="sb-sidenav-menu-heading"></div>

              <a class="nav-link fw-bold text-white <?= ($ctl==='' ? 'active' : '') ?>" href="index.php">
                <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt text-white"></i></div>
                INICIO
              </a>

              <!-- Grupo colapsable: Usuarios -->
              <a class="nav-link collapsed fw-bold text-white" href="#" data-bs-toggle="collapse" data-bs-target="#collapseUsuario"
                 aria-expanded="false" aria-controls="collapseUsuario">
                <div class="sb-nav-link-icon"><i class="fas fa-users text-white"></i></div>
                Usuarios
                <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down text-white"></i></div>
              </a>
              <div class="collapse" id="collapseUsuario" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">
                <nav class="sb-sidenav-menu-nested nav">
                  <a class="nav-link fw-bold text-white" href="index.php?controller=rol&action=index">
                    <div class="sb-nav-link-icon"><i class="fas fa-user-shield text-white"></i></div>
                    Roles
                  </a>
                  <a class="nav-link fw-bold text-white <?= $isUsuario ? 'active' : '' ?>" href="index.php?controller=usuario&action=index">
                    <div class="sb-nav-link-icon"><i class="fas fa-user text-white"></i></div>
                    Usuario
                  </a>
                </nav>
              </div>

              <!-- Proveedores -->
              <a class="nav-link fw-bold text-white <?= ($ctl==='proveedor' ? 'active' : '') ?>" href="index.php?controller=proveedor&action=index">
                <div class="sb-nav-link-icon"><i class="fas fa-truck text-white"></i></div>
                Proveedores
              </a>

              <!-- Productos (colapsable) -->
              <a class="nav-link collapsed fw-bold text-white" href="#" data-bs-toggle="collapse" data-bs-target="#collapseProductos"
                 aria-expanded="false" aria-controls="collapseProductos">
                <div class="sb-nav-link-icon"><i class="fas fa-wine-bottle text-white"></i></div>
                Productos
                <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down text-white"></i></div>
              </a>
              <div class="collapse" id="collapseProductos" aria-labelledby="headingTwo" data-bs-parent="#sidenavAccordion">
                <nav class="sb-sidenav-menu-nested nav">
                  <a class="nav-link fw-bold text-white <?= ($ctl==='categoria' ? 'active' : '') ?>" href="index.php?controller=categoria&action=index">
                    <div class="sb-nav-link-icon"><i class="fas fa-tags text-white"></i></div>
                    Categoría
                  </a>
                  <a class="nav-link fw-bold text-white <?= ($curr === 'producto') ? 'active' : '' ?>" href="index.php?controller=producto&action=index">
                  <div class="sb-nav-link-icon"><i class="fas fa-wine-glass text-white"></i></div>Producto
                </a>
                </nav>
              </div>

              <!-- Compras -->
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

             <!-- Reportes (colapsable) -->
<a class="nav-link collapsed fw-bold text-white" href="#"
   data-bs-toggle="collapse" data-bs-target="#collapseReportes"
   aria-expanded="<?= ($ctl==='reportes' ? 'true' : 'false') ?>" aria-controls="collapseReportes">
  <div class="sb-nav-link-icon"><i class="fas fa-file-invoice text-white"></i></div>
  Reportes
  <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down text-white"></i></div>
</a>

<div class="collapse <?= ($ctl==='reportes' ? 'show' : '') ?>" id="collapseReportes" data-bs-parent="#sidenavAccordion">
  <nav class="sb-sidenav-menu-nested nav">
    <a class="nav-link fw-bold text-white <?= ($ctl==='reportes' && $act==='ventasResumen') ? 'active' : '' ?>"
       href="index.php?controller=reportes&action=ventasResumen">
      <div class="sb-nav-link-icon"><i class="fas fa-chart-line text-white"></i></div>
      Ventas Totales
    </a>
    <a class="nav-link fw-bold text-white <?= ($ctl==='reportes' && $act==='reporteGanancias') ? 'active' : '' ?>"
   href="index.php?controller=reportes&action=reporteGanancias">
   <div class="sb-nav-link-icon"><i class="fas fa-dollar-sign text-white"></i></div>
   Ganancias y Utilidades
</a>

<a class="nav-link fw-bold text-white <?= ($ctl==='reportes' && $act==='reporteBajoMovimiento') ? 'active' : '' ?>"
   href="index.php?controller=reportes&action=reporteBajoMovimiento">
  <div class="sb-nav-link-icon"><i class="fas fa-box-open text-white"></i></div>
  Bajo movimiento
</a>
<a class="nav-link fw-bold text-white <?= !empty($isFlujoCaja) ? 'active' : '' ?>"
   href="index.php?controller=reportes&action=reporteFlujoCaja">
  <div class="sb-nav-link-icon"><i class="fas fa-exchange-alt text-white"></i></div>
  Flujo de caja
</a>
<a class="nav-link fw-bold text-white <?= ($ctl==='reportes' && $act==='reporteComprasProveedor') ? 'active' : '' ?>"
   href="index.php?controller=reportes&action=reporteComprasProveedor">
  <div class="sb-nav-link-icon"><i class="fas fa-box-open text-white"></i></div>
  Compras por proveedor
</a>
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

      <!-- CONTENIDO -->
      <div id="layoutSidenav_content">
        <main>
          <div class="container-fluid px-4">
            <h1 class="mt-4">INICIO</h1>
            <ol class="breadcrumb mb-4">
              <li class="breadcrumb-item active">Bienvenido al sistema de gestión de Licorería Mamá Fina</li>
            </ol>
          </div>
        </main>
        <footer class="py-4 bg-light mt-auto">
          <div class="container-fluid px-4">
            <div class="d-flex align-items-center justify-content-between small">
              <div class="text-muted">Copyright &copy; Licorería Mamá Fina 2025 · Todos los derechos reservados</div>
              <div><a href="#">Politica</a> &middot; <a href="#">Terminos &amp; Condiciones</a></div>
            </div>
          </div>
        </footer>
      </div>
    </div>

    <!-- MODAL: Abrir factura por ID de venta -->
    <div class="modal fade" id="modalAbrirFactura" tabindex="-1" aria-labelledby="modalAbrirFacturaLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form onsubmit="event.preventDefault(); abrirFacturaPorId();">
            <div class="modal-header bg-dark text-white">
              <h5 class="modal-title" id="modalAbrirFacturaLabel">
                <i class="fas fa-file-invoice me-2"></i>Abrir factura
              </h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
              <label class="form-label">ID de venta</label>
              <input type="number" min="1" class="form-control" id="inpFacturaIdVenta" placeholder="Ej: 123" required>
              <div class="form-text">Se abrirá el PDF de la factura para esa venta.</div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
              <button type="submit" class="btn btn-warning">
                <i class="fas fa-file-invoice me-1"></i>Abrir factura
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="assets/js/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js" crossorigin="anonymous"></script>
    <script src="assets/js/datatables-simple-demo.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/menu.js"></script>

    <script>
      function abrirFacturaPorId(){
        var el = document.getElementById('inpFacturaIdVenta');
        var id = parseInt(el.value || '0', 10);
        if (!id || id <= 0) { el.focus(); return; }
        window.open('reports/factura.php?idVenta=' + encodeURIComponent(id), '_blank', 'noopener');
        var modal = bootstrap.Modal.getInstance(document.getElementById('modalAbrirFactura'));
        modal && modal.hide();
      }
    </script>
  </body>
</html>
