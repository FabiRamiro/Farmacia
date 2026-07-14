<?php
/* Actualizar Pago - modifica los datos de un pago existente */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    require_once '../../config/database.php';

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Metodo no permitido");
    }

    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    $idPago = isset($_POST['idPago']) ? intval($_POST['idPago']) : 0;

    if ($idPago <= 0) {
        throw new Exception("ID de pago invalido");
    }

    // verificamos que el pago exista
    $sqlCheck = "SELECT IdPago FROM gestorpagos WHERE IdPago = $idPago";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El pago no existe");
    }

    // recibimos los datos del formulario
    $idPaciente = isset($_POST['idPaciente']) ? intval($_POST['idPaciente']) : 0;
    $fechaPago = isset($_POST['fechaPago']) ? trim($_POST['fechaPago']) : '';
    $concepto = isset($_POST['concepto']) ? trim($_POST['concepto']) : '';
    $monto = isset($_POST['monto']) ? trim($_POST['monto']) : '';
    $metodoPago = isset($_POST['metodoPago']) ? trim($_POST['metodoPago']) : '';
    $referencia = isset($_POST['referencia']) ? trim($_POST['referencia']) : '';
    $estadoPago = isset($_POST['estadoPago']) ? strtolower(trim($_POST['estadoPago'])) : 'pagado';
    $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';
    $idCita = isset($_POST['idCita']) ? intval($_POST['idCita']) : NULL;

    // validamos los campos requeridos
    if ($idPaciente <= 0 || empty($fechaPago) || empty($concepto) || empty($monto) || empty($metodoPago)) {
        throw new Exception("Todos los campos obligatorios deben ser completados");
    }

    // validamos que el monto sea valido
    if (!is_numeric($monto) || $monto <= 0) {
        throw new Exception("El monto debe ser un valor numerico positivo");
    }

    // si hay cita, validamos que exista y pertenezca al paciente
    if ($idCita !== NULL && $idCita > 0) {
        $sqlCheckCita = "SELECT IdCita, IdPaciente FROM controlagenda WHERE IdCita = $idCita";
        $resultCheckCita = mysqli_query($conexion, $sqlCheckCita);

        if (!$resultCheckCita || mysqli_num_rows($resultCheckCita) === 0) {
            throw new Exception("La cita seleccionada no existe");
        }

        $cita = mysqli_fetch_assoc($resultCheckCita);
        if (intval($cita['IdPaciente']) !== $idPaciente) {
            throw new Exception("La cita no pertenece al paciente seleccionado");
        }

        // verificamos que la cita no este ligada a otro pago
        $sqlPagoCita = "SELECT IdPago FROM gestorpagos WHERE IdCita = $idCita AND IdPago <> $idPago LIMIT 1";
        $resultPagoCita = mysqli_query($conexion, $sqlPagoCita);
        if ($resultPagoCita && mysqli_num_rows($resultPagoCita) > 0) {
            throw new Exception("La cita indicada ya esta ligada a otro pago");
        }
    }

    $estadosPermitidos = [
        'pagado' => 'Pagado',
        'pendiente' => 'Pendiente',
        'vencido' => 'Vencido',
        'cancelado' => 'Cancelado',
        'reembolsado' => 'Reembolsado'
    ];

    if (!array_key_exists($estadoPago, $estadosPermitidos)) {
        throw new Exception("Estado del pago invalido");
    }

    // Escape de los datos para prevenir SQL injection
    $fechaPago = mysqli_real_escape_string($conexion, $fechaPago);
    $concepto = mysqli_real_escape_string($conexion, $concepto);
    $monto = floatval($monto);
    $metodoPago = mysqli_real_escape_string($conexion, $metodoPago);
    $referencia = mysqli_real_escape_string($conexion, $referencia);
    $estadoPago = mysqli_real_escape_string($conexion, $estadosPermitidos[$estadoPago]);
    $observaciones = mysqli_real_escape_string($conexion, $observaciones);
    $idCitaValue = ($idCita === NULL || $idCita <= 0) ? "NULL" : $idCita;

    // Actualizamos en la base de datos
    $sql = "UPDATE gestorpagos SET
            IdCita = $idCitaValue,
            IdPaciente = $idPaciente,
            FechaPago = '$fechaPago',
            Concepto = '$concepto',
            Monto = $monto,
            MetodoPago = '$metodoPago',
            Referencia = '$referencia',
            EstatusPago = '$estadoPago',
            Observaciones = '$observaciones'
            WHERE IdPago = $idPago";

    if (mysqli_query($conexion, $sql)) {
        // Registrar en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Editar Pago', 'Pagos', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Pago actualizado exitosamente"
        ]);
    } else {
        throw new Exception("Error al actualizar: " . mysqli_error($conexion));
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
