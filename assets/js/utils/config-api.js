// Rutas de la API centralizadas
// Cuando cambiemos una ruta, solo la cambiamos aqui
const API_ROUTES = {
  // Autenticacion
  auth: {
    login: "../php/auth/login.php",
    logout: "../php/auth/logout.php",
    registro: "../php/auth/registro.php",
    verificarSesion: "../php/auth/verificar_sesion.php",
    verificarPermiso: "../php/auth/verificar_permiso.php",
  },

  // Usuarios
  usuarios: {
    obtener: "../php/usuarios/obtener_usuarios.php",
    guardar: "../php/usuarios/guardar_usuario.php",
    eliminar: "../php/usuarios/eliminar_usuario.php",
    obtenerPermisosDisponibles:
      "../php/usuarios/obtener_permisos_disponibles.php",
    obtenerPermisosUsuario: "../php/usuarios/obtener_permisos_usuario.php",
    actualizarPermisos: "../php/usuarios/actualizar_permisos_usuario.php",
  },

  // Pacientes
  pacientes: {
    obtener: "../php/pacientes/obtener_pacientes.php",
    registrar: "../php/pacientes/registrar_paciente.php",
    actualizar: "../php/pacientes/actualizar_paciente.php",
    eliminar: "../php/pacientes/eliminar_paciente.php",
  },

  // Medicos
  medicos: {
    obtener: "../php/medicos/obtener_medicos.php",
    registrar: "../php/medicos/registrar_medico.php",
    actualizar: "../php/medicos/actualizar_medico.php",
    eliminar: "../php/medicos/eliminar_medico.php",
  },

  // Secretarios
  secretarios: {
    obtener: "../php/secretarios/obtener_secretarios.php",
    registrar: "../php/secretarios/registrar_secretario.php",
    actualizar: "../php/secretarios/actualizar_secretario.php",
    eliminar: "../php/secretarios/eliminar_secretario.php",
    obtenerMedicos: "../php/secretarios/obtener_medicos_secretario.php",
    asignarMedico: "../php/secretarios/asignar_medico_secretario.php",
  },

  // Especialidades
  especialidades: {
    obtener: "../php/especialidades/obtener_especialidades.php",
    registrar: "../php/especialidades/registrar_especialidad.php",
    actualizar: "../php/especialidades/actualizar_especialidad.php",
    eliminar: "../php/especialidades/eliminar_especialidad.php",
  },

  // Servicios
  servicios: {
    obtener: "../php/servicios/obtener_servicios.php",
    registrar: "../php/servicios/registrar_servicio.php",
    actualizar: "../php/servicios/actualizar_servicio.php",
    eliminar: "../php/servicios/eliminar_servicio.php",
  },

  // Agenda
  agenda: {
    obtenerCitas: "../php/agenda/obtener_citas.php",
    registrarCita: "../php/agenda/registrar_cita.php",
    actualizarCita: "../php/agenda/actualizar_cita.php",
    cancelarCita: "../php/agenda/cancelar_cita.php",
    abrirConsulta: "../php/agenda/abrir_consulta.php",
  },

  // Expedientes
  expedientes: {
    obtener: "../php/expedientes/obtener_expedientes.php",
    obtenerDetalle: "../php/expedientes/obtener_expediente.php",
    actualizar: "../php/expedientes/actualizar_expediente.php",
    eliminar: "../php/expedientes/eliminar_expediente.php",
    agregarServicio: "../php/expedientes/agregar_servicio_expediente.php",
    eliminarServicio: "../php/expedientes/eliminar_servicio_expediente.php",
    cerrarConsulta: "../php/expedientes/cerrar_consulta.php",
  },

  // Pagos
  pagos: {
    obtener: "../php/pagos/obtener_pagos.php",
    registrar: "../php/pagos/registrar_pago.php",
    actualizar: "../php/pagos/actualizar_pago.php",
    eliminar: "../php/pagos/eliminar_pago.php",
  },

  // Bitacoras
  bitacoras: {
    obtener: "../php/bitacoras/obtener_bitacoras.php",
    exportar: "../php/bitacoras/exportar_bitacoras.php",
  },
};

// Lo hacemos global
window.API_ROUTES = API_ROUTES;
