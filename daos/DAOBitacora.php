<?php
// daos/DAOBitacora.php
@session_start();

require_once __DIR__ . '/../assets/config/conexion.php';
require_once __DIR__ . '/../assets/config/auth.php';

class DAOBitacora
{
  /* ===== Registrar eventos en bitácora (LOGIN, LOGOUT, etc.) ===== */
  public static function registrar(
    int $idUsuario,
    string $accion,
    string $modulo,
    string $descripcion = '',
    ?string $ip = null,
    ?string $navegador = null
  ): bool {
    require_can('bitacora.create'); // ajusta al permiso que uses para escribir
    global $conexion;

    $ip        = $ip        ?? ($_SERVER['REMOTE_ADDR']     ?? '');
    $navegador = $navegador ?? ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $accion    = trim($accion);
    $modulo    = trim($modulo);

    $sql = "INSERT INTO bitacora
              (idUsuario, accion, modulo, descripcion, fechaAccion, ipUsuario, navegador)
            VALUES
              (?, ?, ?, ?, NOW(), ?, ?)";
    $st  = $conexion->prepare($sql);
    if (!$st) return false;
    $st->bind_param('isssss', $idUsuario, $accion, $modulo, $descripcion, $ip, $navegador);
    return $st->execute();
  }

  /* ======================== Helpers ======================== */

  /** Normaliza fechas: admite dd/mm/yyyy o yyyy-mm-dd (con o sin hora) */
  private static function normFecha(?string $d): ?string {
    $d = trim((string)$d);
    if ($d === '' || strtoupper($d) === 'NULL') return null;
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $d, $m)) return "{$m[3]}-{$m[2]}-{$m[1]}";
    if (preg_match('/^\d{4}-\d{2}-\d{2}(?:\s+\d{2}:\d{2}:\d{2})?$/', $d)) return $d;
    return null;
  }

  /** Columnas permitidas para ORDER BY (por índice, estilo DataTables) */
  private static function columnasOrden(): array {
    return [
      0 => 'b.idBitacora',
      1 => 'b.idUsuario',
      2 => 'b.accion',
      3 => 'b.modulo',
      4 => 'b.descripcion',
      5 => 'b.fechaAccion',
      6 => 'b.ipUsuario',
      7 => 'b.navegador',
      8 => 'u.nombre',
      9 => 'u.apellido',
    ];
  }

  /* =================== Listado simple (sin paginar) =================== */
  public static function all(array $f = []): array {
    require_can('bitacora.view');
    global $conexion;

    $desde    = self::normFecha($f['desde']   ?? null);
    $hasta    = self::normFecha($f['hasta']   ?? null);
    $usuario  = (int)($f['usuario'] ?? ($f['idUsuario'] ?? 0));
    $modulo   = trim((string)($f['modulo'] ?? ''));
    $accion   = trim((string)($f['accion'] ?? ''));
    $q        = trim((string)($f['q'] ?? ''));

    $sql = "SELECT
              b.idBitacora, b.idUsuario, b.accion, b.modulo, b.descripcion,
              b.fechaAccion, b.ipUsuario, b.navegador,
              u.nombre AS usuNombre, u.apellido AS usuApellido
            FROM bitacora b
       LEFT JOIN usuario  u ON u.idUsuario = b.idUsuario
           WHERE 1=1";
    $binds = []; $types = '';

    if ($desde)   { $sql .= " AND b.fechaAccion >= CONCAT(?, ' 00:00:00')"; $binds[]=$desde; $types.='s'; }
    if ($hasta)   { $sql .= " AND b.fechaAccion <= CONCAT(?, ' 23:59:59')"; $binds[]=$hasta; $types.='s'; }
    if ($usuario) { $sql .= " AND b.idUsuario = ?";                         $binds[]=$usuario; $types.='i'; }

    // Comparación tolerante a mayúsculas/espacios
    if ($modulo !== '') { $sql .= " AND LOWER(TRIM(b.modulo)) = LOWER(TRIM(?))"; $binds[]=$modulo;  $types.='s'; }
    if ($accion !== '') { $sql .= " AND LOWER(TRIM(b.accion)) = LOWER(TRIM(?))"; $binds[]=$accion;  $types.='s'; }

    // Buscador: ahora incluye módulo, acción y nombre completo de usuario
    if ($q !== '') {
      $qLike = '%'.str_replace(['\\','%','_'], ['\\\\','\%','\_'], $q).'%';
      $sql  .= " AND (
                  b.descripcion LIKE ? ESCAPE '\\\\'
               OR b.navegador   LIKE ? ESCAPE '\\\\'
               OR b.ipUsuario   LIKE ? ESCAPE '\\\\'
               OR b.modulo      LIKE ? ESCAPE '\\\\'
               OR b.accion      LIKE ? ESCAPE '\\\\'
               OR CONCAT(COALESCE(u.nombre,''),' ',COALESCE(u.apellido,'')) LIKE ? ESCAPE '\\\\'
               )";
      array_push($binds, $qLike, $qLike, $qLike, $qLike, $qLike, $qLike);
      $types .= 'ssssss';
    }

    $sql .= " ORDER BY b.idBitacora DESC LIMIT 1000";

    if ($types !== '') {
      $st = $conexion->prepare($sql);
      if (!$st) return [];
      $st->bind_param($types, ...$binds);
      $st->execute();
      $rs = $st->get_result();
    } else {
      $rs = $conexion->query($sql);
    }

    return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
  }

  /* =================== Server-side estilo DataTables (opcional) =================== */
  public static function listDataTable(array $p): array {
    require_can('bitacora.view');
    global $conexion;

    $desde    = self::normFecha($p['desde']   ?? null);
    $hasta    = self::normFecha($p['hasta']   ?? null);
    $usuario  = (int)($p['usuario'] ?? ($p['idUsuario'] ?? 0));
    $modulo   = trim((string)($p['modulo'] ?? ''));
    $accion   = trim((string)($p['accion'] ?? ''));
    $q        = trim((string)($p['q'] ?? ''));

    $start  = max(0, (int)($p['start']  ?? 0));
    $length = (int)($p['length'] ?? 25);
    if ($length < 1 || $length > 500) $length = 25;

    $ordCols = self::columnasOrden();
    $ordIdx  = isset($p['order'][0]['column']) ? (int)$p['order'][0]['column'] : 5;
    $ordDir  = strtolower($p['order'][0]['dir'] ?? 'desc');
    $ordDir  = ($ordDir === 'asc') ? 'ASC' : 'DESC';
    $orderBy = $ordCols[$ordIdx] ?? 'b.fechaAccion';

    $select = "SELECT
                b.idBitacora, b.idUsuario, b.accion, b.modulo, b.descripcion,
                b.fechaAccion, b.ipUsuario, b.navegador,
                u.nombre AS usuNombre, u.apellido AS usuApellido
              FROM bitacora b
         LEFT JOIN usuario  u ON u.idUsuario = b.idUsuario
              WHERE 1=1";
    $binds = []; $types = '';

    if ($desde)   { $select .= " AND b.fechaAccion >= CONCAT(?, ' 00:00:00')"; $binds[]=$desde; $types.='s'; }
    if ($hasta)   { $select .= " AND b.fechaAccion <= CONCAT(?, ' 23:59:59')"; $binds[]=$hasta; $types.='s'; }
    if ($usuario) { $select .= " AND b.idUsuario = ?";                         $binds[]=$usuario; $types.='i'; }
    if ($modulo !== '') { $select .= " AND LOWER(TRIM(b.modulo)) = LOWER(TRIM(?))"; $binds[]=$modulo;  $types.='s'; }
    if ($accion !== '') { $select .= " AND LOWER(TRIM(b.accion)) = LOWER(TRIM(?))"; $binds[]=$accion;  $types.='s'; }

    if ($q !== '') {
      $qLike = '%'.str_replace(['\\','%','_'], ['\\\\','\%','\_'], $q).'%';
      $select .= " AND (
                      b.descripcion LIKE ? ESCAPE '\\\\'
                   OR b.navegador   LIKE ? ESCAPE '\\\\'
                   OR b.ipUsuario   LIKE ? ESCAPE '\\\\'
                   OR b.modulo      LIKE ? ESCAPE '\\\\'
                   OR b.accion      LIKE ? ESCAPE '\\\\'
                   OR CONCAT(COALESCE(u.nombre,''),' ',COALESCE(u.apellido,'')) LIKE ? ESCAPE '\\\\'
                   )";
      array_push($binds, $qLike, $qLike, $qLike, $qLike, $qLike, $qLike);
      $types .= 'ssssss';
    }

    $total = (int)($conexion->query("SELECT COUNT(*) c FROM bitacora")->fetch_assoc()['c'] ?? 0);

    $sqlData   = $select . " ORDER BY {$orderBy} {$ordDir} LIMIT ?, ?";
    $bindsData = $binds;  $typesData = $types . 'ii';
    $bindsData[] = $start; $bindsData[] = $length;

    $st = $conexion->prepare($sqlData);
    if (!$st) return ['data'=>[], 'recordsTotal'=>$total, 'recordsFiltered'=>0];
    $st->bind_param($typesData, ...$bindsData);
    $st->execute();
    $rs   = $st->get_result();
    $rows = $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];

    // recordsFiltered con los mismos filtros
    $countSql = "SELECT COUNT(*) c FROM ($select) x";
    $stc = $conexion->prepare($countSql);
    if ($stc) {
      $stc->bind_param($types, ...$binds);
      $stc->execute();
      $filtered = (int)($stc->get_result()->fetch_assoc()['c'] ?? 0);
    } else {
      $filtered = 0;
    }

    return ['data'=>$rows,'recordsTotal'=>$total,'recordsFiltered'=>$filtered];
  }

  /* =================== Catálogos para filtros =================== */
  public static function listModulos(): array {
    global $conexion;
    $rs = $conexion->query("SELECT DISTINCT TRIM(modulo) AS modulo
                              FROM bitacora
                             WHERE TRIM(modulo) <> ''
                             ORDER BY modulo ASC");
    return $rs ? array_map(fn($r)=>$r['modulo'], $rs->fetch_all(MYSQLI_ASSOC)) : [];
  }

  public static function listAcciones(): array {
    global $conexion;
    $rs = $conexion->query("SELECT DISTINCT TRIM(accion) AS accion
                              FROM bitacora
                             WHERE TRIM(accion) <> ''
                             ORDER BY accion ASC");
    return $rs ? array_map(fn($r)=>$r['accion'], $rs->fetch_all(MYSQLI_ASSOC)) : [];
  }

  public static function listUsuariosLight(): array {
    global $conexion;
    $sql = "SELECT u.idUsuario,
                   CONCAT(COALESCE(u.nombre,''),' ',COALESCE(u.apellido,'')) AS nombre
              FROM usuario u
          ORDER BY nombre ASC";
    $rs  = $conexion->query($sql);
    return $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
  }

  /* =================== Endpoint usado por el front =================== */
  public static function search(array $filtros = []): array {
    $rows = self::all($filtros);
    return ['rows' => $rows, 'total' => count($rows)];
  }
}
