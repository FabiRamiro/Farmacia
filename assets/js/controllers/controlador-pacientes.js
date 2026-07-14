/*
  Controlador Pacientes - CRUD de pacientes
  Carga, muestra, edita y elimina pacientes del sistema
*/

// Cuando carga la pagina verificamos sesion e inicializamos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarPacientes();
});

// Verifica que haya sesion activa
function verificarSesion() {
  const sesionActiva = sessionStorage.getItem("sesionActiva");
  if (!sesionActiva) {
    window.location.href = "../index.html";
  }

  // Mostramos nombre del usuario
  const usuario = sessionStorage.getItem("usuario");
  if (usuario) {
    document.getElementById("nombreUsuario").textContent = usuario;
    document.getElementById("inicialesUsuario").textContent = usuario
      .charAt(0)
      .toUpperCase();
  }
}

// Animacion de entrada y carga inicial
function inicializarPacientes() {
  anime({
    targets: ".tarjeta",
    translateY: [30, 0],
    opacity: [0, 1],
    duration: 600,
    easing: "easeOutExpo",
  });

  cargarPacientes();
}

// Variables globales para edicion y filtros
let pacienteEditando = null;
let pacientesGlobal = [];

// Boton nuevo paciente
document
  .getElementById("btnNuevoPaciente")
  .addEventListener("click", function () {
    pacienteEditando = null;
    mostrarFormularioPaciente("nuevo");
  });

// Boton volver a lista
document
  .getElementById("btnVolverLista")
  .addEventListener("click", function () {
    pacienteEditando = null;
    mostrarListaPacientes();
  });

// Boton cancelar formulario
document
  .getElementById("btnCancelarForm")
  .addEventListener("click", function () {
    pacienteEditando = null;
    mostrarListaPacientes();
  });

// Muestra el formulario para nuevo o editar paciente
function mostrarFormularioPaciente(tipo, datos = null) {
  document.getElementById("vistaListaPacientes").style.display = "none";
  document.getElementById("vistaFormularioPaciente").style.display = "block";

  if (tipo === "nuevo") {
    document.getElementById("tituloFormulario").textContent = "Nuevo Paciente";
    document.getElementById("formularioPaciente").reset();
  } else {
    document.getElementById("tituloFormulario").textContent = "Editar Paciente";
    if (datos) {
      // Separamos nombre y apellidos del nombre completo
      const nombres = datos.nombreCompleto.split(" ");
      const apellidos =
        nombres.length > 2 ? nombres.slice(2).join(" ") : nombres[1] || "";
      const nombre =
        nombres.length > 2 ? nombres.slice(0, 2).join(" ") : nombres[0] || "";

      // Llenamos los campos del formulario
      document.getElementById("nombre").value = nombre;
      document.getElementById("apellidos").value = apellidos;
      document.getElementById("fechaNacimiento").value = datos.fechaNacimiento;
      document.getElementById("genero").value = datos.sexo;
      document.getElementById("curp").value = datos.curp;
      document.getElementById("telefono").value = datos.telefono;
      document.getElementById("email").value = datos.correoElectronico || "";
      document.getElementById("direccion").value = datos.direccion || "";
      document.getElementById("contactoEmergencia").value =
        datos.contactoEmergencia || "";
      document.getElementById("telefonoEmergencia").value =
        datos.telefonoEmergencia || "";
      document.getElementById("alergias").value = datos.alergias || "";
      document.getElementById("observaciones").value =
        datos.antecedentesMedicos || "";
    }
  }

  // Animacion de entrada del formulario
  anime({
    targets: "#vistaFormularioPaciente .tarjeta",
    translateX: [100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Vuelve a la lista de pacientes
function mostrarListaPacientes() {
  document.getElementById("vistaFormularioPaciente").style.display = "none";
  document.getElementById("vistaListaPacientes").style.display = "block";

  anime({
    targets: "#vistaListaPacientes .tarjeta",
    translateX: [-100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Submit del formulario - guarda o actualiza paciente
document
  .getElementById("formularioPaciente")
  .addEventListener("submit", function (e) {
    e.preventDefault();

    const formData = new FormData(this);

    // Si estamos editando, agregamos el ID
    if (pacienteEditando) {
      formData.append("idPaciente", pacienteEditando);
    }

    // Elegimos la URL segun si es nuevo o edicion
    const url = pacienteEditando
      ? "../php/pacientes/actualizar_paciente.php"
      : "../php/pacientes/registrar_paciente.php";

    mostrarCargando(
      pacienteEditando ? "Actualizando paciente" : "Guardando paciente"
    );

    fetch(url, {
      method: "POST",
      body: formData,
    })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text();
      })
      .then((text) => {
        try {
          const data = JSON.parse(text);
          cerrarCargando();

          if (data.success) {
            mostrarExito(data.mensaje);
            pacienteEditando = null;
            mostrarListaPacientes();
            cargarPacientes();
          } else {
            mostrarError(data.mensaje);
          }
        } catch (e) {
          console.error("Respuesta del servidor:", text);
          throw new Error(
            "La respuesta del servidor no es JSON valido: " +
              text.substring(0, 100)
          );
        }
      })
      .catch((error) => {
        cerrarCargando();
        mostrarError("Error de conexion con el servidor: " + error.message);
        console.error("Error completo:", error);
      });
  });

// Trae todos los pacientes del servidor
function cargarPacientes() {
  mostrarCargando("Cargando pacientes");

  fetch("../php/pacientes/obtener_pacientes.php")
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        // Guardamos en variable global para los filtros
        pacientesGlobal = data.pacientes;
        mostrarPacientesEnTabla(data.pacientes);
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar pacientes: " + error.message);
    });
}

// Renderiza los pacientes en la tabla
function mostrarPacientesEnTabla(pacientes) {
  const tbody = document.getElementById("tablaPacientes");
  tbody.innerHTML = "";

  // Si no hay pacientes mostramos mensaje
  if (pacientes.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="7" class="text-center">
          <div class="alert alert-info mb-0">
            <i class="fas fa-info-circle me-2"></i>
            No hay pacientes registrados
          </div>
        </td>
      </tr>
    `;
    return;
  }

  // Generamos una fila por cada paciente
  pacientes.forEach((paciente, index) => {
    const fila = `
      <tr>
        <td>#${String(index + 1).padStart(3, "0")}</td>
        <td>${paciente.nombreCompleto}</td>
        <td>${paciente.edad} anos</td>
        <td>${paciente.telefono}</td>
        <td>${paciente.correoElectronico || "N/A"}</td>
        <td><span class="badge bg-success">${paciente.estatus}</span></td>
        <td>
          <button
            class="btn btn-sm btn-info me-1"
            onclick="verPaciente(${paciente.idPaciente})">
            <i class="fas fa-eye"></i>
          </button>
          <button
            class="btn btn-sm btn-warning me-1"
            onclick="editarPaciente(${paciente.idPaciente})">
            <i class="fas fa-edit"></i>
          </button>
          <button
            class="btn btn-sm btn-danger"
            onclick="eliminarPaciente(${paciente.idPaciente})">
            <i class="fas fa-trash"></i>
          </button>
        </td>
      </tr>
    `;
    tbody.innerHTML += fila;
  });
}

// Muestra los detalles de un paciente en modal
function verPaciente(id) {
  mostrarCargando("Cargando detalles");

  fetch(`../php/pacientes/obtener_pacientes.php?id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        const p = data.paciente;
        Swal.fire({
          title: p.nombreCompleto,
          html: `
            <div style="text-align: left;">
              <p><strong>CURP:</strong> ${p.curp}</p>
              <p><strong>Edad:</strong> ${p.edad} anos</p>
              <p><strong>Sexo:</strong> ${
                p.sexo === "M" ? "Masculino" : "Femenino"
              }</p>
              <p><strong>Telefono:</strong> ${p.telefono}</p>
              <p><strong>Email:</strong> ${p.correoElectronico || "N/A"}</p>
              <p><strong>Direccion:</strong> ${p.direccion || "N/A"}</p>
              <p><strong>Contacto de emergencia:</strong> ${
                p.contactoEmergencia || "N/A"
              }</p>
              <p><strong>Tel. de emergencia:</strong> ${
                p.telefonoEmergencia || "N/A"
              }</p>
              <hr>
              <p><strong>Alergias:</strong> ${p.alergias || "Ninguna"}</p>
              <p><strong>Antecedentes:</strong> ${
                p.antecedentesMedicos || "Ninguno"
              }</p>
              <p><strong>Fecha de Registro:</strong> ${new Date(
                p.fechaRegistro
              ).toLocaleDateString("es-MX")}</p>
            </div>
          `,
          icon: "info",
          confirmButtonColor: "#00a0e3",
          width: 700,
        });
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar detalles: " + error.message);
    });
}

// Carga datos del paciente y muestra formulario de edicion
function editarPaciente(id) {
  mostrarCargando("Cargando datos");

  fetch(`../php/pacientes/obtener_pacientes.php?id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        pacienteEditando = id;
        mostrarFormularioPaciente("editar", data.paciente);
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar el paciente: " + error.message);
    });
}

// Elimina (desactiva) un paciente
function eliminarPaciente(id) {
  confirmarAccion(
    "¿Eliminar paciente?",
    "Esta accion desactivara al paciente del sistema"
  ).then((result) => {
    if (result.isConfirmed) {
      mostrarCargando("Eliminando paciente");

      const formData = new FormData();
      formData.append("idPaciente", id);

      fetch("../php/pacientes/eliminar_paciente.php", {
        method: "POST",
        body: formData,
      })
        .then((response) => response.json())
        .then((data) => {
          cerrarCargando();

          if (data.success) {
            mostrarExito(data.mensaje);
            cargarPacientes();
          } else {
            mostrarError(data.mensaje);
          }
        })
        .catch((error) => {
          cerrarCargando();
          mostrarError("Error al eliminar: " + error.message);
        });
    }
  });
}

// Input de busqueda - filtra mientras escribimos
document.getElementById("inputBuscar").addEventListener("input", function (e) {
  aplicarFiltros();
});

// Select de estado - filtra por activo/inactivo
document
  .getElementById("filtroEstado")
  .addEventListener("change", function (e) {
    aplicarFiltros();
  });

// Aplica filtros de busqueda y estado
function aplicarFiltros() {
  const terminoBusqueda = document
    .getElementById("inputBuscar")
    .value.toLowerCase();
  const estadoSeleccionado = document.getElementById("filtroEstado").value;

  let pacientesFiltrados = pacientesGlobal;

  // Filtramos por estado si hay uno seleccionado
  if (estadoSeleccionado) {
    pacientesFiltrados = pacientesFiltrados.filter((paciente) => {
      return paciente.estatus.toLowerCase() === estadoSeleccionado;
    });
  }

  // Filtramos por texto de busqueda
  if (terminoBusqueda) {
    pacientesFiltrados = pacientesFiltrados.filter((paciente) => {
      const nombre = paciente.nombreCompleto.toLowerCase();
      const curp = (paciente.curp || "").toLowerCase();
      const telefono = (paciente.telefono || "").toLowerCase();

      return (
        nombre.includes(terminoBusqueda) ||
        curp.includes(terminoBusqueda) ||
        telefono.includes(terminoBusqueda)
      );
    });
  }

  mostrarPacientesEnTabla(pacientesFiltrados);
}
