<?php
// models/ModelProveedor.php
class ModelProveedor {
  public ?int $idProveedor;
  public string $nombre;
  public ?string $telefono;
  public ?string $direccion;
  public ?string $correo;
  public string $estado;

  public function __construct(
    ?int $idProveedor,
    string $nombre,
    ?string $telefono,
    ?string $direccion,
    ?string $correo,
    string $estado = 'Activo'
  ) {
    $this->idProveedor = $idProveedor;
    $this->nombre      = trim($nombre);
    $this->telefono    = $telefono ? trim($telefono) : null;
    $this->direccion   = $direccion ? trim($direccion) : null;
    $this->correo      = $correo ? trim($correo) : null;
    $this->estado      = $estado;
  }
}