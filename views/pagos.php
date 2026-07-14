<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Pagos - Clinica Lo Mismo Pero Mas Barato</title>

    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    />
    <link rel="stylesheet" href="../assets/css/estilos-globales.css" />
  </head>
  <body>
    <?php include 'components/navbar-lateral.php'; ?>

    <div class="contenedor-principal">
      <?php include 'components/header.php'; ?>

      <main class="contenido-principal">
        <div
          class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2"
        >
          <h2 class="titulo-seccion mb-0">
            <i class="fas fa-credit-card me-2"></i>Control de Pagos
          </h2>
          <button class="btn-primario" id="btnNuevoPago">
            <i class="fas fa-plus me-2"></i>Registrar Pago
          </button>
        </div>

        <!-- Resumen de Pagos -->
        <div class="row mb-4">
          <div class="col-md-3 col-sm-6 mb-3">
            <div class="tarjeta-estadistica">
              <div class="icono-estadistica icono-verde">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="info-estadistica">
                <h3 id="pagosPagados">$45,800</h3>
                <p>Pagos Completados</p>  
              </div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6 mb-3">
            <div class="tarjeta-estadistica">
              <div class="icono-estadistica icono-naranja">
                <i class="fas fa-clock"></i>
              </div>
              <div class="info-estadistica">
                <h3 id="pagosPendientes">$12,500</h3>
                <p>Pagos Pendientes</p>
              </div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6 mb-3">
            <div class="tarjeta-estadistica">
              <div class="icono-estadistica icono-rojo">
                <i class="fas fa-exclamation-triangle"></i>
              </div>
              <div class="info-estadistica">
                <h3 id="pagosVencidos">$3,200</h3>
                <p>Pagos Vencidos</p>
              </div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6 mb-3">
            <div class="tarjeta-estadistica">
              <div class="icono-estadistica icono-azul">
                <i class="fas fa-calendar-day"></i>
              </div>
              <div class="info-estadistica">
                <h3 id="pagosHoy">$5,200</h3>
                <p>Pagos de Hoy</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Vista Lista de Pagos -->
        <div id="vistaListaPagos">
          <div class="tarjeta">
            <div class="row mb-3">
              <div class="col-md-5">
                <div class="input-group">
                  <span class="input-group-text">
                    <i class="fas fa-search"></i>
                  </span>
                  <input
                    type="text"
                    class="form-control"
                    id="inputBuscarPago"
                    placeholder="Buscar por paciente, folio"
                  />
                </div>
              </div>
              <div class="col-md-3">
                <select class="form-select" id="filtroEstadoPago">
                  <option value="">Todos los estados</option>
                  <option value="pagado">Pagado</option>
                  <option value="pendiente">Pendiente</option>
                  <option value="vencido">Vencido</option>
                </select>
              </div>
              <div class="col-md-2">
                <input type="date" class="form-control" id="filtroDesdeFecha" />
              </div>
              <div class="col-md-2">
                <input type="date" class="form-control" id="filtroHastaFecha" />
              </div>
            </div>

            <div class="table-responsive">
              <table class="tabla-personalizada">
                <thead>
                  <tr>
                    <th>Folio</th>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Cita</th>
                    <th>Concepto</th>
                    <th>Monto</th>
                    <th>Metodo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody id="tablaPagos">
                  <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                      <i class="fas fa-inbox fa-2x d-block mb-2"></i>
                      <span>Sin pagos registrados</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
              <div>Mostrando 1 a 3 de 3 registros</div>
              <nav>
                <ul class="pagination mb-0">
                  <li class="page-item disabled">
                    <a class="page-link" href="#">Anterior</a>
                  </li>
                  <li class="page-item active">
                    <a class="page-link" href="#">1</a>
                  </li>
                  <li class="page-item disabled">
                    <a class="page-link" href="#">Siguiente</a>
                  </li>
                </ul>
              </nav>
            </div>
          </div>
        </div>

        <!-- Vista Formulario Pago -->
        <div id="vistaFormularioPago" style="display: none">
          <div class="tarjeta">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <h3 class="titulo-tarjeta mb-0">
                <i class="fas fa-cash-register"></i>
                <span id="tituloFormularioPago">Registrar Pago</span>
              </h3>
              <button class="btn-secundario" id="btnVolverListaPagos">
                <i class="fas fa-arrow-left me-2"></i>Volver
              </button>
            </div>

            <form id="formularioPago">
              <div class="row">
                <div class="col-md-6">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-user-injured me-2"></i>Paciente
                    </label>
                    <select class="campo-formulario" id="pacientePago" required>
                      <option value="">Selecciona un paciente...</option>
                    </select>
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-link me-2"></i>Cita relacionada
                    </label>
                    <select class="campo-formulario" id="citaPago" disabled>
                      <option value="">Sin vincular</option>
                    </select>
                    <small class="text-muted"
                      >Selecciona primero al paciente para ver sus citas
                      pendientes.</small
                    >
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-calendar me-2"></i>Fecha de Pago
                    </label>
                    <input
                      type="date"
                      class="campo-formulario"
                      id="fechaPago"
                      required
                    />
                  </div>
                </div>

                <div class="col-md-12">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-file-alt me-2"></i>Concepto
                    </label>
                    <input
                      type="text"
                      class="campo-formulario"
                      id="conceptoPago"
                      placeholder="Ej: Consulta General, Estudios, etc"
                      required
                    />
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-dollar-sign me-2"></i>Monto
                    </label>
                    <input
                      type="number"
                      step="0.01"
                      class="campo-formulario"
                      id="montoPago"
                      placeholder="0.00"
                      required
                    />
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-credit-card me-2"></i>Metodo de Pago
                    </label>
                    <select class="campo-formulario" id="metodoPago" required>
                      <option value="">Selecciona...</option>
                      <option value="efectivo">Efectivo</option>
                      <option value="tarjeta">Tarjeta</option>
                      <option value="transferencia">Transferencia</option>
                    </select>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-receipt me-2"></i>Numero de Referencia
                    </label>
                    <input
                      type="text"
                      class="campo-formulario"
                      id="referenciaPago"
                      placeholder="Opcional"
                    />
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-signal me-2"></i>Estado del Pago
                    </label>
                    <select class="campo-formulario" id="estadoPago" required>
                      <option value="pagado" selected>Pagado</option>
                      <option value="pendiente">Pendiente</option>
                      <option value="vencido">Vencido</option>
                    </select>
                  </div>
                </div>

                <div class="col-md-12">
                  <div class="grupo-formulario">
                    <label class="etiqueta-formulario">
                      <i class="fas fa-comment me-2"></i>Observaciones
                    </label>
                    <textarea
                      class="campo-formulario"
                      id="observacionesPago"
                      rows="3"
                      placeholder="Notas adicionales del pago"
                    ></textarea>
                  </div>
                </div>
              </div>

              <div class="d-flex gap-2 justify-content-end mt-4">
                <button
                  type="button"
                  class="btn-secundario"
                  id="btnCancelarFormPago"
                >
                  <i class="fas fa-times me-2"></i>Cancelar
                </button>
                <button type="submit" class="btn-primario">
                  <i class="fas fa-save me-2"></i>Guardar Pago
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
    <script src="../assets/js/controllers/controlador-pagos.js"></script>
  </body>
</html>
