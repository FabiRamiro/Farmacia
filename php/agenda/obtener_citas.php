<?php
session_start(); // Iniciamos la sesion para acceder a los datos del usuario

error_reporting(E_ALL);
ini_set('display_errors', 0); // No mostramos los errores al usuario
header('Content-Type: application/json; charset=utf-8'); // Responderemos con JSON

try {
    // Incluimos la conexion a la base de datos
    require_once '../../config/database.php';

    // Verificamos que la conexion exista y funcione
    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // Array para guardar las condiciones
    $whereConditions = ["1=1"]; // Siempre es true, para poder agregar mas condiciones con AND

    // Si el usuario es un medico, solo mostramos sus citas
    if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Medico' && isset($_SESSION['id_medico'])) {
        $idMedico = intval($_SESSION['id_medico']);
        $whereConditions[] = "c.IdMedico = $idMedico";
    }

    // Si viene un ID de paciente, filtramos solo las citas de ese paciente
    if (isset($_GET['idPaciente']) && intval($_GET['idPaciente']) > 0) {
        $idPaciente = intval($_GET['idPaciente']); // intval convierte a numero entero para evitar inyeccion SQL
        $whereConditions[] = "c.IdPaciente = $idPaciente";
    }

    // Filtramos por el estatus de la cita
    if (isset($_GET['estatus']) && trim($_GET['estatus']) !== '') {
        $estatusRaw = explode(',', $_GET['estatus']); // Separamos si vienen varios estatus
    } else {
        // Si no viene ningun estatus, mostramos estos por defecto (incluyendo canceladas)
        $estatusRaw = ['Programada', 'En Proceso', 'Atendida', 'Realizada', 'Cancelada'];
    }

    $estatusFiltrados = [];
    foreach ($estatusRaw as $estado) {
        $estado = trim($estado);
        if ($estado !== '') {
            $estatusFiltrados[] = "'" . mysqli_real_escape_string($conexion, $estado) . "'";
        }
    }

    if (!empty($estatusFiltrados)) {
        $whereConditions[] = "c.EstadoCita IN (" . implode(',', $estatusFiltrados) . ")";
    }

    if (isset($_GET['soloDisponibles']) && intval($_GET['soloDisponibles']) === 1) {
        $whereConditions[] = "gp.IdPago IS NULL";
    }

    // Filtrado por fecha especifica
    if (isset($_GET['fecha']) && trim($_GET['fecha']) !== '') {
        $fecha = mysqli_real_escape_string($conexion, trim($_GET['fecha']));
        $whereConditions[] = "DATE(c.FechaCita) = '$fecha'";
    }

    // Filtrado por rango de fechas
    if (isset($_GET['fechaInicio']) && trim($_GET['fechaInicio']) !== '') {
        $fechaInicio = mysqli_real_escape_string($conexion, trim($_GET['fechaInicio']));
        $whereConditions[] = "DATE(c.FechaCita) >= '$fechaInicio'";
    }

    if (isset($_GET['fechaFin']) && trim($_GET['fechaFin']) !== '') {
        $fechaFin = mysqli_real_escape_string($conexion, trim($_GET['fechaFin']));
        $whereConditions[] = "DATE(c.FechaCita) <= '$fechaFin'";
    }

    // Unimos todas las condiciones con AND para crear el WHERE de SQL
    $whereClause = implode(' AND ', $whereConditions);

    // Hacemos una consulta SQL para obtener las citas con informacion del paciente y medico
    $sql = "SELECT
                c.IdCita,
                c.IdPaciente,
                c.IdMedico,
                DATE_FORMAT(c.FechaCita, '%Y-%m-%d') AS Fecha,
                DATE_FORMAT(c.FechaCita, '%H:%i') AS Hora,
                DATE_FORMAT(c.FechaCita, '%Y-%m-%d %H:%i') AS FechaCompleta,
                c.EstadoCita,
                c.MotivoConsulta,
                pac.NombreCompleto AS NombrePaciente,
                med.NombreCompleto AS NombreMedico
            FROM controlagenda c
            INNER JOIN controlpacientes pac ON pac.IdPaciente = c.IdPaciente
            LEFT JOIN controlmedicos med ON med.IdMedico = c.IdMedico
            LEFT JOIN gestorpagos gp ON gp.IdCita = c.IdCita
            WHERE $whereClause
            ORDER BY c.FechaCita DESC";

    // Ejecutamos la consulta en la base de datos
    $resultado = mysqli_query($conexion, $sql);

    // Si hubo un error en la consulta, lanzamos el error
    if (!$resultado) {
        throw new Exception("Error al obtener citas: " . mysqli_error($conexion));
    }

    // Array vacio para guardar todas las citas
    $citas = [];

    // Recorremos cada fila del resultado
    while ($fila = mysqli_fetch_assoc($resultado)) {
        // Agregamos cada cita al array, cambiando los nombres de las columnas
        $citas[] = [
            'idCita' => intval($fila['IdCita']),
            'idPaciente' => intval($fila['IdPaciente']),
            'idMedico' => intval($fila['IdMedico']),
            'fecha' => $fila['Fecha'],
            'hora' => $fila['Hora'],
            'fechaCita' => $fila['FechaCompleta'],
            'estadoCita' => $fila['EstadoCita'],
            'motivo' => $fila['MotivoConsulta'],
            'nombrePaciente' => $fila['NombrePaciente'],
            'nombreMedico' => $fila['NombreMedico']
        ];
    }

    // Enviamos la respuesta en formato JSON
    echo json_encode([
        "success" => true, // Todo salio bien
        "citas" => $citas, // Array con todas las citas
        "total" => count($citas) // Cuantas citas encontramos
    ]);
} catch (Exception $e) {
    // Si hubo algun error, lo enviamos en formato JSON
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    // Cerramos la conexion a la base de datos
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
