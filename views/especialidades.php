<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Especialidades Medicas - Clinica Lo Mismo Pero Mas Barato</title>

  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="../assets/css/estilos-globales.css" />

  <style>
    .tarjeta-especialidad {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      transition: all 0.3s;
      height: 100%;
      border-top: 4px solid var(--color-principal);
    }

    .tarjeta-especialidad:hover {
      transform: translateY(-10px);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .icono-especialidad {
      width: 80px;
      height: 80px;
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

    .nombre-especialidad {
      color: var(--color-principal);
      font-size: 1.3rem;
      font-weight: 600;
      text-align: center;
      margin-bottom: 0.5rem;
    }

    .descripcion-especialidad {
      color: var(--color-texto-claro);
      text-align: center;
      font-size: 0.9rem;
      margin-bottom: 1rem;
    }

    .info-especialidad {
      display: flex;
      justify-content: space-around;
      padding: 1rem 0;
      border-top: 1px solid #e0e0e0;
      border-bottom: 1px solid #e0e0e0;
      margin-bottom: 1rem;
    }

    .info-item {
      text-align: center;
    }

    .info-item .numero {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--color-principal);
    }

    .info-item .etiqueta {
      font-size: 0.8rem;
      color: var(--color-texto-claro);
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
          <i class="fas fa-stethoscope me-2"></i>Especialidades Medicas
        </h2>
        <button class="btn-primario" id="btnNuevaEspecialidad">
          <i class="fas fa-plus me-2"></i>Nueva Especialidad
        </button>
      </div>

      <!-- Vista Lista de Especialidades -->
      <div id="vistaListaEspecialidades">
        <div class="row mb-3">
          <div class="col-md-8">
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-search"></i>
              </span>
              <input
                type="text"
                class="form-control"
                id="inputBuscarEspecialidad"
                placeholder="Buscar especialidad" />
            </div>
          </div>
          <div class="col-md-4">
            <select class="form-select" id="filtroEstadoEspecialidad">
              <option value="">Todas</option>
              <option value="activa">Activas</option>
              <option value="inactiva">Inactivas</option>
            </select>
          </div>
        </div>

        <div class="row" id="contenedorEspecialidades">
          <!-- Los especialidades se agregaran dinamicamente aqui -->
        </div>
      </div>

      <!-- Vista del Formulario de Especialidad -->
      <div id="vistaFormularioEspecialidad" style="display: none">
        <div class="tarjeta">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="titulo-tarjeta mb-0">
              <i class="fas fa-stethoscope"></i>
              <span id="tituloFormularioEspecialidad">Nueva Especialidad</span>
            </h3>
            <button class="btn-secundario" id="btnVolverListaEspecialidades">
              <i class="fas fa-arrow-left me-2"></i>Volver
            </button>
          </div>

          <form id="formularioEspecialidad" method="POST">
            <div class="row">
              <div class="col-md-12">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-stethoscope me-2"></i>Nombre de la
                    Especialidad
                  </label>
                  <input
                    type="text"
                    class="campo-formulario"
                    id="nombreEspecialidad"
                    name="nombreEspecialidad"
                    placeholder="Ej: Cardiologia"
                    required />
                </div>
              </div>

              <div class="col-md-12">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-align-left me-2"></i>Descripcion
                  </label>
                  <textarea
                    class="campo-formulario"
                    id="descripcionEspecialidad"
                    name="descripcionEspecialidad"
                    rows="3"
                    placeholder="Descripcion detallada de la especialidad"
                    required></textarea>
                </div>
              </div>

              <div class="col-md-12">
                <div class="grupo-formulario">
                  <div class="form-check">
                    <input
                      class="form-check-input"
                      type="checkbox"
                      id="especialidadActiva"
                      name="especialidadActiva"
                      checked />
                    <label class="form-check-label" for="especialidadActiva">
                      Especialidad activa y disponible
                    </label>
                  </div>
                </div>
              </div>
            </div>

            <div class="d-flex gap-2 justify-content-end mt-4">
              <button
                type="button"
                class="btn-secundario"
                id="btnCancelarFormEspecialidad">
                <i class="fas fa-times me-2"></i>Cancelar
              </button>
              <button type="submit" class="btn-primario">
                <i class="fas fa-save me-2"></i>Guardar Especialidad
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
  <script src="../assets/js/controllers/controlador-especialidades.js"></script>
</body>

</html>