<?php
/* Registrar Pago - crea un nuevo pago con folio automatico */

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

    // recibimos y validamos los datos del formulario
    $idPaciente = isset($_POST['idPaciente']) ? intval($_POST['idPaciente']) : 0;
    $fechaPago = isset($_POST['fechaPago']) ? trim($_POST['fechaPago']) : '';
    $concepto = isset($_POST['concepto']) ? trim($_POST['concepto']) : '';
    $monto = isset($_POST['monto']) ? trim($_POST['monto']) : '';
    $metodoPago = isset($_POST['metodoPago']) ? trim($_POST['metodoPago']) : '';
    $referencia = isset($_POST['referencia']) ? trim($_POST['referencia']) : '';
    $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';
    $idCita = isset($_POST['idCita']) ? intval($_POST['idCita']) : NULL;
    $estadoPago = isset($_POST['estadoPago']) ? strtolower(trim($_POST['estadoPago'])) : 'pagado';

    // validamos los campos requeridos
    if ($idPaciente <= 0 || empty($fechaPago) || empty($concepto) || empty($monto) || empty($metodoPago)) {
        throw new Exception("Todos los campos obligatorios deben ser completados");
    }

    // verificamos que el paciente exista
    $sqlCheckPaciente = "SELECT IdPaciente FROM controlpacientes WHERE IdPaciente = $idPaciente";
    $resultCheckPaciente = mysqli_query($conexion, $sqlCheckPaciente);
    if (mysqli_num_rows($resultCheckPaciente) == 0) {
        throw new Exception("El paciente no existe");
    }

    // validamos la cita si se envio
    if ($idCita !== NULL && $idCita > 0) {
        $sqlCheckCita = "SELECT IdCita, IdPaciente FROM controlagenda WHERE IdCita = $idCita";
        $resultCheckCita = mysqli_query($conexion, $sqlCheckCita);

        if (!$resultCheckCita || mysqli_num_rows($resultCheckCita) === 0) {
            throw new Exception("La cita seleccionada no existe");
        }

        $cita = mysqli_fetch_assoc($resultCheckCita);
        if (intval($cita['IdPaciente']) !== $idPaciente) {
            throw new Exception("La cita no corresponde al paciente seleccionado");
        }

        // verificamos que la cita no tenga ya un pago
        $sqlPagoCita = "SELECT IdPago FROM gestorpagos WHERE IdCita = $idCita LIMIT 1";
        $resultPagoCita = mysqli_query($conexion, $sqlPagoCita);
        if ($resultPagoCita && mysqli_num_rows($resultPagoCita) > 0) {
            throw new Exception("La cita indicada ya cuenta con un pago registrado");
        }
    }

    // validamos que el monto sea valido
    if (!is_numeric($monto) || $monto <= 0) {
        throw new Exception("El monto debe ser un valor numerico positivo");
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

    // generamos el folio unico
    $fecha = new DateTime($fechaPago);
    $anio = $fecha->format('Y');
    $mes = $fecha->format('m');

    // buscamos el ultimo folio del mes
    $sqlUltimoFolio = "SELECT Folio FROM gestorpagos
                       WHERE Folio LIKE 'PAG-$anio$mes%'
                       ORDER BY Folio DESC LIMIT 1";
    $resultFolio = mysqli_query($conexion, $sqlUltimoFolio);

    if (mysqli_num_rows($resultFolio) > 0) {
        $ultimoFolio = mysqli_fetch_assoc($resultFolio)['Folio'];
        $ultimoNumero = intval(substr($ultimoFolio, -4));
        $nuevoNumero = $ultimoNumero + 1;
    } else {
        $nuevoNumero = 1;
    }

    $folio = "PAG-$anio$mes" . str_pad($nuevoNumero, 4, '0', STR_PAD_LEFT);

    // escapamos los datos para prevenir SQL injection
    $folio = mysqli_real_escape_string($conexion, $folio);
    $fechaPago = mysqli_real_escape_string($conexion, $fechaPago);
    $concepto = mysqli_real_escape_string($conexion, $concepto);
    $monto = floatval($monto);
    $metodoPago = mysqli_real_escape_string($conexion, $metodoPago);
    $referencia = mysqli_real_escape_string($conexion, $referencia);
    $observaciones = mysqli_real_escape_string($conexion, $observaciones);
    $estadoPago = mysqli_real_escape_string($conexion, $estadosPermitidos[$estadoPago]);

    $idCitaValue = ($idCita === NULL || $idCita <= 0) ? "NULL" : $idCita;

    // insertamos el nuevo pago
    $sql = "INSERT INTO gestorpagos
            (Folio, IdCita, IdPaciente, Concepto, Monto, MetodoPago,
             Referencia, FechaPago, EstatusPago, Observaciones)
            VALUES
            ('$folio', $idCitaValue, $idPaciente, '$concepto', $monto, '$metodoPago',
             '$referencia', '$fechaPago', '$estadoPago', '$observaciones')";

    if (mysqli_query($conexion, $sql)) {
        $pagoId = mysqli_insert_id($conexion);

        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Crear Pago', 'Pagos', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Pago registrado exitosamente",
            "pagoId" => $pagoId,
            "folio" => $folio
        ]);
    } else {
        throw new Exception("Error al registrar: " . mysqli_error($conexion));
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
