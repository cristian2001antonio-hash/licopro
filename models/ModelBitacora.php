<?php
// models/ModelBitacora.php

/**
 * Inserta un registro en bitacora.
 *
 * @param int         $idUsuario   ID del usuario (obligatorio en tu esquema)
 * @param string      $accion      Máx 50 (ej: 'Acceso', 'Actualización')
 * @param string|null $descripcion Texto libre (NULL permitido)
 * @param string|null $modulo      Máx 100 (NOT NULL en tu esquema). Si no se pasa, usa 'Sistema'
 *
 * @return bool  true si insertó; false si falló
 */
function insertarBitacora($idUsuario, $accion, $descripcion = null, $modulo = null)
{
    // Trae la conexión sin imprimir nada
    require_once __DIR__ . '/../assets/config/conexion.php';
     global $conexion;

    // ===== Normalización =====
    $idUsuario   = (int)$idUsuario;
    $fechaAccion = date('Y-m-d H:i:s');
    $ipUsuario   = obtenerIpCliente();
    $navegador   = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');

    // NO puede ser NULL según tu esquema → default seguro
    $modulo      = trim((string)($modulo ?? 'Sistema'));
    if ($modulo === '') { $modulo = 'Sistema'; }

    $accion      = trim((string)($accion ?? ''));
    $descripcion = ($descripcion !== null) ? (string)$descripcion : null;

    // ===== Ajuste a longitudes del esquema =====
    // bitacora.accion       VARCHAR(50)   NOT NULL
    // bitacora.modulo       VARCHAR(100)  NOT NULL
    // bitacora.navegador    VARCHAR(120)  NULL
    // bitacora.ipUsuario    VARCHAR(45)   NULL
    if (strlen($accion)    > 50)  { $accion    = mb_substr($accion,    0, 50); }
    if (strlen($modulo)    > 100) { $modulo    = mb_substr($modulo,    0, 100); }
    if (strlen($navegador) > 120) { $navegador = mb_substr($navegador, 0, 120); }
    if (strlen($ipUsuario) > 45)  { $ipUsuario = substr($ipUsuario, 0, 45); }

    // Validación mínima: tu columna idUsuario es NOT NULL y FK → debe ser > 0
    if ($idUsuario <= 0) {
        // Si quieres permitir logs “sistema”, cambia el esquema o crea un usuario especial (id=1)
        return false;
    }
    if ($accion === '') {
        $accion = 'Acción';
    }

    try {
        // Simple INSERT, sin tocar autocommit para no interferir con transacciones externas
        $sql = "INSERT INTO bitacora
                    (idUsuario, accion, modulo, descripcion, fechaAccion, ipUsuario, navegador)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        if (!$stmt = $conexion->prepare($sql)) {
            return false;
        }

        // bind_param requiere variables por referencia
        $stmt->bind_param(
            "issssss",
            $idUsuario,
            $accion,
            $modulo,
            $descripcion,   // puede ser NULL; MySQLi enviará '' si no usas tipos nativos. Si necesitas NULL real:
                            // usa $stmt->send_long_data() o cambia a PDO. Para la mayoría de casos, '' es aceptable.
            $fechaAccion,
            $ipUsuario,
            $navegador
        );

        return $stmt->execute() === true;
    } catch (Throwable $e) {
        // Si quieres, loguéalo en archivo
        return false;
    }
}

/* Helpers */
function obtenerIpCliente()
{
    // Intenta la IP pública más confiable (maneja listas X-Forwarded-For)
    $candidatos = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];
    foreach ($candidatos as $k) {
        if (!empty($_SERVER[$k])) {
            $ips = explode(',', $_SERVER[$k]);
            foreach ($ips as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
    }
    return '0.0.0.0';
}
