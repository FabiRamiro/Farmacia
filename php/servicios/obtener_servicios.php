<?php
/* obtener_servicios.php - obtenemos los servicios de la base de datos, uno especifico o todos con filtros */

// configuramos el reporte de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

try {
    // cargamos la conexion a la base de datos
    require_once '../../config/database.php';

    // verificamos la conexion a la base de datos
    if (!isset($conexion) || !$conexion) {
        throw new Exception("Error de conexion a la base de datos");
    }

    // si viene un id, obtenemos solo ese servicio
    if (isset($_GET['id']) && $_GET['id'] > 0) {
        $id = intval($_GET['id']);

        // consultamos el servicio por su id
        $sql = "SELECT
                    t.IdServicio,
                    t.DescripcionServicio,
                    t.CostoBase,
                    t.Categoria,
                    t.EspecialidadId,
                    t.Duracion,
                    t.Estatus,
                    e.NombreEspecialidad
                FROM gestorservicios t
                LEFT JOIN especialidades e ON t.EspecialidadId = e.IdEspecialidad
                WHERE t.IdServicio = $id";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error al obtener servicio: " . mysqli_error($conexion));
        }

        // verificamos que exista el servicio
        if (mysqli_num_rows($resultado) == 0) {
            throw new Exception("Servicio no encontrado");
        }

        // obtenemos los datos del servicio
        $servicio = mysqli_fetch_assoc($resultado);

        // respondemos con los datos del servicio
        echo json_encode([
            "success" => true,
            "servicio" => [
                'idServicio' => $servicio['IdServicio'],
                'nombreServicio' => $servicio['DescripcionServicio'],
                'precio' => floatval($servicio['CostoBase']),
                'categoria' => $servicio['Categoria'],
                'especialidadId' => $servicio['EspecialidadId'],
                'nombreEspecialidad' => $servicio['NombreEspecialidad'],
                'duracion' => $servicio['Duracion'],
                'activo' => $servicio['Estatus'] == 1,
                'estatus' => $servicio['Estatus'] == 1 ? 'Activo' : 'Inactivo'
            ]
        ]);
    } else {
        // obtenemos todos los servicios activos con filtros opcionales
        $whereConditions = ["t.Estatus = 1"];

        // filtro por categoria
        if (isset($_GET['categoria']) && !empty($_GET['categoria'])) {
            $categoria = mysqli_real_escape_string($conexion, $_GET['categoria']);
            $whereConditions[] = "t.Categoria = '$categoria'";
        }

        // filtro por especialidad
        if (isset($_GET['especialidad']) && !empty($_GET['especialidad'])) {
            $especialidad = intval($_GET['especialidad']);
            $whereConditions[] = "t.EspecialidadId = $especialidad";
        }

        // filtro por busqueda de texto
        if (isset($_GET['busqueda']) && !empty($_GET['busqueda'])) {
            $busqueda = mysqli_real_escape_string($conexion, $_GET['busqueda']);
            $whereConditions[] = "t.DescripcionServicio LIKE '%$busqueda%'";
        }

        // armamos la clausula where con los filtros
        $whereClause = implode(" AND ", $whereConditions);

        // consultamos todos los servicios con los filtros aplicados
        $sql = "SELECT
                    t.IdServicio,
                    t.DescripcionServicio,
                    t.CostoBase,
                    t.Categoria,
                    t.EspecialidadId,
                    t.Duracion,
                    t.Estatus,
                    e.NombreEspecialidad
                FROM gestorservicios t
                LEFT JOIN especialidades e ON t.EspecialidadId = e.IdEspecialidad
                WHERE $whereClause
                ORDER BY t.DescripcionServicio ASC";

        $resultado = mysqli_query($conexion, $sql);

        if (!$resultado) {
            throw new Exception("Error en la consulta: " . mysqli_error($conexion));
        }

        // recorremos los resultados y armamos el arreglo de servicios
        $servicios = array();

        while ($fila = mysqli_fetch_assoc($resultado)) {
            $servicios[] = array(
                'idServicio' => $fila['IdServicio'],
                'nombreServicio' => $fila['DescripcionServicio'],
                'precio' => floatval($fila['CostoBase']),
                'categoria' => $fila['Categoria'],
                'especialidadId' => $fila['EspecialidadId'],
                'nombreEspecialidad' => $fila['NombreEspecialidad'],
                'duracion' => $fila['Duracion'],
                'activo' => $fila['Estatus'] == 1,
                'estatus' => $fila['Estatus'] == 1 ? 'Activo' : 'Inactivo'
            );
        }

        // respondemos con la lista de servicios
        echo json_encode([
            "success" => true,
            "servicios" => $servicios,
            "total" => count($servicios)
        ]);
    }
} catch (Exception $e) {
    // devolvemos el error en formato json
    echo json_encode([
        "success" => false,
        "mensaje" => $e->getMessage()
    ]);
} finally {
    // cerramos la conexion a la base de datos
    if (isset($conexion) && $conexion) {
        mysqli_close($conexion);
    }
}
