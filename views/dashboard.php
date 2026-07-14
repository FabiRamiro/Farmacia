<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard - Clinica Lo Mismo Pero Mas Barato</title>

    <!-- Bootstrap CSS -->
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />

    <!-- Font Awesome -->
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    />

    <!-- CSS de la pagina -->
    <link rel="stylesheet" href="../assets/css/estilos-globales.css" />
  </head>
  <body>
    <?php include 'components/navbar-lateral.php'; ?>

    <div class="contenedor-principal">
      <?php include 'components/header.php'; ?>

      <!-- Contenido Principal -->
      <main class="contenido-principal">
        <h2 class="titulo-seccion">
          <i class="fas fa-tachometer-alt me-2"></i>Dashboard
        </h2>

        <!-- Estadisticas -->
        <div class="row mb-4">
          <div class="col-md-3 col-sm-6 mb-3">
            <div class="tarjeta-estadistica">
              <div class="icono-estadistica icono-azul">
                <i class="fas fa-user-injured"></i>
              </div>
              <div class="info-estadistica">
                <h3 id="totalPacientes">0</h3>
                <p>Pacientes Activos</p>
              </div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6 mb-3">
            <div class="tarjeta-estadistica">
              <div class="icono-estadistica icono-verde">
                <i class="fas fa-calendar-check"></i>
              </div>
              <div class="info-estadistica">
                <h3 id="citasHoy">0</h3>
                <p>Citas Hoy</p>
              </div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6 mb-3">
            <div class="tarjeta-estadistica">
              <div class="icono-estadistica icono-naranja">
                <i class="fas fa-user-md"></i>
              </div>
              <div class="info-estadistica">
                <h3 id="totalMedicos">0</h3>
                <p>Medicos</p>
              </div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6 mb-3">
            <div class="tarjeta-estadistica">
              <div class="icono-estadistica icono-rojo">
                <i class="fas fa-dollar-sign"></i>
              </div>
              <div class="info-estadistica">
                <h3 id="ingresosMes">$0.00</h3>
                <p>Ingresos del Mes</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Graficas -->
        <div class="row">
          <div class="col-lg-8 mb-4">
            <div class="tarjeta">
              <h3 class="titulo-tarjeta">
                <i class="fas fa-chart-line"></i>
                Citas por Mes
              </h3>
              <div id="graficaCitas"></div>
            </div>
          </div>

          <div class="col-lg-4 mb-4">
            <div class="tarjeta">
              <h3 class="titulo-tarjeta">
                <i class="fas fa-chart-pie"></i>
                Pacientes por Especialidad
              </h3>
              <div id="graficaEspecialidades"></div>
            </div>
          </div>
        </div>

        <!-- Citas Proximas -->
        <div class="row">
          <div class="col-12">
            <div class="tarjeta">
              <h3 class="titulo-tarjeta">
                <i class="fas fa-calendar-alt"></i>
                Proximas Citas
              </h3>
              <div class="table-responsive">
                <table class="tabla-personalizada">
                  <thead>
                    <tr>
                      <th>Paciente</th>
                      <th>Medico</th>
                      <th>Fecha</th>
                      <th>Hora</th>
                      <th>Estado</th>
                    </tr>
                  </thead>
                  <tbody id="tablaCitasProximas">
                    <!-- Datos dinamicos -->
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </main>

      <?php include 'components/navbar-inferior.php'; ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.1/anime.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <script src="../assets/js/utils/navegacion.js"></script>
    <script src="../assets/js/utils/permisos-manager.js"></script>
    <script src="../assets/js/utils/sesion-manager.js"></script>
    <script src="../assets/js/controllers/controlador-dashboard.js"></script>
  </body>
</html>
