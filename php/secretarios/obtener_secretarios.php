<?php
/* Obtener Secretarios - lista todos los secretarios o uno especifico por ID */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // si viene un ID, obtenemos solo ese secretario
    if (isset($_GET['id']) && $_GET['id'] > 0) {
        $id = intval($_GET['id']);

        $sql = "SELECT 
                    cs.IdSecretario,
                    cs.NombreCompleto,
                    cs.Telefono,
                    cs.CorreoElectronico,
                    cs.Direccion,
                    cs.FechaIngreso,
                    cs.Estatus,
                    cs.IdUsuario,
                    us.Usuario,
                    us.Rol,
                    us.Activo,
                    us.UltimoAcceso
                FROM controlsecretarios cs
                LEFT JOIN usuariossistema us ON cs.IdUsuario = us.IdUsuario
                WHERE cs.IdSecretario = $id";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error al obtener secretario: " . mysqli_error($conexion));
        }

        if (mysqli_num_rows($resultado) == 0) {
            throw new Exception("Secretario no encontrado");
        }

        $secretario = mysqli_fetch_assoc($resultado);

        // obtenemos los medicos asignados
        $sqlMedicos = "SELECT
                        m.IdMedico,
                        m.NombreCompleto,
                        e.NombreEspecialidad
                       FROM secretariosmedicos sm
                       INNER JOIN controlmedicos m ON sm.IdMedico = m.IdMedico
                       INNER JOIN especialidades e ON m.EspecialidadId = e.IdEspecialidad
                       WHERE sm.IdSecretario = $id AND sm.Estatus = 1";

        $resultMedicos = mysqli_query($conexion, $sqlMedicos);
        $medicos = [];

        while ($medico = mysqli_fetch_assoc($resultMedicos)) {
            $medicos[] = [
                'idMedico' => $medico['IdMedico'],
                'nombreCompleto' => $medico['NombreCompleto'],
                'especialidad' => $medico['NombreEspecialidad']
            ];
        }

        echo json_encode([
            "success" => true,
            "secretario" => [
                'idSecretario' => $secretario['IdSecretario'],
                'nombreCompleto' => $secretario['NombreCompleto'],
                'telefono' => $secretario['Telefono'],
                'correoElectronico' => $secretario['CorreoElectronico'],
                'direccion' => $secretario['Direccion'],
                'fechaIngreso' => $secretario['FechaIngreso'],
                'estatus' => $secretario['Estatus'],
                'idUsuario' => $secretario['IdUsuario'],
                'usuario' => $secretario['Usuario'],
                'rol' => $secretario['Rol'],
                'activo' => $secretario['Activo'],
                'ultimoAcceso' => $secretario['UltimoAcceso'],
                'medicos' => $medicos
            ]
        ]);
    } else {
        // obtenemos todos los secretarios
        $sql = "SELECT
                    cs.IdSecretario,
                    cs.NombreCompleto,
                    cs.Telefono,
                    cs.CorreoElectronico,
                    cs.Direccion,
                    cs.FechaIngreso,
                    cs.Estatus,
                    us.Usuario,
                    us.Rol,
                    us.Activo,
                    us.UltimoAcceso,
                    COUNT(DISTINCT sm.IdMedico) as TotalMedicos
                FROM controlsecretarios cs
                LEFT JOIN usuariossistema us ON cs.IdUsuario = us.IdUsuario
                LEFT JOIN secretariosmedicos sm ON cs.IdSecretario = sm.IdSecretario AND sm.Estatus = 1
                GROUP BY cs.IdSecretario
                ORDER BY cs.NombreCompleto ASC";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error en la consulta: " . mysqli_error($conexion));
        }

        $secretarios = array();

        while ($fila = mysqli_fetch_assoc($resultado)) {
            $secretarios[] = array(
                'idSecretario' => $fila['IdSecretario'],
                'nombreCompleto' => $fila['NombreCompleto'],
                'telefono' => $fila['Telefono'],
                'correoElectronico' => $fila['CorreoElectronico'],
                'direccion' => $fila['Direccion'],
                'fechaIngreso' => $fila['FechaIngreso'],
                'estatus' => $fila['Estatus'] == 1 ? 'Activo' : 'Inactivo',
                'usuario' => $fila['Usuario'],
                'rol' => $fila['Rol'],
                'activo' => $fila['Activo'],
                'ultimoAcceso' => $fila['UltimoAcceso'],
                'totalMedicos' => $fila['TotalMedicos']
            );
        }

        echo json_encode([
            "success" => true,
            "secretarios" => $secretarios,
            "total" => count($secretarios)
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
