<?php
/* Obtener Pacientes - lista los pacientes registrados en el sistema */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // si viene un ID, obtenemos solo ese paciente
    if (isset($_GET['id']) && $_GET['id'] > 0) {
        $id = intval($_GET['id']);

        // obtenemos toda la informacion del paciente
        $sql = "SELECT
                    IdPaciente,
                    NombreCompleto,
                    CURP,
                    FechaNacimiento,
                    Sexo,
                    Telefono,
                    CorreoElectronico,
                    Direccion,
                    ContactoEmergencia,
                    TelefonoEmergencia,
                    Alergias,
                    AntecedentesMedicos,
                    FechaRegistro,
                    Estatus
                FROM controlpacientes
                WHERE IdPaciente = $id";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error al obtener paciente: " . mysqli_error($conexion));
        }

        if (mysqli_num_rows($resultado) == 0) {
            throw new Exception("Paciente no encontrado");
        }

        $paciente = mysqli_fetch_assoc($resultado);

        // calculamos la edad del paciente
        $fechaNac = new DateTime($paciente['FechaNacimiento']);
        $hoy = new DateTime();
        $edad = $hoy->diff($fechaNac)->y;

        echo json_encode([
            "success" => true,
            "paciente" => [
                'idPaciente' => $paciente['IdPaciente'],
                'nombreCompleto' => $paciente['NombreCompleto'],
                'curp' => $paciente['CURP'],
                'fechaNacimiento' => $paciente['FechaNacimiento'],
                'edad' => $edad,
                'sexo' => $paciente['Sexo'],
                'telefono' => $paciente['Telefono'],
                'correoElectronico' => $paciente['CorreoElectronico'],
                'direccion' => $paciente['Direccion'],
                'contactoEmergencia' => $paciente['ContactoEmergencia'],
                'telefonoEmergencia' => $paciente['TelefonoEmergencia'],
                'alergias' => $paciente['Alergias'],
                'antecedentesMedicos' => $paciente['AntecedentesMedicos'],
                'fechaRegistro' => $paciente['FechaRegistro'],
                'estatus' => $paciente['Estatus']
            ]
        ]);
    } else {
        // si no viene ID, obtenemos todos los pacientes activos
        $sql = "SELECT
                    IdPaciente,
                    NombreCompleto,
                    CURP,
                    FechaNacimiento,
                    Sexo,
                    Telefono,
                    CorreoElectronico,
                    Estatus
                FROM controlpacientes
                WHERE Estatus = 1
                ORDER BY NombreCompleto ASC";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error en la consulta: " . mysqli_error($conexion));
        }

        $pacientes = array();

        // recorremos cada fila del resultado
        while ($fila = mysqli_fetch_assoc($resultado)) {
            // calculamos la edad de cada paciente
            $fechaNac = new DateTime($fila['FechaNacimiento']);
            $hoy = new DateTime();
            $edad = $hoy->diff($fechaNac)->y;

            $pacientes[] = array(
                'idPaciente' => $fila['IdPaciente'],
                'nombreCompleto' => $fila['NombreCompleto'],
                'curp' => $fila['CURP'],
                'edad' => $edad,
                'sexo' => $fila['Sexo'],
                'telefono' => $fila['Telefono'],
                'correoElectronico' => $fila['CorreoElectronico'],
                'estatus' => $fila['Estatus'] == 1 ? 'Activo' : 'Inactivo'
            );
        }

        echo json_encode([
            "success" => true,
            "pacientes" => $pacientes,
            "total" => count($pacientes)
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
