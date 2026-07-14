<?php
/* Eliminar Pago - cancela un pago del sistema */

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
    $sqlCheck = "SELECT IdPago, EstatusPago FROM gestorpagos WHERE IdPago = $idPago";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El pago no existe");
    }

    $pago = mysqli_fetch_assoc($resultCheck);

    // cambiamos el estado a cancelado (eliminacion logica)
    $sql = "UPDATE gestorpagos SET EstatusPago = 'Cancelado' WHERE IdPago = $idPago";

    if (mysqli_query($conexion, $sql)) {
        // registramos en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Eliminar Pago', 'Pagos', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        echo json_encode([
            "success" => true,
            "mensaje" => "Pago cancelado exitosamente"
        ]);
    } else {
        throw new Exception("Error al cancelar: " . mysqli_error($conexion));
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
