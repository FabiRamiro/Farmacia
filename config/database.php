<?php
/* Database - configuracion y conexion a la base de datos */

// Las variables de entorno permiten configurar el proyecto sin guardar
// credenciales reales en el repositorio. Los valores alternativos funcionan
// con una instalacion estandar de XAMPP.
$servidor = getenv('DB_HOST') ?: 'localhost';
$usuario = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$basedatos = getenv('DB_NAME') ?: 'db_simi';

// creamos la conexion a MySQL
$conexion = mysqli_connect($servidor, $usuario, $password, $basedatos);

// si falla la conexion, mandamos error en JSON
if (!$conexion) {
    die(json_encode([
        "success" => false,
        "mensaje" => "Error de conexion: " . mysqli_connect_error()
    ]));
}

// UTF-8 para que funcionen los acentos y la ñ
mysqli_set_charset($conexion, "utf8mb4");
