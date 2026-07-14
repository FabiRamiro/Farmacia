// Toggle del menu lateral en mobile
const btnToggleMenu = document.getElementById("btnToggleMenu");
const btnCerrarLateral = document.getElementById("btnCerrarLateral");
const navegacionLateral = document.getElementById("navegacionLateral");
const overlay = document.getElementById("overlay");

if (btnToggleMenu) {
  btnToggleMenu.addEventListener("click", function () {
    navegacionLateral.classList.add("abierta");
    overlay.classList.add("activo");

    anime({
      targets: ".navegacion-lateral",
      translateX: ["-280px", "0px"],
      duration: 300,
      easing: "easeOutQuad",
    });
  });
}

if (btnCerrarLateral) {
  btnCerrarLateral.addEventListener("click", cerrarMenuLateral);
}

if (overlay) {
  overlay.addEventListener("click", cerrarMenuLateral);
}

// Cierra el menu lateral con animacion
function cerrarMenuLateral() {
  anime({
    targets: ".navegacion-lateral",
    translateX: ["0px", "-280px"],
    duration: 300,
    easing: "easeOutQuad",
    complete: function () {
      navegacionLateral.classList.remove("abierta");
      overlay.classList.remove("activo");
    },
  });
}

// Boton cerrar sesion
const btnCerrarSesion = document.getElementById("btnCerrarSesion");

if (btnCerrarSesion) {
  btnCerrarSesion.addEventListener("click", function () {
    Swal.fire({
      title: "¿Cerrar la sesion?",
      text: "¿Estas seguro de que deseas salir?",
      icon: "question",
      showCancelButton: true,
      confirmButtonColor: "#00a0e3",
      cancelButtonColor: "#dc3545",
      confirmButtonText: "Continuar",
      cancelButtonText: "Cancelar",
    }).then((result) => {
      if (result.isConfirmed) {
        sessionStorage.clear();

        Swal.fire({
          icon: "success",
          title: "Sesion cerrada",
          text: "Hasta pronto",
          timer: 1500,
          showConfirmButton: false,
        }).then(() => {
          window.location.href = "../index.html";
        });
      }
    });
  });
}

// Marca como activo el enlace de la pagina actual
function marcarEnlaceActivo() {
  const paginaActual = window.location.pathname.split("/").pop();

  // Barra inferior
  document.querySelectorAll(".enlace-menu").forEach((enlace) => {
    const href = enlace.getAttribute("href");
    if (href === paginaActual) {
      enlace.classList.add("activo");
    } else {
      enlace.classList.remove("activo");
    }
  });

  // Menu lateral
  document.querySelectorAll(".enlace-menu-lateral").forEach((enlace) => {
    const href = enlace.getAttribute("href");
    if (href === paginaActual) {
      enlace.classList.add("activo");
    } else {
      enlace.classList.remove("activo");
    }
  });
}

marcarEnlaceActivo();

// Oculta opciones del menu segun el rol del usuario
function filtrarMenuPorRol() {
  const rol = sessionStorage.getItem("rol");

  if (!rol) {
    return;
  }

  // Solo medicos ven estas opciones
  if (rol.trim() !== "Medico") {
    const medicoItems = document.querySelectorAll(".medico-only");
    medicoItems.forEach((item) => {
      item.style.display = "none";
    });
  }

  // Solo admins ven estas opciones
  if (rol.trim() !== "Administrador") {
    const adminItems = document.querySelectorAll(".admin-only");
    adminItems.forEach((item) => {
      item.style.display = "none";
    });
  }

  // Solo secretarias ven estas opciones
  if (rol.trim() !== "Secretario") {
    const secretariaItems = document.querySelectorAll(".secretaria-only");
    secretariaItems.forEach((item) => {
      item.style.display = "none";
    });
  }
}

// Ejecutamos cuando cargue el DOM
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", filtrarMenuPorRol);
} else {
  filtrarMenuPorRol();
}
