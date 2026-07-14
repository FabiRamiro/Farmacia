<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reportes - Clinica Lo Mismo Pero Mas Barato</title>

  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
    rel="stylesheet" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="../assets/css/estilos-globales.css" />
</head>

<body>
  <?php include 'components/navbar-lateral.php'; ?>

  <div class="contenedor-principal">
    <?php include 'components/header.php'; ?>

    <main class="contenido-principal">
      <h2 class="titulo-seccion">
        <i class="fas fa-chart-bar me-2"></i>Reportes
      </h2>

      <!-- Filtros de Reportes -->
      <div class="tarjeta mb-4">
        <h3 class="titulo-tarjeta">
          <i class="fas fa-filter"></i>
          Filtros de Busqueda
        </h3>
        <div class="row">
          <div class="col-md-4">
            <div class="grupo-formulario">
              <label class="etiqueta-formulario">Tipo de Reporte</label>
              <select class="campo-formulario" id="tipoReporte">
                <option value="citas">Citas</option>
                <option value="pacientes">Pacientes</option>
                <option value="ingresos">Ingresos</option>
                <option value="medicos">Medicos</option>
              </select>
            </div>
          </div>

          <div class="col-md-4">
            <div class="grupo-formulario">
              <label class="etiqueta-formulario">Fecha Inicio</label>
              <input type="date" class="campo-formulario" id="fechaInicio" />
            </div>
          </div>

          <div class="col-md-4">
            <div class="grupo-formulario">
              <label class="etiqueta-formulario">Fecha Fin</label>
              <input type="date" class="campo-formulario" id="fechaFin" />
            </div>
          </div>


        </div>
      </div>

      <!-- Resumen de las Estadisticas -->
      <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
          <div class="tarjeta-estadistica">
            <div class="icono-estadistica icono-azul">
              <i class="fas fa-calendar-check"></i>
            </div>
            <div class="info-estadistica">
              <h3 id="totalCitasReporte">320</h3>
              <p>Total Citas</p>
            </div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3">
          <div class="tarjeta-estadistica">
            <div class="icono-estadistica icono-verde">
              <i class="fas fa-user-injured"></i>
            </div>
            <div class="info-estadistica">
              <h3 id="totalPacientesReporte">150</h3>
              <p>Pacientes Atendidos</p>
            </div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3">
          <div class="tarjeta-estadistica">
            <div class="icono-estadistica icono-naranja">
              <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="info-estadistica">
              <h3 id="ingresosReporte">$85K</h3>
              <p>Ingresos</p>
            </div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3">
          <div class="tarjeta-estadistica">
            <div class="icono-estadistica icono-rojo">
              <i class="fas fa-percentage"></i>
            </div>
            <div class="info-estadistica">
              <h3 id="tasaOcupacion">85%</h3>
              <p>Tasa de Ocupacion</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Graficas -->
      <div class="row">
        <div class="col-lg-8 mb-4">
          <div class="tarjeta">
            <div
              class="d-flex justify-content-between align-items-center mb-3">
              <h3 class="titulo-tarjeta mb-0">
                <i class="fas fa-chart-area"></i>
                Tendencia de Citas
              </h3>
              <button class="btn-secundario" id="btnExportarGrafica">
                <i class="fas fa-download me-2"></i>Exportar
              </button>
            </div>
            <div id="graficaTendenciaCitas"></div>
          </div>
        </div>

        <div class="col-lg-4 mb-4">
          <div class="tarjeta">
            <h3 class="titulo-tarjeta">
              <i class="fas fa-chart-pie"></i>
              Distribucion por Especialidad
            </h3>
            <div id="graficaDistribucion"></div>
          </div>
        </div>
      </div>

      <!-- Tabla de Datos -->
      <div class="tarjeta">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h3 class="titulo-tarjeta mb-0">
            <i class="fas fa-table"></i>
            Detalle de Datos
          </h3>
          <div>
            <button class="btn-exito me-2" id="btnExportarExcel">
              <i class="fas fa-file-excel me-2"></i>Exportar a Excel
            </button>
            <button class="btn-primario" id="btnExportarPDF">
              <i class="fas fa-file-pdf me-2"></i>Exportar a PDF
            </button>
          </div>
        </div>
        <div class="table-responsive">
          <table class="tabla-personalizada" id="tablaDatosReporte">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Paciente</th>
                <th>Medico</th>
                <th>Especialidad</th>
                <th>Monto</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>07/11/2025</td>
                <td>Juan Perez</td>
                <td>Dr. Garcia</td>
                <td>Medicina General</td>
                <td>$500</td>
                <td><span class="badge bg-success">Completada</span></td>
              </tr>
              <tr>
                <td>07/11/2025</td>
                <td>Mario Punto Dev</td>
                <td>Dra. Martinez</td>
                <td>Cardiologia</td>
                <td>$800</td>
                <td><span class="badge bg-success">Completada</span></td>
              </tr>
              <tr>
                <td>06/11/2025</td>
                <td>Pedro Gonzalez</td>
                <td>Dr. Garcia</td>
                <td>Medicina General</td>
                <td>$500</td>
                <td><span class="badge bg-warning">Pendiente</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>

    <?php include 'components/navbar-inferior.php'; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.1/anime.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

  <script src="../assets/js/utils/navegacion.js"></script>
  <script src="../assets/js/utils/permisos-manager.js"></script>
  <script src="../assets/js/utils/sesion-manager.js"></script>
  <script src="../assets/js/utils/validaciones.js"></script>
  <script src="../assets/js/controllers/controlador-reportes.js"></script>
</body>

</html>