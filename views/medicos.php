<?php
// Incluimos la conexion a la base de datos
require_once '../config/database.php';

// Obtenemos las especialidades de la base de datos
$especialidades = [];
$sql = "SELECT IdEspecialidad, NombreEspecialidad FROM especialidades ORDER BY NombreEspecialidad ASC";
$resultado = mysqli_query($conexion, $sql);

if ($resultado) {
  while ($fila = mysqli_fetch_assoc($resultado)) {
    $especialidades[] = $fila;
  }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Medicos - Clinica Lo Mismo Pero Mas Barato</title>

  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="../assets/css/estilos-globales.css" />

  <style>
    .tarjeta-medico {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      transition: all 0.3s;
      height: 100%;
    }

    .tarjeta-medico:hover {
      transform: translateY(-5px);
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
    }

    .foto-medico {
      width: 100px;
      height: 100px;
      border-radius: 50%;
      background: linear-gradient(135deg,
          var(--color-principal),
          var(--color-secundario));
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      margin: 0 auto 1rem;
    }

    .nombre-medico {
      color: var(--color-principal);
      font-size: 1.2rem;
      font-weight: 600;
      text-align: center;
      margin-bottom: 0.5rem;
    }

    .especialidad-medico {
      color: var(--color-texto-claro);
      text-align: center;
      margin-bottom: 1rem;
    }

    .info-medico {
      font-size: 0.9rem;
      color: var(--color-texto);
      margin-bottom: 0.5rem;
    }

    .info-medico i {
      color: var(--color-principal);
      width: 20px;
    }
  </style>
</head>

<body>
  <?php include 'components/navbar-lateral.php'; ?>

  <div class="contenedor-principal">
    <?php include 'components/header.php'; ?>

    <main class="contenido-principal">
      <div
        class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2 class="titulo-seccion mb-0">
          <i class="fas fa-user-md me-2"></i>Control de Medicos
        </h2>
        <button class="btn-primario" id="btnNuevoMedico">
          <i class="fas fa-plus me-2"></i>Nuevo Medico
        </button>
      </div>

      <!-- Vista Lista Medicos -->
      <div id="vistaListaMedicos">
        <div class="row mb-3">
          <div class="col-md-8">
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-search"></i>
              </span>
              <input
                type="text"
                class="form-control"
                id="inputBuscarMedico"
                placeholder="Buscar Medico..." />
            </div>
          </div>
          <div class="col-md-4">
            <select class="form-select" id="filtroEspecialidad">
              <option value="">Todas las especialidades</option>
              <?php foreach ($especialidades as $especialidad): ?>
                <option value="<?php echo $especialidad['IdEspecialidad']; ?>">
                  <?php echo htmlspecialchars($especialidad['NombreEspecialidad']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row" id="contenedorMedicos">
          <!-- Los medicos se agregaran dinamicamente aqui -->
        </div>
      </div>

      <!-- Vista del Formulario de Medico -->
      <div id="vistaFormularioMedico" style="display: none">
        <div class="tarjeta">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="titulo-tarjeta mb-0">
              <i class="fas fa-user-md"></i>
              <span id="tituloFormularioMedico">Nuevo Medico</span>
            </h3>
            <button class="btn-secundario" id="btnVolverListaMedicos">
              <i class="fas fa-arrow-left me-2"></i>Volver
            </button>
          </div>

          <form id="formularioMedico" method="POST">
            <div class="row">
              <div class="col-md-6">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-user me-2"></i>Nombre(s)
                  </label>
                  <input
                    type="text"
                    class="campo-formulario"
                    id="nombreMedico"
                    name="nombreMedico"
                    placeholder="Nombre del Medico"
                    required />
                </div>
              </div>

              <div class="col-md-6">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-user me-2"></i>Apellidos
                  </label>
                  <input
                    type="text"
                    class="campo-formulario"
                    id="apellidosMedico"
                    name="apellidosMedico"
                    placeholder="Apellidos del Medico"
                    required />
                </div>
              </div>

              <div class="col-md-4">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-id-badge me-2"></i>Cedula Profesional
                  </label>
                  <input
                    type="text"
                    class="campo-formulario"
                    id="cedulaMedico"
                    name="cedulaMedico"
                    placeholder="Numero de Cedula"
                    required />
                </div>
              </div>

              <div class="col-md-4">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-stethoscope me-2"></i>Especialidad
                  </label>
                  <select
                    class="campo-formulario"
                    id="especialidadMedico"
                    name="especialidadMedico"
                    required>
                    <option value="">Selecciona...</option>
                    <?php foreach ($especialidades as $especialidad): ?>
                      <option value="<?php echo $especialidad['IdEspecialidad']; ?>">
                        <?php echo htmlspecialchars($especialidad['NombreEspecialidad']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="col-md-4">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-phone me-2"></i>Telefono
                  </label>
                  <input
                    type="tel"
                    class="campo-formulario"
                    id="telefonoMedico"
                    name="telefonoMedico"
                    placeholder="10 digitos"
                    required />
                </div>
              </div>

              <div class="col-md-6">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-envelope me-2"></i>Email
                  </label>
                  <input
                    type="email"
                    class="campo-formulario"
                    id="emailMedico"
                    name="emailMedico"
                    placeholder="correo@ejemplo.com"
                    required />
                </div>
              </div>

              <div class="col-md-6">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-calendar me-2"></i>Fecha de Ingreso
                  </label>
                  <input
                    type="date"
                    class="campo-formulario"
                    id="fechaIngresoMedico"
                    name="fechaIngresoMedico"
                    required />
                </div>
              </div>

              <div class="col-md-4">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-clock me-2"></i>Hora de inicio
                  </label>
                  <input
                    type="time"
                    class="campo-formulario"
                    id="horaInicioMedico"
                    name="horaInicioMedico"
                    required />
                </div>
              </div>

              <div class="col-md-4">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-clock me-2"></i>Hora de fin
                  </label>
                  <input
                    type="time"
                    class="campo-formulario"
                    id="horaFinMedico"
                    name="horaFinMedico"
                    required />
                </div>
              </div>

              <div class="col-md-4">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-dollar-sign me-2"></i>Tarifa por consulta
                  </label>
                  <input
                    type="number"
                    class="campo-formulario"
                    id="tarifaMedico"
                    name="tarifaMedico"
                    placeholder="0.00"
                    min="0"
                    step="0.01"
                    required />
                </div>
              </div>
            </div>

            <div class="d-flex gap-2 justify-content-end mt-4">
              <button
                type="button"
                class="btn-secundario"
                id="btnCancelarFormMedico">
                <i class="fas fa-times me-2"></i>Cancelar
              </button>
              <button type="submit" class="btn-primario">
                <i class="fas fa-save me-2"></i>Guardar
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>

    <?php include 'components/navbar-inferior.php'; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.1/anime.min.js"></script>

  <script src="../assets/js/utils/navegacion.js"></script>
  <script src="../assets/js/utils/permisos-manager.js"></script>
  <script src="../assets/js/utils/sesion-manager.js"></script>
  <script src="../assets/js/utils/validaciones.js"></script>
  <script src="../assets/js/controllers/controlador-medicos.js"></script>
</body>

</html>