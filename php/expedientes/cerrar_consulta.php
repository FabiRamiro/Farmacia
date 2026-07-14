<?php
/* Cerrar Consulta - cierra un expediente, calcula totales y genera folio de pago */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // validamos que el metodo sea POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Metodo no permitido");
    }

    $idExpediente = isset($_POST['idExpediente']) ? intval($_POST['idExpediente']) : 0;

    if ($idExpediente <= 0) {
        throw new Exception("ID de expediente invalido");
    }

    // obtenemos los datos completos del expediente
    $sqlExpediente = "SELECT 
                        e.IdExpediente,
                        e.IdPaciente,
                        e.IdMedico,
                        e.IdCita,
                        e.Sintomas,
                        e.Diagnostico,
                        e.Tratamiento,
                        e.RecetaMedica,
                        e.EstadoExpediente,
                        pac.NombreCompleto AS NombrePaciente,
                        med.NombreCompleto AS NombreMedico,
                        med.TarifaConsulta
                      FROM expedienteclinico e
                      INNER JOIN controlpacientes pac ON pac.IdPaciente = e.IdPaciente
                      INNER JOIN controlmedicos med ON med.IdMedico = e.IdMedico
                      WHERE e.IdExpediente = $idExpediente";

    $resultadoExp = mysqli_query($conexion, $sqlExpediente);

    if (mysqli_num_rows($resultadoExp) === 0) {
        throw new Exception("El expediente no existe");
    }

    $expediente = mysqli_fetch_assoc($resultadoExp);

    // Verificar que el expediente no este ya cerrado
    if ($expediente['EstadoExpediente'] === 'Cerrado') {
        throw new Exception("El expediente ya esta cerrado");
    }

    // Validar que tenga informacion medica basica
    if (empty($expediente['Diagnostico'])) {
        throw new Exception("Debe ingresar un diagnostico antes de cerrar la consulta");
    }

    if (empty($expediente['Tratamiento'])) {
        throw new Exception("Debe ingresar un tratamiento antes de cerrar la consulta");
    }

    // Calcular el total
    // 1. Obtener suma de servicios
    $sqlServicios = "SELECT COALESCE(SUM(Subtotal), 0) AS TotalServicios
                     FROM expedienteservicios
                     WHERE IdExpediente = $idExpediente";

    $resultadoServicios = mysqli_query($conexion, $sqlServicios);
    $totalServicios = 0;

    if ($resultadoServicios) {
        $rowServicios = mysqli_fetch_assoc($resultadoServicios);
        $totalServicios = floatval($rowServicios['TotalServicios']);
    }

    // 2. Agregar tarifa de consulta del medico
    $tarifaConsulta = floatval($expediente['TarifaConsulta']);
    $totalGeneral = $totalServicios + $tarifaConsulta;

    // Generar folio unico para el pago
    $anio = date('Y');
    $mes = date('m');
    $sqlUltimoFolio = "SELECT MAX(CAST(SUBSTRING(Folio, 13) AS UNSIGNED)) AS UltimoNumero
                       FROM gestorpagos
                       WHERE Folio LIKE 'PAG-$anio$mes%'";

    $resultadoFolio = mysqli_query($conexion, $sqlUltimoFolio);
    $ultimoNumero = 1;

    if ($resultadoFolio && mysqli_num_rows($resultadoFolio) > 0) {
        $rowFolio = mysqli_fetch_assoc($resultadoFolio);
        if ($rowFolio['UltimoNumero'] !== null) {
            $ultimoNumero = intval($rowFolio['UltimoNumero']) + 1;
        }
    }

    $folio = sprintf("PAG-%s%s%04d", $anio, $mes, $ultimoNumero);

    // Iniciar transaccion
    mysqli_begin_transaction($conexion);

    try {
        // 1. Actualizar estado del expediente a "Cerrado"
        $sqlUpdateExpediente = "UPDATE expedienteclinico 
                                SET EstadoExpediente = 'Cerrado'
                                WHERE IdExpediente = $idExpediente";

        if (!mysqli_query($conexion, $sqlUpdateExpediente)) {
            throw new Exception("Error al cerrar expediente: " . mysqli_error($conexion));
        }

        // 2. Actualizar estado de la cita a "Atendida"
        if ($expediente['IdCita']) {
            $sqlUpdateCita = "UPDATE controlagenda 
                             SET EstadoCita = 'Atendida'
                             WHERE IdCita = {$expediente['IdCita']}";

            if (!mysqli_query($conexion, $sqlUpdateCita)) {
                throw new Exception("Error al actualizar cita: " . mysqli_error($conexion));
            }
        }

        // 3. Crear registro de pago/voucher
        $concepto = "Consulta medica - " . $expediente['NombreMedico'];
        $concepto = mysqli_real_escape_string($conexion, $concepto);

        $sqlPago = "INSERT INTO gestorpagos 
                    (Folio, IdCita, IdExpediente, IdPaciente, Concepto, Monto, MetodoPago, EstatusPago, Observaciones)
                    VALUES 
                    ('$folio', " . ($expediente['IdCita'] ? $expediente['IdCita'] : 'NULL') . ", $idExpediente, {$expediente['IdPaciente']}, '$concepto', $totalGeneral, NULL, 'Pendiente', 'Generado automaticamente al cerrar consulta')";

        if (!mysqli_query($conexion, $sqlPago)) {
            throw new Exception("Error al crear voucher: " . mysqli_error($conexion));
        }

        $idPago = mysqli_insert_id($conexion);

        // Confirmar transaccion
        mysqli_commit($conexion);

        // Obtener detalles de servicios para el voucher
        $sqlDetalleServicios = "SELECT 
                                    s.DescripcionServicio,
                                    es.Cantidad,
                                    es.PrecioUnitario,
                                    es.Subtotal
                                FROM expedienteservicios es
                                INNER JOIN gestorservicios s ON s.IdServicio = es.IdServicio
                                WHERE es.IdExpediente = $idExpediente";

        $resultadoDetalle = mysqli_query($conexion, $sqlDetalleServicios);
        $servicios = [];

        if ($resultadoDetalle) {
            while ($fila = mysqli_fetch_assoc($resultadoDetalle)) {
                $servicios[] = [
                    'descripcion' => $fila['DescripcionServicio'],
                    'cantidad' => intval($fila['Cantidad']),
                    'precioUnitario' => floatval($fila['PrecioUnitario']),
                    'subtotal' => floatval($fila['Subtotal'])
                ];
            }
        }

        // Registrar en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Cerrar Consulta', 'Expedientes', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Consulta cerrada correctamente. Voucher generado.",
            "voucher" => [
                'idPago' => $idPago,
                'folio' => $folio,
                'fecha' => date('Y-m-d H:i:s'),
                'paciente' => $expediente['NombrePaciente'],
                'medico' => $expediente['NombreMedico'],
                'diagnostico' => $expediente['Diagnostico'],
                'tratamiento' => $expediente['Tratamiento'],
                'servicios' => $servicios,
                'totalServicios' => $totalServicios,
                'tarifaConsulta' => $tarifaConsulta,
                'totalGeneral' => $totalGeneral
            ]
        ]);
    } catch (Exception $e) {
        // Revertir transaccion en caso de error
        mysqli_rollback($conexion);
        throw $e;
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
