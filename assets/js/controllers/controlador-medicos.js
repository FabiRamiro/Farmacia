/*
  Controlador Medicos - CRUD de medicos
  Carga, muestra en grid, edita y elimina medicos
*/

// Cuando carga la pagina verificamos sesion e inicializamos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarMedicos();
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
function inicializarMedicos() {
  anime({
    targets: ".tarjeta-medico",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutExpo",
  });

  cargarMedicos();
}

// Variables globales para edicion y filtros
let medicoEditando = null;
let medicosGlobal = [];

// Boton nuevo medico
document
  .getElementById("btnNuevoMedico")
  .addEventListener("click", function () {
    medicoEditando = null;
    mostrarFormularioMedico("nuevo");
  });

// Boton volver a lista
document
  .getElementById("btnVolverListaMedicos")
  .addEventListener("click", function () {
    medicoEditando = null;
    mostrarListaMedicos();
  });

// Boton cancelar formulario
document
  .getElementById("btnCancelarFormMedico")
  .addEventListener("click", function () {
    medicoEditando = null;
    mostrarListaMedicos();
  });

// Muestra el formulario para nuevo o editar medico
function mostrarFormularioMedico(tipo, datos = null) {
  document.getElementById("vistaListaMedicos").style.display = "none";
  document.getElementById("vistaFormularioMedico").style.display = "block";

  if (tipo === "nuevo") {
    document.getElementById("tituloFormularioMedico").textContent =
      "Nuevo Medico";
    document.getElementById("formularioMedico").reset();
  } else {
    document.getElementById("tituloFormularioMedico").textContent =
      "Editar Medico";
    if (datos) {
      // Separamos nombre y apellidos
      const nombres = datos.nombreCompleto.split(" ");
      const apellidos =
        nombres.length > 2 ? nombres.slice(2).join(" ") : nombres[1] || "";
      const nombre =
        nombres.length > 2 ? nombres.slice(0, 2).join(" ") : nombres[0] || "";

      // Llenamos los campos del formulario
      document.getElementById("nombreMedico").value = nombre;
      document.getElementById("apellidosMedico").value = apellidos;
      document.getElementById("cedulaMedico").value = datos.cedulaProfesional;
      document.getElementById("especialidadMedico").value =
        datos.especialidadId;
      document.getElementById("telefonoMedico").value = datos.telefono;
      document.getElementById("emailMedico").value = datos.correoElectronico;
      document.getElementById("fechaIngresoMedico").value =
        datos.fechaIngreso.split(" ")[0];

      // El horario viene como "08:00 - 16:00", lo separamos
      const [horaInicio = "", horaFin = ""] = (datos.horarioAtencion || "")
        .split("-")
        .map((texto) => texto.trim());
      document.getElementById("horaInicioMedico").value = horaInicio;
      document.getElementById("horaFinMedico").value = horaFin;
      document.getElementById("tarifaMedico").value =
        datos.tarifaConsulta ?? "";
    }
  }

  // Animacion de entrada del formulario
  anime({
    targets: "#vistaFormularioMedico .tarjeta",
    translateX: [100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Vuelve al grid de medicos
function mostrarListaMedicos() {
  document.getElementById("vistaFormularioMedico").style.display = "none";
  document.getElementById("vistaListaMedicos").style.display = "block";

  anime({
    targets: ".tarjeta-medico",
    scale: [0.9, 1],
    opacity: [0, 1],
    delay: anime.stagger(50),
    duration: 400,
    easing: "easeOutExpo",
  });
}

// Submit del formulario - guarda o actualiza medico
document
  .getElementById("formularioMedico")
  .addEventListener("submit", function (e) {
    e.preventDefault();

    // Validamos horario antes de enviar
    const horaInicio = document.getElementById("horaInicioMedico").value;
    const horaFin = document.getElementById("horaFinMedico").value;
    const tarifa = parseFloat(document.getElementById("tarifaMedico").value);

    if (!horaInicio || !horaFin || horaInicio >= horaFin) {
      mostrarError("El horario de atencion debe tener un rango valido");
      return;
    }

    if (Number.isNaN(tarifa) || tarifa < 0) {
      mostrarError("La tarifa debe ser un monto positivo");
      return;
    }

    const formData = new FormData(this);

    // Si estamos editando, agregamos el ID
    if (medicoEditando) {
      formData.append("idMedico", medicoEditando);
    }

    // Elegimos la URL segun si es nuevo o edicion
    const url = medicoEditando
      ? "../php/medicos/actualizar_medico.php"
      : "../php/medicos/registrar_medico.php";

    mostrarCargando(
      medicoEditando ? "Actualizando medico" : "Guardando medico"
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
            medicoEditando = null;
            mostrarListaMedicos();
            cargarMedicos();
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

// Trae todos los medicos del servidor
function cargarMedicos() {
  mostrarCargando("Cargando medicos");

  fetch("../php/medicos/obtener_medicos.php")
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        // Guardamos en variable global para los filtros
        medicosGlobal = data.medicos;
        mostrarMedicosEnGrid(data.medicos);
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar medicos: " + error.message);
    });
}

// Renderiza los medicos en tarjetas (grid)
function mostrarMedicosEnGrid(medicos) {
  const contenedor = document.getElementById("contenedorMedicos");
  contenedor.innerHTML = "";

  // Si no hay medicos mostramos mensaje
  if (medicos.length === 0) {
    contenedor.innerHTML = `
      <div class="col-12">
        <div class="alert alert-info">
          <i class="fas fa-info-circle me-2"></i>
          No hay medicos registrados con los filtros aplicados
        </div>
      </div>
    `;
    return;
  }

  // Generamos una tarjeta por cada medico
  medicos.forEach((medico) => {
    const html = `
      <div class="col-md-4 col-lg-3 mb-4">
        <div class="tarjeta-medico" data-especialidad="${medico.especialidad}">
          <div class="foto-medico">
            <i class="fas fa-user-md"></i>
          </div>
          <h4 class="nombre-medico">${medico.nombreCompleto}</h4>
          <p class="especialidad-medico">${medico.especialidad}</p>
          <div class="info-medico">
            <i class="fas fa-id-badge"></i>
            Cedula: ${medico.cedulaProfesional}
          </div>
          <div class="info-medico">
            <i class="fas fa-phone"></i>
            ${medico.telefono}
          </div>
          <div class="info-medico">
            <i class="fas fa-envelope"></i>
            ${medico.correoElectronico}
          </div>
          <div class="info-medico">
            <i class="fas fa-clock"></i>
            ${medico.horarioAtencion || "Sin horario"}
          </div>
          <div class="info-medico">
            <i class="fas fa-dollar-sign"></i>
            $${Number(medico.tarifaConsulta || 0).toFixed(2)}
          </div>
          <div class="d-flex gap-2 mt-3">
            <button
              class="btn btn-sm btn-info flex-fill"
              onclick="verMedico(${medico.idMedico})">
              <i class="fas fa-eye"></i>
            </button>
            <button
              class="btn btn-sm btn-warning flex-fill"
              onclick="editarMedico(${medico.idMedico})">
              <i class="fas fa-edit"></i>
            </button>
            <button
              class="btn btn-sm btn-danger flex-fill"
              onclick="eliminarMedico(${medico.idMedico})">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </div>
      </div>
    `;
    contenedor.innerHTML += html;
  });

  // Animamos las tarjetas al aparecer
  anime({
    targets: ".tarjeta-medico",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutExpo",
  });
}

// Muestra los detalles de un medico en modal
function verMedico(id) {
  mostrarCargando("Cargando detalles");

  fetch(`../php/medicos/obtener_medicos.php?id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        const m = data.medico;
        Swal.fire({
          title: m.nombreCompleto,
          html: `
            <div style="text-align: left;">
              <p><strong>Cedula Profesional:</strong> ${m.cedulaProfesional}</p>
              <p><strong>Especialidad:</strong> ${m.especialidad}</p>
              <p><strong>Telefono:</strong> ${m.telefono}</p>
              <p><strong>Email:</strong> ${m.correoElectronico}</p>
              <p><strong>Horario de atencion:</strong> ${
                m.horarioAtencion || "Sin definir"
              }</p>
              <p><strong>Tarifa por consulta:</strong> $${Number(
                m.tarifaConsulta || 0
              ).toFixed(2)}</p>
              <p><strong>Fecha de Ingreso:</strong> ${new Date(
                m.fechaIngreso
              ).toLocaleDateString("es-MX")}</p>
              <p><strong>Estado:</strong> ${
                m.estatus == 1 ? "Activo" : "Inactivo"
              }</p>
            </div>
          `,
          icon: "info",
          confirmButtonColor: "#00a0e3",
          width: 600,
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

// Carga datos del medico y muestra formulario de edicion
function editarMedico(id) {
  mostrarCargando("Cargando datos");

  fetch(`../php/medicos/obtener_medicos.php?id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        medicoEditando = id;
        mostrarFormularioMedico("editar", data.medico);
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar el medico: " + error.message);
    });
}

// Elimina (desactiva) un medico y su usuario
function eliminarMedico(id) {
  confirmarAccion(
    "¿Eliminar medico?",
    "Esta accion desactivara al medico y su usuario del sistema"
  ).then((result) => {
    if (result.isConfirmed) {
      mostrarCargando("Eliminando medico");

      const formData = new FormData();
      formData.append("idMedico", id);

      fetch("../php/medicos/eliminar_medico.php", {
        method: "POST",
        body: formData,
      })
        .then((response) => response.json())
        .then((data) => {
          cerrarCargando();

          if (data.success) {
            mostrarExito(data.mensaje);
            cargarMedicos();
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
document
  .getElementById("inputBuscarMedico")
  .addEventListener("input", function (e) {
    aplicarFiltros();
  });

// Select de especialidad - filtra por especialidad
document
  .getElementById("filtroEspecialidad")
  .addEventListener("change", function (e) {
    aplicarFiltros();
  });

// Aplica filtros de busqueda y especialidad
function aplicarFiltros() {
  const terminoBusqueda = document
    .getElementById("inputBuscarMedico")
    .value.toLowerCase();
  const especialidadSeleccionada =
    document.getElementById("filtroEspecialidad").value;

  let medicosFiltrados = medicosGlobal;

  // Filtramos por especialidad si hay una seleccionada
  if (especialidadSeleccionada) {
    medicosFiltrados = medicosFiltrados.filter((medico) => {
      return (
        medico.especialidad === especialidadSeleccionada ||
        String(medico.especialidadId) === especialidadSeleccionada
      );
    });
  }

  // Filtramos por texto de busqueda
  if (terminoBusqueda) {
    medicosFiltrados = medicosFiltrados.filter((medico) => {
      const nombre = medico.nombreCompleto.toLowerCase();
      const especialidad = medico.especialidad.toLowerCase();
      const cedula = medico.cedulaProfesional.toLowerCase();

      return (
        nombre.includes(terminoBusqueda) ||
        especialidad.includes(terminoBusqueda) ||
        cedula.includes(terminoBusqueda)
      );
    });
  }

  mostrarMedicosEnGrid(medicosFiltrados);
}
