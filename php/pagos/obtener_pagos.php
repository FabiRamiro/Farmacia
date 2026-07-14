<?php
/* Obtener Pagos - lista los pagos registrados con filtros opcionales */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // si viene un ID, obtenemos solo ese pago
    if (isset($_GET['id']) && $_GET['id'] > 0) {
        $id = intval($_GET['id']);

        $sql = "SELECT
                    p.IdPago,
                    p.Folio,
                    p.IdCita,
                    p.IdPaciente,
                    pac.NombreCompleto AS NombrePaciente,
                    p.Concepto,
                    p.Monto,
                    p.MetodoPago,
                    p.Referencia,
                    p.FechaPago,
                    p.EstatusPago,
                    p.Observaciones,
                    DATE_FORMAT(c.FechaCita, '%Y-%m-%d') AS FechaCita,
                    DATE_FORMAT(c.FechaCita, '%H:%i') AS HoraCita,
                    DATE_FORMAT(c.FechaCita, '%Y-%m-%d %H:%i') AS FechaHoraCita,
                    c.EstadoCita,
                    med.NombreCompleto AS NombreMedico
                FROM gestorpagos p
                INNER JOIN controlpacientes pac ON p.IdPaciente = pac.IdPaciente
                LEFT JOIN controlagenda c ON p.IdCita = c.IdCita
                LEFT JOIN controlmedicos med ON c.IdMedico = med.IdMedico
                WHERE p.IdPago = $id";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error al obtener pago: " . mysqli_error($conexion));
        }

        if (mysqli_num_rows($resultado) == 0) {
            throw new Exception("Pago no encontrado");
        }

        $pago = mysqli_fetch_assoc($resultado);

        echo json_encode([
            "success" => true,
            "pago" => [
                'idPago' => $pago['IdPago'],
                'folio' => $pago['Folio'],
                'idCita' => $pago['IdCita'],
                'idPaciente' => $pago['IdPaciente'],
                'nombrePaciente' => $pago['NombrePaciente'],
                'concepto' => $pago['Concepto'],
                'monto' => floatval($pago['Monto']),
                'metodoPago' => $pago['MetodoPago'],
                'referencia' => $pago['Referencia'],
                'fechaPago' => $pago['FechaPago'],
                'estadoPago' => $pago['EstatusPago'],
                'observaciones' => $pago['Observaciones'],
                'fechaCita' => $pago['FechaCita'],
                'horaCita' => $pago['HoraCita'],
                'fechaHoraCita' => $pago['FechaHoraCita'],
                'estadoCita' => $pago['EstadoCita'],
                'nombreMedico' => $pago['NombreMedico']
            ]
        ]);
    } else {
        // obtenemos todos los pagos con filtros opcionales
        $whereConditions = ["1=1"];

        // si es medico, solo ve sus pagos
        session_start();
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Medico' && isset($_SESSION['usuario_id'])) {
            // obtenemos el IdMedico del usuario
            $stmtMedico = $conexion->prepare("SELECT IdMedico FROM usuariossistema WHERE IdUsuario = ?");
            $stmtMedico->bind_param("i", $_SESSION['usuario_id']);
            $stmtMedico->execute();
            $resultMedico = $stmtMedico->get_result();
            if ($row = $resultMedico->fetch_assoc()) {
                $idMedico = $row['IdMedico'];
                if ($idMedico) {
                    // filtramos solo pagos de expedientes del medico
                    $whereConditions[] = "p.IdExpediente IN (SELECT IdExpediente FROM expedienteclinico WHERE IdMedico = $idMedico)";
                }
            }
            $stmtMedico->close();
        }

        // filtramos por paciente
        if (isset($_GET['paciente']) && !empty($_GET['paciente'])) {
            $paciente = mysqli_real_escape_string($conexion, $_GET['paciente']);
            $whereConditions[] = "pac.NombreCompleto LIKE '%$paciente%'";
        }

        // filtramos por folio
        if (isset($_GET['folio']) && !empty($_GET['folio'])) {
            $folio = mysqli_real_escape_string($conexion, $_GET['folio']);
            $whereConditions[] = "p.Folio LIKE '%$folio%'";
        }

        // filtramos por estado
        if (isset($_GET['estado']) && !empty($_GET['estado'])) {
            $estado = mysqli_real_escape_string($conexion, $_GET['estado']);
            $whereConditions[] = "p.EstatusPago = '$estado'";
        }

        // filtramos por rango de fechas
        if (isset($_GET['fechaInicio']) && !empty($_GET['fechaInicio'])) {
            $fechaInicio = mysqli_real_escape_string($conexion, $_GET['fechaInicio']);
            $whereConditions[] = "p.FechaPago >= '$fechaInicio'";
        }

        if (isset($_GET['fechaFin']) && !empty($_GET['fechaFin'])) {
            $fechaFin = mysqli_real_escape_string($conexion, $_GET['fechaFin']);
            $whereConditions[] = "p.FechaPago <= '$fechaFin'";
        }

        $whereClause = implode(" AND ", $whereConditions);

        $sql = "SELECT
                    p.IdPago,
                    p.Folio,
                    p.IdCita,
                    p.IdPaciente,
                    pac.NombreCompleto AS NombrePaciente,
                    p.Concepto,
                    p.Monto,
                    p.MetodoPago,
                    p.Referencia,
                    p.FechaPago,
                    p.EstatusPago,
                    p.Observaciones,
                    DATE_FORMAT(c.FechaCita, '%Y-%m-%d') AS FechaCita,
                    DATE_FORMAT(c.FechaCita, '%H:%i') AS HoraCita,
                    DATE_FORMAT(c.FechaCita, '%Y-%m-%d %H:%i') AS FechaHoraCita,
                    c.EstadoCita,
                    med.NombreCompleto AS NombreMedico
                FROM gestorpagos p
                INNER JOIN controlpacientes pac ON p.IdPaciente = pac.IdPaciente
                LEFT JOIN controlagenda c ON p.IdCita = c.IdCita
                LEFT JOIN controlmedicos med ON c.IdMedico = med.IdMedico
                WHERE $whereClause
                ORDER BY p.FechaPago DESC, p.IdPago DESC";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error en la consulta: " . mysqli_error($conexion));
        }

        $pagos = array();
        $totalMonto = 0;
        $estadisticas = [
            'Pagado' => ['conteo' => 0, 'monto' => 0],
            'Pendiente' => ['conteo' => 0, 'monto' => 0],
            'Vencido' => ['conteo' => 0, 'monto' => 0],
            'Cancelado' => ['conteo' => 0, 'monto' => 0],
            'Reembolsado' => ['conteo' => 0, 'monto' => 0]
        ];
        $pagosHoy = ['conteo' => 0, 'monto' => 0];
        $hoy = date('Y-m-d');

        while ($fila = mysqli_fetch_assoc($resultado)) {
            $montoPago = floatval($fila['Monto']);

            $pagos[] = array(
                'idPago' => $fila['IdPago'],
                'folio' => $fila['Folio'],
                'idCita' => $fila['IdCita'],
                'idPaciente' => $fila['IdPaciente'],
                'nombrePaciente' => $fila['NombrePaciente'],
                'concepto' => $fila['Concepto'],
                'monto' => $montoPago,
                'metodoPago' => $fila['MetodoPago'],
                'referencia' => $fila['Referencia'],
                'fechaPago' => $fila['FechaPago'],
                'estadoPago' => $fila['EstatusPago'],
                'observaciones' => $fila['Observaciones'],
                'fechaCita' => $fila['FechaCita'],
                'horaCita' => $fila['HoraCita'],
                'fechaHoraCita' => $fila['FechaHoraCita'],
                'estadoCita' => $fila['EstadoCita'],
                'nombreMedico' => $fila['NombreMedico']
            );

            // Calculamos las estadisticas
            $estado = $fila['EstatusPago'] ?? 'Desconocido';
            if ($estado === 'Pagado') {
                $totalMonto += $montoPago;
            }

            if (!isset($estadisticas[$estado])) {
                $estadisticas[$estado] = ['conteo' => 0, 'monto' => 0];
            }
            $estadisticas[$estado]['conteo']++;
            $estadisticas[$estado]['monto'] += $montoPago;

            $fechaPago = substr((string)$fila['FechaPago'], 0, 10);
            if ($fechaPago === $hoy && $estado === 'Pagado') {
                $pagosHoy['conteo']++;
                $pagosHoy['monto'] += $montoPago;
            }
        }

        echo json_encode([
            "success" => true,
            "pagos" => $pagos,
            "total" => count($pagos),
            "totalMonto" => $totalMonto,
            "estadisticas" => $estadisticas,
            "pagosHoy" => $pagosHoy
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
