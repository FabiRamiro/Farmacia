/*
  Permisos Manager - Maneja los permisos de los usuarios
  Controla que modulos puede ver cada rol y aplica filtros
*/

class PermisosManager {
  constructor() {
    this.permisos = [];
    this.rol = "";
    this.cargarPermisos();
  }

  // Carga permisos guardados en sessionStorage
  cargarPermisos() {
    this.permisos = JSON.parse(sessionStorage.getItem("permisos") || "[]");
    this.rol = sessionStorage.getItem("rol") || "";
  }

  // Guarda los permisos en sessionStorage
  guardarPermisos(permisos) {
    this.permisos = permisos;
    sessionStorage.setItem("permisos", JSON.stringify(permisos));
  }

  // Verifica si tiene permiso para acceder a un modulo
  tienePermiso(modulo) {
    // Admins tienen acceso total
    if (this.rol === "Administrador") {
      return true;
    }
    return this.permisos.includes(modulo);
  }

  // Verifica si el modulo es solo lectura para este rol
  esSoloLectura(modulo) {
    // Medicos solo pueden ver pagos, no editarlos
    if (this.rol === "Medico" && modulo === "pagos") {
      return true;
    }
    return false;
  }

  // Devuelve el tipo de filtro que aplica al rol en ese modulo
  obtenerFiltro(modulo) {
    if (this.rol === "Medico") {
      if (modulo === "pagos" || modulo === "expedientes") {
        return "medico";
      }
    }
    return null;
  }

  // Checa si el item debe ocultarse segun las clases de rol
  debeOcultarsePorRol(item) {
    if (item.classList.contains("medico-only") && this.rol !== "Medico") {
      return true;
    }
    if (item.classList.contains("admin-only") && this.rol !== "Administrador") {
      return true;
    }
    if (
      item.classList.contains("secretaria-only") &&
      this.rol !== "Secretario"
    ) {
      return true;
    }
    return false;
  }

  // Oculta items del menu que el usuario no tiene permiso de ver
  filtrarMenuPorPermisos() {
    // Menu lateral principal
    const menuItems = document.querySelectorAll(".item-menu-lateral");

    menuItems.forEach((item) => {
      const enlace = item.querySelector("a");
      if (!enlace) return;

      const href = enlace.getAttribute("href");
      if (!href) return;

      const modulo = href.replace(".php", "");

      // Primero por restriccion de rol
      if (this.debeOcultarsePorRol(item)) {
        item.style.display = "none";
        return;
      }

      // Luego por permiso
      if (!this.tienePermiso(modulo)) {
        item.style.display = "none";
      } else {
        item.style.display = "";
      }
    });

    // Menu inferior (movil)
    const menuItemsInferior = document.querySelectorAll(
      ".navegacion-inferior .item-menu"
    );

    menuItemsInferior.forEach((item) => {
      const enlace = item.querySelector("a");
      if (!enlace) return;

      const href = enlace.getAttribute("href");
      if (!href) return;

      const modulo = href.replace(".php", "");

      if (this.debeOcultarsePorRol(item)) {
        item.style.display = "none";
        return;
      }

      if (!this.tienePermiso(modulo)) {
        item.style.display = "none";
      } else {
        item.style.display = "";
      }
    });
  }

  // Verifica si puede acceder al modulo actual y redirige si no
  verificarAccesoModulo() {
    const pathname = window.location.pathname;
    const filename = pathname.split("/").pop();
    const modulo = filename.replace(".php", "");

    // Dashboard e index siempre permitidos
    if (modulo === "dashboard" || modulo === "index" || modulo === "") {
      return true;
    }

    if (!this.tienePermiso(modulo)) {
      Swal.fire({
        icon: "error",
        title: "Acceso Denegado",
        text: "No tienes permiso para acceder a este modulo",
        confirmButtonColor: "#00a0e3",
      }).then(() => {
        window.location.href = "dashboard.php";
      });
      return false;
    }

    return true;
  }

  // Genera el HTML del mensaje de solo lectura
  mostrarMensajeSoloLectura(modulo) {
    if (this.esSoloLectura(modulo)) {
      return `
                <div class="alert alert-info d-flex align-items-center mb-3" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <div>
                        <strong>Modo Solo Lectura:</strong> Como medico, puedes visualizar esta informacion pero no modificarla.
                    </div>
                </div>
            `;
    }
    return "";
  }

  // Genera el HTML del mensaje de vista filtrada
  mostrarMensajeFiltro(modulo) {
    const filtro = this.obtenerFiltro(modulo);
    if (filtro === "medico") {
      let mensaje = "";
      if (modulo === "pagos") {
        mensaje = "Estas viendo solo los pagos relacionados con tus consultas.";
      } else if (modulo === "expedientes") {
        mensaje = "Estas viendo solo los expedientes de tus pacientes.";
      }

      return `
                <div class="alert alert-warning d-flex align-items-center mb-3" role="alert">
                    <i class="fas fa-filter me-2"></i>
                    <div>
                        <strong>Vista Filtrada:</strong> ${mensaje}
                    </div>
                </div>
            `;
    }
    return "";
  }

  // Oculta botones de nuevo/editar/eliminar si es solo lectura
  ocultarBotonesAccion(modulo) {
    if (!this.esSoloLectura(modulo)) {
      return;
    }

    // Botones de nuevo/agregar
    const botonesNuevo = document.querySelectorAll(
      '[id*="Nuevo"], [id*="nuevo"], [id*="Agregar"], [id*="agregar"]'
    );
    botonesNuevo.forEach((btn) => {
      if (btn.tagName === "BUTTON" || btn.tagName === "A") {
        btn.style.display = "none";
      }
    });

    // Esperamos un poco para que cargue la tabla y ocultamos editar/eliminar
    setTimeout(() => {
      const botonesEdicion = document.querySelectorAll(
        '.btn-warning, .btn-danger, [onclick*="editar"], [onclick*="eliminar"]'
      );
      botonesEdicion.forEach((btn) => {
        btn.style.display = "none";
      });
    }, 500);
  }

  // Trae la lista de permisos disponibles del servidor
  async obtenerPermisosDisponibles() {
    try {
      const response = await fetch(
        "../php/usuarios/obtener_permisos_disponibles.php"
      );
      const data = await response.json();
      if (data.success) {
        return data.data;
      }
      return [];
    } catch (error) {
      console.error("Error al obtener permisos disponibles:", error);
      return [];
    }
  }

  // Trae los permisos de un usuario especifico
  async obtenerPermisosUsuario(idUsuario) {
    try {
      const response = await fetch(
        `../php/usuarios/obtener_permisos_usuario.php?idUsuario=${idUsuario}`
      );
      const data = await response.json();
      if (data.success) {
        return data.permisos;
      }
      return [];
    } catch (error) {
      console.error("Error al obtener permisos del usuario:", error);
      return [];
    }
  }

  // Actualiza los permisos de un usuario en el servidor
  async actualizarPermisosUsuario(idUsuario, permisos) {
    try {
      const response = await fetch(
        "../php/usuarios/actualizar_permisos_usuario.php",
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            idUsuario: idUsuario,
            permisos: permisos,
          }),
        }
      );
      const data = await response.json();
      return data;
    } catch (error) {
      console.error("Error al actualizar permisos:", error);
      return { success: false, mensaje: "Error de conexion" };
    }
  }
}

// Instancia global para usar en toda la app
const permisosManager = new PermisosManager();

// Exportar si se usa como modulo
if (typeof module !== "undefined" && module.exports) {
  module.exports = PermisosManager;
}
