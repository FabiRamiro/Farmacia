/*
  Controlador Login - Maneja el inicio de sesion y registro
  Usa Anime.js para las animaciones y SweetAlert para las alertas
*/

// Cuando carga la pagina, animamos los elementos de entrada
document.addEventListener("DOMContentLoaded", function () {
  // Animamos el contenido del lado izquierdo
  anime({
    targets: ".contenido-izquierdo > *",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(200),
    duration: 1000,
    easing: "easeOutExpo",
  });

  // Animamos el formulario
  anime({
    targets: ".formulario-login",
    translateX: [100, 0],
    opacity: [0, 1],
    duration: 1000,
    easing: "easeOutExpo",
  });

  // Animamos los circulos decorativos con efecto elastico
  anime({
    targets: ".decoracion-circulo",
    scale: [0, 1],
    opacity: [0, 1],
    delay: anime.stagger(300, { start: 500 }),
    duration: 1500,
    easing: "easeOutElastic(1, .5)",
  });
});

// Boton del ojito para mostrar/ocultar contrasena
const togglePassword = document.getElementById("togglePassword");
const contrasenaInput = document.getElementById("contrasena");

togglePassword.addEventListener("click", function () {
  // Alternamos entre password y text
  const tipo =
    contrasenaInput.getAttribute("type") === "password" ? "text" : "password";
  contrasenaInput.setAttribute("type", tipo);

  // Cambiamos el icono del ojo
  const icono = this.querySelector("i");
  icono.classList.toggle("fa-eye");
  icono.classList.toggle("fa-eye-slash");
});

// Evento submit del formulario de login
const formularioLogin = document.getElementById("formulario-login");

formularioLogin.addEventListener("submit", function (e) {
  e.preventDefault();

  // Obtenemos los valores del form
  const usuario = document.getElementById("usuario").value;
  const contrasena = document.getElementById("contrasena").value;
  const recordarme = document.getElementById("recordarme").checked;

  // Validamos que no esten vacios
  if (!usuario || !contrasena) {
    Swal.fire({
      icon: "warning",
      title: "Campos vacios",
      text: "Por favor, completa todos los campos",
      confirmButtonColor: "#00a0e3",
    });
    return;
  }

  // Mostramos loading mientras procesamos
  Swal.fire({
    title: "Iniciando sesion",
    text: "Por favor espera",
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    },
  });

  // Enviamos al servidor para verificar credenciales
  fetch("php/auth/login.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      usuario: usuario,
      password: contrasena,
      mantenerSesion: recordarme,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        // Login exitoso, guardamos en sessionStorage y redirigimos
        Swal.fire({
          icon: "success",
          title: "¡Bienvenido/a!",
          text: "Ingresando al sistema",
          timer: 1500,
          showConfirmButton: false,
          confirmButtonColor: "#00a0e3",
        }).then(() => {
          // Guardamos datos de sesion
          sessionStorage.setItem("usuario", data.data.usuario);
          sessionStorage.setItem("rol", data.data.rol);
          sessionStorage.setItem("idUsuario", data.data.idUsuario);
          sessionStorage.setItem("sesionActiva", "true");
          sessionStorage.setItem("mantenerSesion", data.data.mantenerSesion);
          sessionStorage.setItem(
            "tiempoExpiracion",
            data.data.tiempoExpiracion
          );
          sessionStorage.setItem("ultimoAcceso", Date.now());

          window.location.href = "views/dashboard.php";
        });
      } else {
        // Error de login
        Swal.fire({
          icon: "error",
          title: "Error de autenticacion",
          text: data.message,
          confirmButtonColor: "#00a0e3",
        });
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      Swal.fire({
        icon: "error",
        title: "Error de conexion",
        text: "No se pudo conectar con el servidor",
        confirmButtonColor: "#00a0e3",
      });
    });
});

// Animaciones de los inputs cuando reciben foco
const inputs = document.querySelectorAll(".input-personalizado");

inputs.forEach((input) => {
  // Al hacer focus se agranda un poquito
  input.addEventListener("focus", function () {
    anime({
      targets: this,
      scale: [1, 1.02],
      duration: 300,
      easing: "easeOutQuad",
    });
  });

  // Al perder focus vuelve a su tamaño
  input.addEventListener("blur", function () {
    anime({
      targets: this,
      scale: [1.02, 1],
      duration: 300,
      easing: "easeOutQuad",
    });
  });
});

// Animacion del boton de ingresar al hacer hover
const btnIngresar = document.querySelector(".btn-principal");

btnIngresar.addEventListener("mouseenter", function () {
  anime({
    targets: this,
    scale: 1.05,
    duration: 300,
    easing: "easeOutQuad",
  });
});

btnIngresar.addEventListener("mouseleave", function () {
  anime({
    targets: this,
    scale: 1,
    duration: 300,
    easing: "easeOutQuad",
  });
});

// Modal de registro
const btnMostrarRegistro = document.getElementById("btn-mostrar-registro");
const modalRegistro = new bootstrap.Modal(
  document.getElementById("modalRegistro")
);

btnMostrarRegistro.addEventListener("click", function (e) {
  e.preventDefault();
  modalRegistro.show();
});

// Formulario de registro de nuevos usuarios
const formularioRegistro = document.getElementById("formulario-registro");

formularioRegistro.addEventListener("submit", function (e) {
  e.preventDefault();

  // Obtenemos todos los campos
  const nombre = document.getElementById("reg-nombre").value;
  const apellidos = document.getElementById("reg-apellidos").value;
  const email = document.getElementById("reg-email").value;
  const fechaNacimiento = document.getElementById("reg-fecha-nacimiento").value;
  const usuario = document.getElementById("reg-usuario").value;
  const password = document.getElementById("reg-password").value;
  const confirmarPassword = document.getElementById(
    "reg-confirmar-password"
  ).value;

  // Validamos que las contrasenas coincidan
  if (password !== confirmarPassword) {
    Swal.fire({
      icon: "error",
      title: "Error",
      text: "Las contrasenas no coinciden",
      confirmButtonColor: "#00a0e3",
    });
    return;
  }

  // Minimo 6 caracteres
  if (password.length < 6) {
    Swal.fire({
      icon: "error",
      title: "Error",
      text: "La contrasena debe tener al menos 6 caracteres",
      confirmButtonColor: "#00a0e3",
    });
    return;
  }

  // Mostramos loading
  Swal.fire({
    title: "Registrando usuario",
    text: "Por favor espera",
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    },
  });

  // Enviamos al servidor
  fetch("php/auth/registro.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      nombre: nombre,
      apellidos: apellidos,
      email: email,
      fechaNacimiento: fechaNacimiento,
      usuario: usuario,
      rol: "Paciente",
      password: password,
      confirmarPassword: confirmarPassword,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        // Cerramos modal y limpiamos form
        modalRegistro.hide();
        formularioRegistro.reset();
        Swal.fire({
          icon: "success",
          title: "Registro exitoso",
          text: "Tu cuenta ha sido creada. Ya puedes iniciar sesion.",
          confirmButtonColor: "#00a0e3",
        });
      } else {
        Swal.fire({
          icon: "error",
          title: "Error en el registro",
          text: data.message,
          confirmButtonColor: "#00a0e3",
        });
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      Swal.fire({
        icon: "error",
        title: "Error de conexion",
        text: "No se pudo conectar con el servidor",
        confirmButtonColor: "#00a0e3",
      });
    });
});
