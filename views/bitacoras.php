<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Bitacoras - Clinica Lo Mismo Pero Mas Barato</title>

    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    />
    <link rel="stylesheet" href="../assets/css/estilos-globales.css" />

    <style>
      .registro-bitacora {
        background: white;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        border-left: 4px solid var(--color-principal);
        transition: all 0.3s;
      }

      .registro-bitacora:hover {
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        transform: translateX(5px);
      }

      .registro-bitacora.crear {
        border-left-color: #28a745;
      }

      .registro-bitacora.editar {
        border-left-color: #ffc107;
      }

      .registro-bitacora.eliminar {
        border-left-color: #dc3545;
      }

      .registro-bitacora.login {
        border-left-color: #00a0e3;
      }

      .icono-accion {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
      }

      .icono-crear {
        background: #28a745;
      }
      .icono-editar {
        background: #ffc107;
      }
      .icono-eliminar {
        background: #dc3545;
      }
      .icono-login {
        background: #00a0e3;
      }
    </style>
  </head>
  <body>
    <?php include 'components/navbar-lateral.php'; ?>

    <div class="contenedor-principal">
      <?php include 'components/header.php'; ?>

      <main class="contenido-principal">
        <h2 class="titulo-seccion">
          <i class="fas fa-history me-2"></i>Bitacoras del Usuario
        </h2>

        <!-- Filtros -->
        <div class="tarjeta mb-4">
          <h3 class="titulo-tarjeta">
            <i class="fas fa-filter"></i>
            Filtros de Busqueda
          </h3>
          <div class="row">
            <div class="col-md-3">
              <div class="grupo-formulario">
                <label class="etiqueta-formulario">Usuario</label>
                <select class="campo-formulario" id="filtroUsuario">
                  <option value="">Todos los usuarios</option>
                  <option value="admin">Administrador</option>
                  <option value="medico">Medico</option>
                  <option value="recepcion">Recepcion</option>
                </select>
              </div>
            </div>

            <div class="col-md-3">
              <div class="grupo-formulario">
                <label class="etiqueta-formulario">Tipo de Accion</label>
                <select class="campo-formulario" id="filtroAccion">
                  <option value="">Todas las acciones</option>
                  <option value="login">Inicio de sesion</option>
                  <option value="crear">Crear</option>
                  <option value="editar">Editar</option>
                  <option value="eliminar">Eliminar</option>
                </select>
              </div>
            </div>

            <div class="col-md-2">
              <div class="grupo-formulario">
                <label class="etiqueta-formulario">Fecha Inicio</label>
                <input
                  type="date"
                  class="campo-formulario"
                  id="fechaInicioBitacora"
                />
              </div>
            </div>

            <div class="col-md-2">
              <div class="grupo-formulario">
                <label class="etiqueta-formulario">Fecha Fin</label>
                <input
                  type="date"
                  class="campo-formulario"
                  id="fechaFinBitacora"
                />
              </div>
            </div>

            <div class="col-md-2">
              <div class="grupo-formulario">
                <label class="etiqueta-formulario">&nbsp;</label>
                <button class="btn-primario w-100" id="btnFiltrarBitacora">
                  <i class="fas fa-search me-2"></i>Buscar
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Registros de Bitacora -->
        <div class="tarjeta">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="titulo-tarjeta mb-0">
              <i class="fas fa-list"></i>
              Registro de Actividades
            </h3>
            <button class="btn-exito" id="btnExportarBitacora">
              <i class="fas fa-file-excel me-2"></i>Exportar
            </button>
          </div>

          <div id="contenedorRegistros">
            <!-- Registro 1 -->
            <div class="registro-bitacora login">
              <div class="d-flex align-items-center gap-3">
                <div class="icono-accion icono-login">
                  <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <strong>FabiRamiro</strong> inicio sesion
                      <br />
                      <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>07/11/2025 15:35:34
                        <span class="ms-3">
                          <i class="fas fa-desktop me-1"></i>IP: 192.168.1.100
                        </span>
                      </small>
                    </div>
                    <span class="badge bg-primary">Login</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Registro 2 -->
            <div class="registro-bitacora crear">
              <div class="d-flex align-items-center gap-3">
                <div class="icono-accion icono-crear">
                  <i class="fas fa-plus"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <strong>FabiRamiro</strong> creo un nuevo paciente:
                      <em>Juan Perez Garcia</em>
                      <br />
                      <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>07/11/2025 14:22:15
                        <span class="ms-3">
                          <i class="fas fa-folder me-1"></i>Modulo: Pacientes
                        </span>
                      </small>
                    </div>
                    <span class="badge bg-success">Crear</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Registro 3 -->
            <div class="registro-bitacora editar">
              <div class="d-flex align-items-center gap-3">
                <div class="icono-accion icono-editar">
                  <i class="fas fa-edit"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <strong>admin</strong> modifico la tarifa:
                      <em>Consulta General</em>
                      <br />
                      <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>07/11/2025 13:15:48
                        <span class="ms-3">
                          <i class="fas fa-folder me-1"></i>Modulo: Servicios
                        </span>
                      </small>
                    </div>
                    <span class="badge bg-warning">Editar</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Registro 4 -->
            <div class="registro-bitacora eliminar">
              <div class="d-flex align-items-center gap-3">
                <div class="icono-accion icono-eliminar">
                  <i class="fas fa-trash"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <strong>admin</strong> elimino la cita #125
                      <br />
                      <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>07/11/2025 12:05:22
                        <span class="ms-3">
                          <i class="fas fa-folder me-1"></i>Modulo: Agenda
                        </span>
                      </small>
                    </div>
                    <span class="badge bg-danger">Eliminar</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Registro 5 -->
            <div class="registro-bitacora crear">
              <div class="d-flex align-items-center gap-3">
                <div class="icono-accion icono-crear">
                  <i class="fas fa-plus"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-start">
                    <div>
                      <strong>recepcion</strong> registro un pago de $500.00
                      para <em>Maria Lopez</em>
                      <br />
                      <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>07/11/2025 11:30:00
                        <span class="ms-3">
                          <i class="fas fa-folder me-1"></i>Modulo: Pagos
                        </span>
                      </small>
                    </div>
                    <span class="badge bg-success">Crear</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Paginacion -->
          <div class="d-flex justify-content-between align-items-center mt-4">
            <div>Mostrando 1 a 5 de 50 registros</div>
            <nav>
              <ul class="pagination mb-0">
                <li class="page-item disabled">
                  <a class="page-link" href="#">Anterior</a>
                </li>
                <li class="page-item active">
                  <a class="page-link" href="#">1</a>
                </li>
                <li class="page-item">
                  <a class="page-link" href="#">2</a>
                </li>
                <li class="page-item">
                  <a class="page-link" href="#">3</a>
                </li>
                <li class="page-item">
                  <a class="page-link" href="#">Siguiente</a>
                </li>
              </ul>
            </nav>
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
    <script src="../assets/js/controllers/controlador-bitacoras.js"></script>
  </body>
</html>
