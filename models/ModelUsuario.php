<?php
// models/ModelUsuario.php
class ModelUsuario {
  public ?int $idUsuario;
  public ?string $codigoUsu;
  public string $nombre;
  public string $apellido;
  public string $email;
  public string $contrasena;       // HASH (create/update)
  public ?string $fechaNacimiento; // 'YYYY-MM-DD' o null
  public ?string $dui;
  public ?string $telefono;
  public ?string $direccion;
  public int $idRol;
  public string $estado;

  public function __construct(
    ?int $idUsuario,
    ?string $codigoUsu,
    string $nombre,
    string $apellido,
    string $email,
    string $contrasena,
    ?string $fechaNacimiento,
    ?string $dui,
    ?string $telefono,
    ?string $direccion,
    int $idRol,
    string $estado = 'Activo'
  ) {
    $this->idUsuario       = $idUsuario;
    $this->codigoUsu       = $codigoUsu !== null ? trim($codigoUsu) : null;
    $this->nombre          = trim($nombre);
    $this->apellido        = trim($apellido);
    $this->email           = trim($email);
    $this->contrasena      = $contrasena;
    $this->fechaNacimiento = $fechaNacimiento ?: null;
    $this->dui             = $dui ? trim($dui) : null;
    $this->telefono        = $telefono ? trim($telefono) : null;
    $this->direccion       = $direccion ? trim($direccion) : null;
    $this->idRol           = (int)$idRol;
    $this->estado          = $estado;
  }
}
