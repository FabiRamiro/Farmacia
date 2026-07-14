<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Servicios - Clinica Lo Mismo Pero Mas Barato</title>

  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="../assets/css/estilos-globales.css" />

  <style>
    .tarjeta-servicio {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      transition: all 0.3s;
      border-left: 4px solid var(--color-principal);
      height: 100%;
    }

    .tarjeta-servicio:hover {
      transform: translateY(-5px);
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
    }

    .nombre-servicio {
      color: var(--color-principal);
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }

    .precio-servicio {
      font-size: 2rem;
      font-weight: 700;
      color: var(--color-texto);
      margin: 1rem 0;
    }

    .detalle-servicio {
      color: var(--color-texto-claro);
      font-size: 0.9rem;
      margin-bottom: 0.75rem;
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
          <i class="fas fa-dollar-sign me-2"></i>Gestor de Servicios
        </h2>
        <button class="btn-primario" id="btnNuevoServicio">
          <i class="fas fa-plus me-2"></i>Nuevo Servicio
        </button>
      </div>

      <!-- Vista Lista de Servicios -->
      <div id="vistaListaServicios">
        <div class="row mb-3">
          <div class="col-md-6">
            <div class="input-group">
              <span class="input-group-text">
                <i class="fas fa-search"></i>
              </span>
              <input
                type="text"
                class="form-control"
                id="inputBuscarServicio"
                placeholder="Buscar servicio" />
            </div>
          </div>
          <div class="col-md-3">
            <select class="form-select" id="filtroCategoria">
              <option value="">Todas las categorias</option>
              <option value="consultas">Consultas</option>
              <option value="estudios">Estudios</option>
              <option value="procedimientos">Procedimientos</option>
            </select>
          </div>
          <div class="col-md-3">
            <select class="form-select" id="filtroEspecialidadServicio">
              <option value="">Todas las especialidades</option>
              <option value="1">Medicina General</option>
              <option value="2">Cardiologia</option>
              <option value="3">Pediatria</option>
            </select>
          </div>
        </div>

        <div class="row" id="contenedorServicios">
          <!-- Los servicios se cargan dinamicamente aqui -->
        </div>
      </div>

      <!-- Vista Formulario Servicio -->
      <div id="vistaFormularioServicio" style="display: none">
        <div class="tarjeta">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="titulo-tarjeta mb-0">
              <i class="fas fa-dollar-sign"></i>
              <span id="tituloFormularioServicio">Nuevo Servicio</span>
            </h3>
            <button class="btn-secundario" id="btnVolverListaServicios">
              <i class="fas fa-arrow-left me-2"></i>Volver
            </button>
          </div>

          <form id="formularioServicio">
            <div class="row">
              <div class="col-md-6">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-file-medical me-2"></i>Nombre del
                    Servicio
                  </label>
                  <input
                    type="text"
                    class="campo-formulario"
                    id="nombreServicio"
                    placeholder="Ej: Consulta General"
                    required />
                </div>
              </div>

              <div class="col-md-3">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-dollar-sign me-2"></i>Precio
                  </label>
                  <input
                    type="number"
                    step="0.01"
                    class="campo-formulario"
                    id="precioServicio"
                    placeholder="0.00"
                    required />
                </div>
              </div>

              <div class="col-md-3">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-tag me-2"></i>Categoria
                  </label>
                  <select
                    class="campo-formulario"
                    id="categoriaServicio"
                    required>
                    <option value="">Selecciona...</option>
                    <option value="consultas">Consultas</option>
                    <option value="estudios">Estudios</option>
                    <option value="procedimientos">Procedimientos</option>
                    <option value="medicamentos">Medicamentos</option>
                  </select>
                </div>
              </div>

              <div class="col-md-6">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-stethoscope me-2"></i>Especialidad
                  </label>
                  <select class="campo-formulario" id="especialidadServicio">
                    <option value="">General (todas)</option>
                    <option value="1">Medicina General</option>
                    <option value="2">Cardiologia</option>
                    <option value="3">Pediatria</option>
                    <option value="4">Ginecologia</option>
                  </select>
                  <small class="text-muted">Opcional: deja vacio si aplica para cualquier especialidad.</small>
                </div>
              </div>

              <div class="col-md-6">
                <div class="grupo-formulario">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-clock me-2"></i>Duracion Aproximada
                    (minutos)
                  </label>
                  <input
                    type="number"
                    class="campo-formulario"
                    id="duracionServicio"
                    placeholder="30" />
                </div>
              </div>

              <div class="col-md-12">
                <div class="grupo-formulario">
                  <div class="form-check">
                    <input
                      class="form-check-input"
                      type="checkbox"
                      id="servicioActivo"
                      checked />
                    <label class="form-check-label" for="servicioActivo">
                      Servicio activo y disponible
                    </label>
                  </div>
                </div>
              </div>
            </div>

            <div class="d-flex gap-2 justify-content-end mt-4">
              <button
                type="button"
                class="btn-secundario"
                id="btnCancelarFormServicio">
                <i class="fas fa-times me-2"></i>Cancelar
              </button>
              <button type="submit" class="btn-primario">
                <i class="fas fa-save me-2"></i>Guardar Servicio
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
  <script src="../assets/js/controllers/controlador-servicios.js"></script>
</body>

</html>