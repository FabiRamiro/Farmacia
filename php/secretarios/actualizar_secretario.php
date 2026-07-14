<?php
/* Actualizar Secretario - modifica los datos de un secretario existente */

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

    // recibimos los datos del formulario
    $idSecretario = isset($_POST['idSecretario']) ? intval($_POST['idSecretario']) : 0;
    $nombreCompleto = isset($_POST['nombreCompletoSecretario']) ? trim($_POST['nombreCompletoSecretario']) : '';
    $telefono = isset($_POST['telefonoSecretario']) ? trim($_POST['telefonoSecretario']) : '';
    $correo = isset($_POST['correoSecretario']) ? trim($_POST['correoSecretario']) : '';
    $direccion = isset($_POST['direccionSecretario']) ? trim($_POST['direccionSecretario']) : '';
    $usuario = isset($_POST['usuarioSecretario']) ? trim($_POST['usuarioSecretario']) : '';
    $contrasena = isset($_POST['contrasenaSecretario']) ? trim($_POST['contrasenaSecretario']) : '';
    $rol = isset($_POST['rolSecretario']) ? trim($_POST['rolSecretario']) : '';

    if ($idSecretario <= 0) {
        throw new Exception("ID de secretario no valido");
    }

    // validamos campos obligatorios
    if (empty($nombreCompleto) || empty($usuario) || empty($rol)) {
        throw new Exception("Los campos Nombre Completo, Usuario y Rol son obligatorios");
    }

    if ($rol != 'Secretaria' && $rol != 'Secretario') {
        throw new Exception("Rol no valido. Solo se permite Secretaria o Secretario");
    }

    // validamos la contrasena si se proporciona
    if (!empty($contrasena) && strlen($contrasena) < 6) {
        throw new Exception("La contrasena debe tener al menos 6 caracteres");
    }

    // validamos el correo si se proporciona
    if (!empty($correo) && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("El formato del correo electronico no es valido");
    }

    // escapamos los datos para prevenir SQL injection
    $nombreCompleto = mysqli_real_escape_string($conexion, $nombreCompleto);
    $telefono = mysqli_real_escape_string($conexion, $telefono);
    $correo = mysqli_real_escape_string($conexion, $correo);
    $direccion = mysqli_real_escape_string($conexion, $direccion);
    $usuario = mysqli_real_escape_string($conexion, $usuario);
    $rol = mysqli_real_escape_string($conexion, $rol);

    // verificamos que el secretario exista
    $sqlCheck = "SELECT IdUsuario FROM controlsecretarios WHERE IdSecretario = $idSecretario";
    $resultCheck = mysqli_query($conexion, $sqlCheck);

    if (mysqli_num_rows($resultCheck) == 0) {
        throw new Exception("El secretario no existe");
    }

    $row = mysqli_fetch_assoc($resultCheck);
    $idUsuario = $row['IdUsuario'];

    // verificamos que no exista otro usuario con ese nombre
    $sqlCheckUsuario = "SELECT IdUsuario FROM usuariossistema
                        WHERE Usuario = '$usuario'
                        AND IdUsuario != $idUsuario";
    $resultCheckUsuario = mysqli_query($conexion, $sqlCheckUsuario);

    if (mysqli_num_rows($resultCheckUsuario) > 0) {
        throw new Exception("Ya existe otro usuario con ese nombre");
    }

    // iniciamos transaccion
    mysqli_begin_transaction($conexion);

    try {
        // Actualizamos controlsecretarios
        $sqlSecretario = "UPDATE controlsecretarios
                          SET NombreCompleto = '$nombreCompleto',
                              Telefono = '$telefono',
                              CorreoElectronico = '$correo',
                              Direccion = '$direccion'
                          WHERE IdSecretario = $idSecretario";

        if (!mysqli_query($conexion, $sqlSecretario)) {
            throw new Exception("Error al actualizar secretario: " . mysqli_error($conexion));
        }

        // Actualizamos el usuario
        if (!empty($contrasena)) {
            $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);
            $sqlUsuario = "UPDATE usuariossistema
                          SET Usuario = '$usuario',
                              ContrasenaHash = '$contrasenaHash',
                              Rol = '$rol'
                          WHERE IdUsuario = $idUsuario";
        } else {
            $sqlUsuario = "UPDATE usuariossistema
                          SET Usuario = '$usuario',
                              Rol = '$rol'
                          WHERE IdUsuario = $idUsuario";
        }

        if (!mysqli_query($conexion, $sqlUsuario)) {
            throw new Exception("Error al actualizar usuario: " . mysqli_error($conexion));
        }

        // Actualizamos los medicos asignados si se proporcionaron
        if (isset($_POST['medicosAsignados']) && is_array($_POST['medicosAsignados'])) {
            // Desactivamos todas las asignaciones actuales
            $sqlDesactivar = "UPDATE secretariosmedicos
                             SET Estatus = 0
                             WHERE IdSecretario = $idSecretario";
            mysqli_query($conexion, $sqlDesactivar);

            // Asignasmos los nuevos medicos
            foreach ($_POST['medicosAsignados'] as $idMedico) {
                $idMedico = intval($idMedico);
                if ($idMedico > 0) {
                    // VFerificamos si ya existe la relacion
                    $sqlCheckRelacion = "SELECT IdRelacion, Estatus
                                        FROM secretariosmedicos
                                        WHERE IdSecretario = $idSecretario
                                        AND IdMedico = $idMedico";
                    $resultRelacion = mysqli_query($conexion, $sqlCheckRelacion);

                    if (mysqli_num_rows($resultRelacion) > 0) {
                        // Reactivamos la relacion existente
                        $rowRelacion = mysqli_fetch_assoc($resultRelacion);
                        $sqlReactivar = "UPDATE secretariosmedicos
                                        SET Estatus = 1, FechaAsignacion = NOW()
                                        WHERE IdRelacion = " . $rowRelacion['IdRelacion'];
                        mysqli_query($conexion, $sqlReactivar);
                    } else {
                        // Creaamos la nueva relacion
                        $sqlAsignar = "INSERT INTO secretariosmedicos
                                      (IdSecretario, IdMedico, FechaAsignacion, Estatus)
                                      VALUES ($idSecretario, $idMedico, NOW(), 1)";
                        mysqli_query($conexion, $sqlAsignar);
                    }
                }
            }
        }

        mysqli_commit($conexion);

        // Registrar en bitacora
        session_start();
        $idUsuario = $_SESSION['usuario_id'] ?? 0;
        if ($idUsuario > 0) {
            $sqlBitacora = "INSERT INTO bitacoraacceso (IdUsuario, AccionRealizada, Modulo, FechaAcceso) 
                            VALUES ($idUsuario, 'Editar Secretario', 'Secretarios', NOW())";
            mysqli_query($conexion, $sqlBitacora);
        }

        $mensaje = "Secretario/a actualizado/a exitosamente";
        if (!empty($contrasena)) {
            $mensaje .= ". La contrasena ha sido cambiada";
        }

        echo json_encode([
            "success" => true,
            "mensaje" => $mensaje
        ]);
    } catch (Exception $e) {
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
