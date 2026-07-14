<?php
// Incluir helper de permisos
require_once __DIR__ . '/../../php/utils/permisos-helper.php';
?>

<!-- Overlay para el menu lateral en mobile -->
<div class="overlay" id="overlay"></div>

<!-- Navegacion del menu lateral para mobile -->
<nav class="navegacion-lateral" id="navegacionLateral">
  <div class="encabezado-lateral">
    <button class="btn-cerrar-lateral" id="btnCerrarLateral">
      <i class="fas fa-times"></i>
    </button>
    <h3>Menu</h3>
  </div>
  <ul class="menu-lateral">
    <?php
    // Dashboard - siempre visible
    renderizarItemMenu('dashboard.php', 'fas fa-home', 'Dashboard', [], 'lateral');
    
    // Pacientes
    renderizarItemMenu('pacientes.php', 'fas fa-user-injured', 'Pacientes', [], 'lateral');
    
    // Agenda
    renderizarItemMenu('agenda.php', 'fas fa-calendar-alt', 'Agenda', [], 'lateral');
    
    // Expedientes - solo médicos
    renderizarItemMenu('expedientes.php', 'fas fa-file-medical', 'Expedientes', ['medico-only'], 'lateral');
    
    // Médicos
    renderizarItemMenu('medicos.php', 'fas fa-user-md', 'Medicos', [], 'lateral');
    
    // Secretarios
    renderizarItemMenu('secretarios.php', 'fas fa-user-tie', 'Secretarios', [], 'lateral');
    
    // Reportes
    renderizarItemMenu('reportes.php', 'fas fa-chart-bar', 'Reportes', [], 'lateral');
    
    // Pagos
    renderizarItemMenu('pagos.php', 'fas fa-credit-card', 'Pagos', [], 'lateral');
    
    // Servicios
    renderizarItemMenu('servicios.php', 'fas fa-dollar-sign', 'Servicios', [], 'lateral');
    
    // Bitácoras
    renderizarItemMenu('bitacoras.php', 'fas fa-history', 'Bitacoras', [], 'lateral');
    
    // Especialidades
    renderizarItemMenu('especialidades.php', 'fas fa-stethoscope', 'Especialidades', [], 'lateral');
    
    // Usuarios - solo administradores
    renderizarItemMenu('usuarios.php', 'fas fa-users-cog', 'Usuarios', ['admin-only'], 'lateral');
    ?>
  </ul>
</nav>