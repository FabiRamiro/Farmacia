<?php
// Incluir helper de permisos
require_once __DIR__ . '/../../php/utils/permisos-helper.php';
?>

<!-- Navegacion (navbar) Inferior -->
<nav class="navegacion-inferior">
  <ul class="menu-navegacion">
    <?php
    // Dashboard - siempre visible
    renderizarItemMenu('dashboard.php', 'fas fa-home', 'Inicio', [], 'inferior');
    
    // Pacientes
    renderizarItemMenu('pacientes.php', 'fas fa-user-injured', 'Pacientes', [], 'inferior');
    
    // Agenda
    renderizarItemMenu('agenda.php', 'fas fa-calendar-alt', 'Agenda', [], 'inferior');
    
    // Médicos
    renderizarItemMenu('medicos.php', 'fas fa-user-md', 'Medicos', [], 'inferior');
    
    // Secretarios
    renderizarItemMenu('secretarios.php', 'fas fa-user-tie', 'Secretarios', [], 'inferior');
    
    // Reportes
    renderizarItemMenu('reportes.php', 'fas fa-chart-bar', 'Reportes', [], 'inferior');
    
    // Pagos
    renderizarItemMenu('pagos.php', 'fas fa-credit-card', 'Pagos', [], 'inferior');
    
    // Servicios
    renderizarItemMenu('servicios.php', 'fas fa-dollar-sign', 'Servicios', [], 'inferior');
    
    // Bitácoras
    renderizarItemMenu('bitacoras.php', 'fas fa-history', 'Bitacoras', [], 'inferior');
    
    // Especialidades
    renderizarItemMenu('especialidades.php', 'fas fa-stethoscope', 'Especialidades', [], 'inferior');
    
    // Expedientes - solo médicos
    renderizarItemMenu('expedientes.php', 'fas fa-file-medical', 'Expedientes', ['medico-only'], 'inferior');
    
    // Usuarios - solo administradores
    renderizarItemMenu('usuarios.php', 'fas fa-users-cog', 'Usuarios', ['admin-only'], 'inferior');
    ?>
  </ul>
</nav>
