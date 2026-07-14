/*
  Sesion Manager - Maneja la sesion del usuario
  Verifica expiracion, actualiza ultimo acceso y controla el logout
*/

(function () {
  // Verificamos la sesion cada minuto
  const INTERVALO_VERIFICACION = 60000;

  // Verifica si la sesion esta activa o expiro
  function verificarSesion() {
    const sesionActiva = sessionStorage.getItem("sesionActiva");

    // Si no hay sesion, cerramos
    if (sesionActiva !== "true") {
      cerrarSesion("No hay sesion activa");
      return;
    }

    // Obtenemos datos de la sesion
    const mantenerSesion = sessionStorage.getItem("mantenerSesion") === "true";
    const tiempoExpiracion =
      parseInt(sessionStorage.getItem("tiempoExpiracion")) || 1800;
    const ultimoAcceso =
      parseInt(sessionStorage.getItem("ultimoAcceso")) || Date.now();
    const tiempoActual = Date.now();
    const tiempoTranscurrido = (tiempoActual - ultimoAcceso) / 1000;

    // Si no mantiene sesion y paso el tiempo, expiramos
    if (!mantenerSesion && tiempoTranscurrido > tiempoExpiracion) {
      cerrarSesion("Tu sesion ha expirado por inactividad");
      return;
    }

    // Actualizamos ultimo acceso
    sessionStorage.setItem("ultimoAcceso", Date.now());

    // Verificamos con el servidor que la sesion siga valida
    fetch("../php/auth/verificar_sesion.php")
      .then((response) => response.json())
      .then((data) => {
        if (!data.activa) {
          cerrarSesion(data.message || "Sesion no valida");
        } else {
          // Guardamos datos actualizados en sessionStorage
          sessionStorage.setItem("usuario", data.usuario);
          sessionStorage.setItem("rol", data.rol);
          sessionStorage.setItem("idUsuario", data.idUsuario);
          sessionStorage.setItem(
            "permisos",
            JSON.stringify(data.permisos || [])
          );

          // Actualizamos el menu segun permisos
          if (typeof permisosManager !== "undefined") {
            if (permisosManager.cargarPermisos) {
              permisosManager.cargarPermisos();
            }
            if (permisosManager.filtrarMenuPorPermisos) {
              permisosManager.filtrarMenuPorPermisos();
            }
          }
        }
      })
      .catch((error) => {
        // Si falla la verificacion, no hacemos nada por ahora
      });
  }

  // Cierra la sesion y redirige al login
  function cerrarSesion(mensaje) {
    sessionStorage.clear();

    // Mostramos alerta con SweetAlert si existe
    if (typeof Swal !== "undefined") {
      Swal.fire({
        icon: "warning",
        title: "Sesion terminada",
        text: mensaje,
        confirmButtonColor: "#00a0e3",
        allowOutsideClick: false,
      }).then(() => {
        window.location.href = "../index.html";
      });
    } else {
      alert(mensaje);
      window.location.href = "../index.html";
    }
  }

  // Funcion global para cerrar sesion manualmente (boton logout)
  window.cerrarSesionManual = function () {
    fetch("../php/auth/logout.php")
      .then((response) => response.json())
      .then(() => {
        sessionStorage.clear();
        window.location.href = "../index.html";
      })
      .catch(() => {
        sessionStorage.clear();
        window.location.href = "../index.html";
      });
  };

  // Devuelve datos del usuario actual
  window.obtenerUsuarioActual = function () {
    return {
      usuario: sessionStorage.getItem("usuario"),
      rol: sessionStorage.getItem("rol"),
      idUsuario: sessionStorage.getItem("idUsuario"),
      sesionActiva: sessionStorage.getItem("sesionActiva") === "true",
    };
  };

  // Verifica si el usuario tiene cierto rol
  window.tieneRol = function (rolesPermitidos) {
    const rolActual = sessionStorage.getItem("rol");
    if (Array.isArray(rolesPermitidos)) {
      return rolesPermitidos.includes(rolActual);
    }
    return rolActual === rolesPermitidos;
  };

  // Oculta el menu de usuarios si no es admin
  function configurarMenuAdmin() {
    const rol = sessionStorage.getItem("rol");
    const enlacesUsuarios = document.querySelectorAll('a[href="usuarios.php"]');

    enlacesUsuarios.forEach((enlace) => {
      const padre = enlace.closest("li");
      if (padre) {
        padre.style.display = rol === "Administrador" ? "" : "none";
      }
    });
  }

  // Cuando carga la pagina, verificamos sesion
  document.addEventListener("DOMContentLoaded", function () {
    verificarSesion();
    configurarMenuAdmin();
    // Seguimos verificando cada minuto
    setInterval(verificarSesion, INTERVALO_VERIFICACION);
  });

  // Cada click o tecla actualiza el ultimo acceso
  document.addEventListener("click", function () {
    sessionStorage.setItem("ultimoAcceso", Date.now());
  });

  document.addEventListener("keypress", function () {
    sessionStorage.setItem("ultimoAcceso", Date.now());
  });
})();
