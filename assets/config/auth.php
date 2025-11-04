<?php
// assets/config/auth.php
@session_start();

/**
 * Normaliza el nombre del rol guardado en sesión.
 * Acepta varias variantes para evitar problemas de capitalización.
 */
function current_role(): string {
  $r = (string) ($_SESSION['rol'] ?? '');
  $r = trim(mb_strtolower($r));
  if ($r === 'administrador' || $r === 'admin')      return 'administrador';
  if ($r === 'trabajador'    || $r === 'empleado' || $r === 'operador') return 'trabajador';
  return $r; // por si en el futuro agregas más roles
}

function is_admin(): bool  { return current_role() === 'administrador'; }
function is_worker(): bool { return current_role() === 'trabajador'; }

/* ===================== Helpers 403 ===================== */
function abort_json_403(string $msg = 'Acceso restringido') {
  if (ob_get_length()) { @ob_clean(); }
  http_response_code(403);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
  exit;
}

function abort_html_403(string $msg = 'Acceso restringido') {
  if (ob_get_length()) { @ob_clean(); }
  http_response_code(403);
  echo "<!doctype html><meta charset='utf-8'><title>403</title>
        <div style='font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu;max-width:720px;margin:48px auto;padding:24px;border:1px solid #eee;border-radius:12px'>
          <h1 style='margin:0 0 12px;font-size:28px'>403 – Acceso restringido</h1>
          <p style='margin:0;color:#555'>".htmlspecialchars($msg, ENT_QUOTES, 'UTF-8')."</p>
        </div>";
  exit;
}

/* ===================== Autorización ===================== */
/**
 * Matriz simple de permisos por rol.
 * Abilidades usadas actualmente en el proyecto:
 *  - usuarios.view      → ver listado/detalles de usuarios
 *  - usuarios.manage    → crear/editar/activar/desactivar usuarios
 *  - catalogos.view     → ver catálogos (categorías, proveedores, productos)
 *  - producto.create    → crear productos
 *  - producto.manage    → editar/toggle/eliminar productos
 */
function can(string $ability): bool {
  $role = current_role();

  // El administrador puede todo
  if ($role === 'administrador') return true;

  // Permisos del trabajador (solo lo necesario)
  if ($role === 'trabajador') {
    static $allow = [
      // 'trabajador' puede operar compras/ventas (si quieres)
      'usuarios.view',    // puede entrar a la página de usuarios en modo lectura
      'catalogos.view',   // puede ver listados de catálogos
      'producto.create',  // puede crear productos
      'producto.manage',  // y también editarlos/activar/desactivar (según acordado)
      'compras.view', 
      'compras.realizar',
      'ventas.view',  
      'ventas.realizar',
      'facturas.view',
      // agrega aquí si más adelante habilitas otras acciones
      // 'ventas.realizar', 'compras.realizar', etc.
    ];
    return in_array($ability, $allow, true);
  }

  // Otros roles (si los hubiera) por defecto: sin permisos
  return false;
}

/** Devuelve true si el usuario tiene al menos una de las habilidades dadas. */
function can_any(array $abilities): bool {
  foreach ($abilities as $ab) if (can($ab)) return true;
  return false;
}

/* ============== Requisitos (abortan 403 si no cumple) ============== */
function require_can(string $ability) {
  if (!can($ability)) abort_json_403(); // para endpoints/AJAX
}

function require_can_page(string $ability) {
  if (!can($ability)) abort_html_403(); // para páginas normales
}

