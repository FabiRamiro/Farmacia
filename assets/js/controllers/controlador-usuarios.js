/* Controlador Usuarios - gestion de usuarios del sistema (solo administradores) */

// cuando carga la pagina verificamos que sea administrador
document.addEventListener("DOMContentLoaded", function () {
  // solo los administradores pueden acceder a esta seccion
  const rol = sessionStorage.getItem("rol");
  if (rol !== "Administrador") {
    Swal.fire({
      icon: "error",
      title: "Acceso denegado",
      text: "Solo los administradores pueden acceder a esta seccion",
      confirmButtonColor: "#00a0e3",
    }).then(() => {
      window.location.href = "dashboard.php";
    });
    return;
  }

  cargarUsuarios();
  configurarEventos();
});

// array para almacenar los usuarios cargados
let usuariosData = [];

// configuramos todos los eventos del modulo
function configurarEventos() {
  // boton para crear nuevo usuario
  document
    .getElementById("btnNuevoUsuario")
    .addEventListener("click", mostrarFormularioNuevo);

  // botones para volver a la lista
  document
    .getElementById("btnVolverListaUsuarios")
    .addEventListener("click", mostrarListaUsuarios);
  document
    .getElementById("btnCancelarFormUsuario")
    .addEventListener("click", mostrarListaUsuarios);

  // envio del formulario
  document
    .getElementById("formularioUsuario")
    .addEventListener("submit", guardarUsuario);

  // filtros de busqueda
  document
    .getElementById("inputBuscarUsuario")
    .addEventListener("input", filtrarUsuarios);
  document
    .getElementById("filtroRol")
    .addEventListener("change", filtrarUsuarios);
  document
    .getElementById("filtroEstado")
    .addEventListener("change", filtrarUsuarios);

  // boton cerrar sesion
  document
    .getElementById("btnCerrarSesion")
    .addEventListener("click", function () {
      cerrarSesionManual();
    });

  // mostramos el nombre del usuario logueado
  const nombreUsuario = sessionStorage.getItem("usuario") || "Admin";
  document.getElementById("nombreUsuario").textContent = nombreUsuario;
  document.getElementById("inicialesUsuario").textContent = nombreUsuario
    .charAt(0)
    .toUpperCase();

  // cuando cambia el rol actualizamos el grid de permisos
  document.getElementById("usuarioRol").addEventListener("change", function () {
    const rol = this.value;
    if (rol && rol !== "Administrador") {
      cargarPermisosGrid(rol);
    } else {
      // los admins tienen todos los permisos
      document.getElementById("permisosGrid").innerHTML =
        '<p class="text-muted"><i class="fas fa-info-circle me-2"></i>Los administradores tienen acceso a todos los modulos</p>';
    }
  });
}

// cargamos los usuarios desde el servidor
function cargarUsuarios() {
  fetch("../php/usuarios/obtener_usuarios.php")
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        usuariosData = data.data;
        renderizarUsuarios(usuariosData);
      } else {
        mostrarError(data.message);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      mostrarError("Error al cargar usuarios");
    });
}

// renderizamos las tarjetas de usuarios en el grid
function renderizarUsuarios(usuarios) {
  const contenedor = document.getElementById("contenedorUsuarios");

  // si no hay usuarios mostramos mensaje
  if (usuarios.length === 0) {
    contenedor.innerHTML = `
            <div class="col-12 text-center py-5">
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <p class="text-muted">No se encontraron usuarios</p>
            </div>
        `;
    return;
  }

  // generamos el HTML para cada usuario
  contenedor.innerHTML = usuarios
    .map(
      (usuario) => `
        <div class="col-md-4 col-lg-3 mb-4">
            <div class="tarjeta-usuario">
                <div class="avatar-usuario-card">
                    <i class="fas fa-user"></i>
                </div>
                <h4 class="nombre-usuario-card">${escapeHtml(
                  usuario.Usuario
                )}</h4>
                <div class="rol-usuario">
                    <span class="badge-rol badge-${getBadgeClass(
                      usuario.Rol
                    )}">${usuario.Rol}</span>
                </div>
                <div class="info-usuario-card">
                    <i class="fas fa-circle ${
                      usuario.Activo == 1 ? "estado-activo" : "estado-inactivo"
                    }"></i>
                    ${usuario.Activo == 1 ? "Activo" : "Inactivo"}
                </div>
                <div class="info-usuario-card">
                    <i class="fas fa-clock"></i>
                    ${
                      usuario.UltimoAcceso
                        ? formatearFecha(usuario.UltimoAcceso)
                        : "Nunca"
                    }
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button class="btn btn-sm btn-warning flex-fill" onclick="editarUsuario(${
                      usuario.IdUsuario
                    })">
                        <i class="fas fa-edit"></i> Editar
                    </button>
                    <button class="btn btn-sm btn-danger flex-fill" onclick="eliminarUsuario(${
                      usuario.IdUsuario
                    }, '${escapeHtml(usuario.Usuario)}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    `
    )
    .join("");
}

// devolvemos la clase CSS para el badge segun el rol
function getBadgeClass(rol) {
  const clases = {
    Administrador: "admin",
    Medico: "medico",
    Secretario: "secretario",
    Secretaria: "secretario",
    Paciente: "paciente",
  };
  return clases[rol] || "paciente";
}

// filtramos los usuarios segun los criterios de busqueda
function filtrarUsuarios() {
  const busqueda = document
    .getElementById("inputBuscarUsuario")
    .value.toLowerCase();
  const rol = document.getElementById("filtroRol").value;
  const estado = document.getElementById("filtroEstado").value;

  // aplicamos los filtros al array de usuarios
  const filtrados = usuariosData.filter((u) => {
    const coincideBusqueda = u.Usuario.toLowerCase().includes(busqueda);
    const coincideRol = !rol || u.Rol === rol;
    const coincideEstado = !estado || u.Activo == estado;
    return coincideBusqueda && coincideRol && coincideEstado;
  });

  renderizarUsuarios(filtrados);
}

// mostramos el formulario en modo creacion
function mostrarFormularioNuevo() {
  document.getElementById("idUsuarioEditar").value = "";
  document.getElementById("tituloFormularioUsuario").textContent =
    "Nuevo Usuario";
  document.getElementById("formularioUsuario").reset();

  document.getElementById("vistaListaUsuarios").style.display = "none";
  document.getElementById("vistaFormularioUsuario").style.display = "block";
}

// volvemos a mostrar la lista de usuarios
function mostrarListaUsuarios() {
  document.getElementById("vistaListaUsuarios").style.display = "block";
  document.getElementById("vistaFormularioUsuario").style.display = "none";
}

// cargamos un usuario para editarlo
function editarUsuario(id) {
  const usuario = usuariosData.find((u) => u.IdUsuario == id);
  if (!usuario) return;

  // llenamos el formulario con los datos del usuario
  document.getElementById("idUsuarioEditar").value = usuario.IdUsuario;
  document.getElementById("tituloFormularioUsuario").textContent =
    "Editar Usuario";
  document.getElementById("usuarioNombre").value = usuario.Usuario;
  document.getElementById("usuarioRol").value = usuario.Rol;
  document.getElementById("usuarioActivo").value = usuario.Activo;
  document.getElementById("usuarioPassword").value = "";

  document.getElementById("vistaListaUsuarios").style.display = "none";
  document.getElementById("vistaFormularioUsuario").style.display = "block";
}

// guardamos el usuario (nuevo o editado)
function guardarUsuario(e) {
  e.preventDefault();

  // recolectamos los datos del formulario
  const datos = {
    idUsuario: document.getElementById("idUsuarioEditar").value || 0,
    usuario: document.getElementById("usuarioNombre").value,
    password: document.getElementById("usuarioPassword").value,
    rol: document.getElementById("usuarioRol").value,
    activo: document.getElementById("usuarioActivo").value,
  };

  // obtenemos los permisos seleccionados (solo si no es admin)
  if (datos.rol !== "Administrador") {
    const permisosSeleccionados = [];
    const checkboxes = document.querySelectorAll(".permiso-checkbox:checked");
    checkboxes.forEach((cb) => {
      permisosSeleccionados.push(cb.value);
    });
    datos.permisos = permisosSeleccionados;
  }

  Swal.fire({
    title: "Guardando...",
    allowOutsideClick: false,
    didOpen: () => Swal.showLoading(),
  });

  fetch("../php/usuarios/guardar_usuario.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(datos),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        Swal.fire({
          icon: "success",
          title: "Exito",
          text: data.message,
          confirmButtonColor: "#00a0e3",
        });
        cargarUsuarios();
        mostrarListaUsuarios();
      } else {
        Swal.fire({
          icon: "error",
          title: "Error",
          text: data.message,
          confirmButtonColor: "#00a0e3",
        });
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      mostrarError("Error al guardar usuario");
    });
}

// desactivamos un usuario (no lo eliminamos, solo lo marcamos como inactivo)
function eliminarUsuario(id, nombre) {
  Swal.fire({
    title: "Desactivar usuario",
    text: `¿Estas seguro de desactivar a "${nombre}"?`,
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#dc3545",
    cancelButtonColor: "#6c757d",
    confirmButtonText: "Si, desactivar",
    cancelButtonText: "Cancelar",
  }).then((result) => {
    if (result.isConfirmed) {
      fetch("../php/usuarios/eliminar_usuario.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ idUsuario: id }),
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            Swal.fire({
              icon: "success",
              title: "Desactivado",
              text: data.message,
              confirmButtonColor: "#00a0e3",
            });
            cargarUsuarios();
          } else {
            Swal.fire({
              icon: "error",
              title: "Error",
              text: data.message,
              confirmButtonColor: "#00a0e3",
            });
          }
        })
        .catch((error) => mostrarError("Error al desactivar usuario"));
    }
  });
}

// mostramos un mensaje de error con SweetAlert
function mostrarError(mensaje) {
  Swal.fire({
    icon: "error",
    title: "Error",
    text: mensaje,
    confirmButtonColor: "#00a0e3",
  });
}

// escapamos HTML para prevenir XSS
function escapeHtml(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

// formateamos una fecha para mostrarla en formato legible
function formatearFecha(fecha) {
  if (!fecha) return "N/A";
  const d = new Date(fecha);
  return d.toLocaleDateString("es-MX", {
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
  });
}

// variables para el manejo de permisos
let permisosDisponibles = [];
let permisosUsuarioActual = [];

// cargamos el grid de permisos para el usuario segun su rol
async function cargarPermisosGrid(rol, permisosActuales = []) {
  permisosUsuarioActual = permisosActuales;

  // si no tenemos los permisos disponibles, los cargamos
  if (permisosDisponibles.length === 0) {
    permisosDisponibles = await permisosManager.obtenerPermisosDisponibles();
  }

  const grid = document.getElementById("permisosGrid");

  // los administradores tienen todos los permisos
  if (rol === "Administrador") {
    grid.innerHTML =
      '<p class="text-muted"><i class="fas fa-info-circle me-2"></i>Los administradores tienen acceso a todos los modulos</p>';
    return;
  }

  // generamos el HTML para cada permiso disponible
  grid.innerHTML = permisosDisponibles
    .map((modulo) => {
      const isChecked = permisosUsuarioActual.includes(modulo.modulo);
      const reglaEspecial = obtenerReglaEspecial(rol, modulo.modulo);

      return `
            <div class="permiso-item ${
              isChecked ? "activo" : ""
            }" onclick="togglePermiso('${modulo.modulo}')">
                <div class="d-flex align-items-center">
                    <input type="checkbox" class="permiso-checkbox" value="${
                      modulo.modulo
                    }" 
                           ${
                             isChecked ? "checked" : ""
                           } onclick="event.stopPropagation();">
                    <div class="flex-grow-1">
                        <div>
                            <i class="${modulo.icono} permiso-icono"></i>
                            <strong>${modulo.nombre}</strong>
                        </div>
                        <small class="text-muted">${modulo.descripcion}</small>
                        ${
                          reglaEspecial
                            ? `<div><span class="badge bg-warning text-dark mt-1">${reglaEspecial}</span></div>`
                            : ""
                        }
                    </div>
                </div>
            </div>
        `;
    })
    .join("");
}

// devolvemos la regla especial para un modulo segun el rol
function obtenerReglaEspecial(rol, modulo) {
  // los medicos tienen restricciones en algunos modulos
  if (rol === "Medico") {
    if (modulo === "pagos") {
      return "Solo lectura - Solo tus pagos";
    } else if (modulo === "expedientes") {
      return "Solo tus expedientes";
    }
  }
  return null;
}

// alternamos el estado de un permiso al hacer click
function togglePermiso(modulo) {
  const checkbox = document.querySelector(
    `.permiso-checkbox[value="${modulo}"]`
  );
  if (checkbox) {
    checkbox.checked = !checkbox.checked;
    // actualizamos la clase visual del item
    const item = checkbox.closest(".permiso-item");
    if (checkbox.checked) {
      item.classList.add("activo");
    } else {
      item.classList.remove("activo");
    }
  }
}

// sobrescribimos editarUsuario para cargar tambien los permisos del usuario
const editarUsuarioOriginal = editarUsuario;
window.editarUsuario = async function (id) {
  const usuario = usuariosData.find((u) => u.IdUsuario == id);
  if (!usuario) return;

  // llenamos el formulario con los datos basicos
  document.getElementById("idUsuarioEditar").value = usuario.IdUsuario;
  document.getElementById("tituloFormularioUsuario").textContent =
    "Editar Usuario";
  document.getElementById("usuarioNombre").value = usuario.Usuario;
  document.getElementById("usuarioRol").value = usuario.Rol;
  document.getElementById("usuarioActivo").value = usuario.Activo;
  document.getElementById("usuarioPassword").value = "";

  // si no es admin, cargamos sus permisos
  if (usuario.Rol !== "Administrador") {
    const permisos = await permisosManager.obtenerPermisosUsuario(id);
    await cargarPermisosGrid(usuario.Rol, permisos);
  } else {
    document.getElementById("permisosGrid").innerHTML =
      '<p class="text-muted"><i class="fas fa-info-circle me-2"></i>Los administradores tienen acceso a todos los modulos</p>';
  }

  document.getElementById("vistaListaUsuarios").style.display = "none";
  document.getElementById("vistaFormularioUsuario").style.display = "block";
};

// sobrescribimos mostrarFormularioNuevo para limpiar los permisos
const mostrarFormularioNuevoOriginal = mostrarFormularioNuevo;
window.mostrarFormularioNuevo = function () {
  document.getElementById("idUsuarioEditar").value = "";
  document.getElementById("tituloFormularioUsuario").textContent =
    "Nuevo Usuario";
  document.getElementById("formularioUsuario").reset();
  // mostramos mensaje inicial en el grid de permisos
  document.getElementById("permisosGrid").innerHTML =
    '<p class="text-muted"><i class="fas fa-info-circle me-2"></i>Selecciona un rol para configurar permisos</p>';

  document.getElementById("vistaListaUsuarios").style.display = "none";
  document.getElementById("vistaFormularioUsuario").style.display = "block";
};
