<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Expedientes Clinicos - Clinica Lo Mismo Pero Mas Barato</title>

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
      .expediente-card {
        border-left: 4px solid var(--color-principal);
        transition: all 0.3s;
      }

      .expediente-card:hover {
        box-shadow: 0 5px 20px rgba(0, 160, 227, 0.2);
        transform: translateY(-2px);
      }

      .estado-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
      }

      .estado-abierto {
        background: #28a745;
        color: white;
      }

      .estado-en-proceso {
        background: #ffc107;
        color: #000;
      }

      .estado-cerrado {
        background: #6c757d;
        color: white;
      }

      .servicio-item {
        background: #f8f9fa;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
      }

      .voucher-container {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        max-width: 800px;
        margin: 0 auto;
      }

      .voucher-header {
        text-align: center;
        border-bottom: 3px solid var(--color-principal);
        padding-bottom: 20px;
        margin-bottom: 20px;
      }

      .tabla-voucher {
        width: 100%;
        margin: 20px 0;
      }

      .tabla-voucher th,
      .tabla-voucher td {
        padding: 10px;
        border-bottom: 1px solid #ddd;
      }

      .total-row {
        font-size: 1.2rem;
        font-weight: bold;
        background: var(--color-fondo);
      }

      .is-invalid {
        border: 2px solid #dc3545 !important;
        background-color: #fff5f5 !important;
        animation: shake 0.3s ease;
      }

      @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
      }

      @media print {
        .no-print {
          display: none !important;
        }
      }
    </style>
  </head>
  <body>
    <?php include 'components/navbar-lateral.php'; ?>

    <div class="contenedor-principal">
      <?php include 'components/header.php'; ?>

      <main class="contenido-principal">
        <!-- Vista Lista de Expedientes -->
        <div id="vistaListaExpedientes">
          <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h2 class="titulo-seccion mb-0">
              <i class="fas fa-file-medical me-2"></i>Expedientes Clinicos
            </h2>
            <button class="btn-primario" id="btnFiltros">
              <i class="fas fa-filter me-2"></i>Filtros
            </button>
          </div>

          <!-- Filtros -->
          <div class="tarjeta mb-4" id="seccionFiltros" style="display: none">
            <div class="row g-3">
              <div class="col-md-3">
                <label class="etiqueta-formulario">Estado</label>
                <select class="campo-formulario" id="filtroEstado">
                  <option value="">Todos</option>
                  <option value="Abierto">Abierto</option>
                  <option value="En Proceso">En Proceso</option>
                  <option value="Cerrado">Cerrado</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="etiqueta-formulario">Fecha Inicio</label>
                <input type="date" class="campo-formulario" id="filtroFechaInicio" />
              </div>
              <div class="col-md-3">
                <label class="etiqueta-formulario">Fecha Fin</label>
                <input type="date" class="campo-formulario" id="filtroFechaFin" />
              </div>
              <div class="col-md-3 d-flex align-items-end">
                <button class="btn-primario w-100" id="btnAplicarFiltros">
                  <i class="fas fa-search me-2"></i>Buscar
                </button>
              </div>
            </div>
          </div>

          <!-- Tabla de Expedientes -->
          <div class="tarjeta">
            <div class="table-responsive">
              <table class="tabla-personalizada">
                <thead>
                  <tr>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Medico</th>
                    <th>Diagnostico</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody id="tablaExpedientes">
                  <tr>
                    <td colspan="6" class="text-center">
                      <i class="fas fa-spinner fa-spin me-2"></i>Cargando...
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Vista Detalle/Edicion Expediente -->
        <div id="vistaDetalleExpediente" style="display: none">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="titulo-seccion mb-0">
              <i class="fas fa-file-medical-alt me-2"></i>
              <span id="tituloDetalle">Expediente Clinico</span>
            </h2>
            <button class="btn-secundario" id="btnVolverLista">
              <i class="fas fa-arrow-left me-2"></i>Volver
            </button>
          </div>

          <!-- Informacion del Paciente -->
          <div class="tarjeta mb-4">
            <h3 class="titulo-tarjeta"><i class="fas fa-user-injured"></i> Paciente</h3>
            <div class="row" id="infoPaciente">
              <div class="col-md-4">
                <strong>Nombre:</strong> <span id="nombrePaciente">-</span>
              </div>
              <div class="col-md-2">
                <strong>Edad:</strong> <span id="edadPaciente">-</span>
              </div>
              <div class="col-md-2">
                <strong>Sexo:</strong> <span id="sexoPaciente">-</span>
              </div>
              <div class="col-md-4">
                <strong>CURP:</strong> <span id="curpPaciente">-</span>
              </div>
              <div class="col-md-6 mt-2">
                <strong>Alergias:</strong> <span id="alergiasPaciente">-</span>
              </div>
              <div class="col-md-6 mt-2">
                <strong>Antecedentes:</strong> <span id="antecedentesPaciente">-</span>
              </div>
            </div>
          </div>

          <!-- Formulario de Expediente -->
          <div class="tarjeta mb-4">
            <h3 class="titulo-tarjeta"><i class="fas fa-notes-medical"></i> Informacion Clinica</h3>
            <form id="formularioExpediente" novalidate>
              <input type="hidden" id="idExpediente" />
              <div class="row">
                <div class="col-md-12 mb-3">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-thermometer-half me-2"></i>Sintomas
                  </label>
                  <textarea
                    class="campo-formulario"
                    id="sintomas"
                    rows="3"
                    placeholder="Describa los sintomas del paciente"
                  ></textarea>
                </div>

                <div class="col-md-12 mb-3">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-diagnoses me-2"></i>Diagnostico
                  </label>
                  <textarea
                    class="campo-formulario"
                    id="diagnostico"
                    rows="3"
                    placeholder="Describa el diagnostico"
                    required
                  ></textarea>
                </div>

                <div class="col-md-12 mb-3">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-pills me-2"></i>Tratamiento
                  </label>
                  <textarea
                    class="campo-formulario"
                    id="tratamiento"
                    rows="3"
                    placeholder="Describa el tratamiento recomendado"
                    required
                  ></textarea>
                </div>

                <div class="col-md-12 mb-3">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-prescription me-2"></i>Receta Medica
                  </label>
                  <textarea
                    class="campo-formulario"
                    id="recetaMedica"
                    rows="2"
                    placeholder="Medicamentos prescritos"
                  ></textarea>
                </div>

                <div class="col-md-12 mb-3">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-sticky-note me-2"></i>Notas Adicionales
                  </label>
                  <textarea
                    class="campo-formulario"
                    id="notasAdicionales"
                    rows="2"
                    placeholder="Observaciones adicionales"
                  ></textarea>
                </div>

                <div class="col-md-6 mb-3">
                  <label class="etiqueta-formulario">
                    <i class="fas fa-calendar-check me-2"></i>Proxima Cita
                  </label>
                  <input type="datetime-local" class="campo-formulario" id="proximaCita" />
                </div>

                <div class="col-md-12">
                  <button type="submit" class="btn-primario" id="btnGuardarExpediente">
                    <i class="fas fa-save me-2"></i>Guardar Cambios
                  </button>
                </div>
              </div>
            </form>
          </div>

          <!-- Servicios -->
          <div class="tarjeta mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h3 class="titulo-tarjeta mb-0">
                <i class="fas fa-concierge-bell"></i> Servicios Adicionales
              </h3>
              <button class="btn-primario btn-sm" id="btnAgregarServicio">
                <i class="fas fa-plus me-2"></i>Agregar Servicio
              </button>
            </div>

            <div id="listaServicios">
              <!-- Se llena dinamicamente -->
            </div>

            <!-- Totales -->
            <div class="mt-4 p-3" style="background: var(--color-fondo); border-radius: 8px">
              <div class="row">
                <div class="col-md-8 text-end">
                  <strong>Subtotal Servicios:</strong>
                </div>
                <div class="col-md-4 text-end">
                  $<span id="totalServicios">0.00</span>
                </div>
              </div>
              <div class="row mt-2">
                <div class="col-md-8 text-end">
                  <strong>Consulta Medica:</strong>
                </div>
                <div class="col-md-4 text-end">
                  $<span id="tarifaConsulta">0.00</span>
                </div>
              </div>
              <div class="row mt-3 pt-3" style="border-top: 2px solid var(--color-principal)">
                <div class="col-md-8 text-end">
                  <strong style="font-size: 1.2rem">TOTAL:</strong>
                </div>
                <div class="col-md-4 text-end">
                  <strong style="font-size: 1.2rem; color: var(--color-principal)">
                    $<span id="totalGeneral">0.00</span>
                  </strong>
                </div>
              </div>
            </div>
          </div>

          <!-- Acciones del Expediente -->
          <div class="tarjeta" id="accionesExpediente">
            <div class="d-flex gap-2 flex-wrap">
              <button class="btn-primario" id="btnCerrarConsulta">
                <i class="fas fa-check-circle me-2"></i>Cerrar Consulta y Generar Voucher
              </button>
              <button class="btn btn-danger" id="btnEliminarExpediente">
                <i class="fas fa-trash me-2"></i>Eliminar Expediente
              </button>
            </div>
          </div>
        </div>

        <!-- Vista Voucher -->
        <div id="vistaVoucher" style="display: none">
          <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h2 class="titulo-seccion mb-0">
              <i class="fas fa-receipt me-2"></i>Voucher de Consulta
            </h2>
            <div>
              <button class="btn-primario me-2" id="btnImprimirVoucher">
                <i class="fas fa-print me-2"></i>Imprimir
              </button>
              <button class="btn-secundario" id="btnVolverDesdeVoucher">
                <i class="fas fa-arrow-left me-2"></i>Volver
              </button>
            </div>
          </div>

          <div class="voucher-container">
            <div class="voucher-header">
              <h1 style="color: var(--color-principal); margin-bottom: 5px">
                Clinica Lo Mismo Pero Mas Barato
              </h1>
              <p class="mb-2">VOUCHER DE CONSULTA MeDICA</p>
              <p class="mb-0"><strong>Folio:</strong> <span id="voucherFolio">-</span></p>
              <p class="mb-0"><strong>Fecha:</strong> <span id="voucherFecha">-</span></p>
            </div>

            <div class="row mb-4">
              <div class="col-md-6">
                <h5 style="color: var(--color-principal)">Datos del Paciente</h5>
                <p class="mb-1"><strong>Nombre:</strong> <span id="voucherPaciente">-</span></p>
              </div>
              <div class="col-md-6">
                <h5 style="color: var(--color-principal)">Datos del Medico</h5>
                <p class="mb-1"><strong>Nombre:</strong> <span id="voucherMedico">-</span></p>
              </div>
            </div>

            <div class="mb-4">
              <h5 style="color: var(--color-principal)">Informacion Clinica</h5>
              <p class="mb-1"><strong>Diagnostico:</strong> <span id="voucherDiagnostico">-</span></p>
              <p class="mb-1"><strong>Tratamiento:</strong> <span id="voucherTratamiento">-</span></p>
            </div>

            <div>
              <h5 style="color: var(--color-principal)">Detalle de Cargos</h5>
              <table class="tabla-voucher">
                <thead>
                  <tr style="background: var(--color-fondo)">
                    <th>Concepto</th>
                    <th style="text-align: center">Cantidad</th>
                    <th style="text-align: right">Precio Unit.</th>
                    <th style="text-align: right">Subtotal</th>
                  </tr>
                </thead>
                <tbody id="voucherServicios">
                  <tr>
                    <td>Consulta Medica</td>
                    <td style="text-align: center">1</td>
                    <td style="text-align: right" id="voucherTarifaConsulta">$0.00</td>
                    <td style="text-align: right" id="voucherSubtotalConsulta">$0.00</td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr class="total-row">
                    <td colspan="3" style="text-align: right">TOTAL A PAGAR:</td>
                    <td style="text-align: right">$<span id="voucherTotal">0.00</span></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <div class="mt-4 text-center" style="font-size: 0.9rem; color: #666">
              <p class="mb-0">Este voucher no constituye un comprobante fiscal</p>
              <p>Gracias por su visita</p>
            </div>
          </div>
        </div>
      </main>

      <?php include 'components/navbar-inferior.php'; ?>
    </div>

    <!-- Modal Agregar Servicio -->
    <div class="modal fade" id="modalAgregarServicio" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">
              <i class="fas fa-plus-circle me-2"></i>Agregar Servicio
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <form id="formularioAgregarServicio">
              <div class="grupo-formulario">
                <label class="etiqueta-formulario">Servicio</label>
                <select class="campo-formulario" id="servicioSeleccionado" required>
                  <option value="">Seleccione un servicio...</option>
                </select>
              </div>
              <div class="grupo-formulario">
                <label class="etiqueta-formulario">Cantidad</label>
                <input
                  type="number"
                  class="campo-formulario"
                  id="cantidadServicio"
                  min="1"
                  value="1"
                  required
                />
              </div>
              <div class="grupo-formulario">
                <label class="etiqueta-formulario">Observaciones</label>
                <textarea class="campo-formulario" id="observacionesServicio" rows="2"></textarea>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="btn-primario" id="btnConfirmarServicio">
              <i class="fas fa-check me-2"></i>Agregar
            </button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.1/anime.min.js"></script>

    <script src="../assets/js/utils/navegacion.js"></script>
    <script src="../assets/js/utils/permisos-manager.js"></script>
    <script src="../assets/js/utils/sesion-manager.js"></script>
    <script src="../assets/js/utils/validaciones.js"></script>
    <script src="../assets/js/controllers/controlador-expedientes.js"></script>
  </body>
</html>
