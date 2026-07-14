/*
  Controlador Especialidades - CRUD de especialidades medicas
  Carga, muestra en grid, edita y elimina especialidades
*/

// Cuando carga la pagina verificamos sesion e inicializamos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarEspecialidades();

  // Evento para filtrar por estado
  const filtroEstado = document.getElementById("filtroEstadoEspecialidad");
  if (filtroEstado) {
    filtroEstado.addEventListener("change", () => cargarEspecialidades());
  }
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

// Carga inicial de especialidades
function inicializarEspecialidades() {
  cargarEspecialidades();
}

// Variable global para edicion
let especialidadEditando = null;

// Boton nueva especialidad
document
  .getElementById("btnNuevaEspecialidad")
  .addEventListener("click", function () {
    especialidadEditando = null;
    mostrarFormularioEspecialidad("nueva");
  });

// Boton volver a lista
document
  .getElementById("btnVolverListaEspecialidades")
  .addEventListener("click", function () {
    especialidadEditando = null;
    mostrarListaEspecialidades();
  });

// Boton cancelar formulario
document
  .getElementById("btnCancelarFormEspecialidad")
  .addEventListener("click", function () {
    especialidadEditando = null;
    mostrarListaEspecialidades();
  });

// Muestra el formulario para nueva o editar especialidad
function mostrarFormularioEspecialidad(tipo, datos = null) {
  // Ocultamos lista y mostramos formulario
  document.getElementById("vistaListaEspecialidades").style.display = "none";
  document.getElementById("vistaFormularioEspecialidad").style.display =
    "block";

  if (tipo === "nueva") {
    // Formulario vacio para nueva especialidad
    document.getElementById("tituloFormularioEspecialidad").textContent =
      "Nueva Especialidad";
    document.getElementById("formularioEspecialidad").reset();
    document.getElementById("especialidadActiva").checked = true;
  } else {
    // Llenamos con datos existentes para edicion
    document.getElementById("tituloFormularioEspecialidad").textContent =
      "Editar Especialidad";
    if (datos) {
      document.getElementById("nombreEspecialidad").value = datos.nombre;
      document.getElementById("descripcionEspecialidad").value =
        datos.descripcion;
      document.getElementById("especialidadActiva").checked = datos.activa;
    }
  }

  // Animacion de entrada
  anime({
    targets: "#vistaFormularioEspecialidad .tarjeta",
    scale: [0.8, 1],
    opacity: [0, 1],
    duration: 600,
    easing: "easeOutElastic(1, .5)",
  });
}

// Vuelve a mostrar la lista de especialidades
function mostrarListaEspecialidades() {
  document.getElementById("vistaFormularioEspecialidad").style.display = "none";
  document.getElementById("vistaListaEspecialidades").style.display = "block";

  // Animacion de entrada para las tarjetas
  anime({
    targets: ".tarjeta-especialidad",
    scale: [0.9, 1],
    opacity: [0, 1],
    delay: anime.stagger(80),
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Manejamos envio del formulario
document
  .getElementById("formularioEspecialidad")
  .addEventListener("submit", function (e) {
    e.preventDefault();

    const formData = new FormData(this);

    // Si estamos editando agregamos el ID
    if (especialidadEditando) {
      formData.append("idEspecialidad", especialidadEditando);
    }

    // Determinamos URL segun si es nueva o edicion
    const url = especialidadEditando
      ? "../php/especialidades/actualizar_especialidad.php"
      : "../php/especialidades/registrar_especialidad.php";

    mostrarCargando(
      especialidadEditando
        ? "Actualizando especialidad"
        : "Guardando especialidad"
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
            especialidadEditando = null;
            mostrarListaEspecialidades();
            cargarEspecialidades();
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

// Obtiene todas las especialidades del servidor
function cargarEspecialidades() {
  mostrarCargando("Cargando especialidades");

  // Obtenemos filtro de estado si existe
  const estado = document.getElementById("filtroEstadoEspecialidad")?.value;
  const params = [];
  if (estado) {
    params.push(`estado=${encodeURIComponent(estado)}`);
  }
  const url =
    "../php/especialidades/obtener_especialidades.php" +
    (params.length ? `?${params.join("&")}` : "");

  fetch(url)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        mostrarEspecialidadesEnGrid(data.especialidades);
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar especialidades: " + error.message);
      console.error("Error:", error);
    });
}

// Muestra las especialidades en formato de tarjetas (grid)
function mostrarEspecialidadesEnGrid(especialidades) {
  const contenedor = document.getElementById("contenedorEspecialidades");
  contenedor.innerHTML = "";

  // Mensaje si no hay especialidades
  if (especialidades.length === 0) {
    contenedor.innerHTML = `
      <div class="col-12">
        <div class="alert alert-info">
          <i class="fas fa-info-circle me-2"></i>
          No hay especialidades registradas
        </div>
      </div>
    `;
    return;
  }

  // Icono por defecto para todas las especialidades
  const iconoDefault = "fa-stethoscope";

  // Generamos tarjeta para cada especialidad
  especialidades.forEach((esp) => {
    // Badge de estado activo/inactivo
    const estadoBadge = esp.activa
      ? '<span class="badge bg-success">Activa</span>'
      : '<span class="badge bg-secondary">Inactiva</span>';

    const html = `
      <div class="col-md-6 col-lg-4 mb-4">
        <div class="tarjeta-especialidad">
          <div class="icono-especialidad">
            <i class="fas ${iconoDefault}"></i>
          </div>
          <div class="text-center mb-2">${estadoBadge}</div>
          <h4 class="nombre-especialidad">${esp.nombre}</h4>
          <p class="descripcion-especialidad">
            ${esp.descripcion}
          </p>
          <div class="info-especialidad">
            <div class="info-item">
              <div class="numero">${esp.totalMedicos}</div>
              <div class="etiqueta">Medicos</div>
            </div>
            <div class="info-item">
              <div class="numero">${esp.totalPacientes}</div>
              <div class="etiqueta">Pacientes</div>
            </div>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-sm btn-warning flex-fill" onclick="editarEspecialidad(${esp.id})">
              <i class="fas fa-edit"></i> Editar
            </button>
            <button class="btn btn-sm btn-info flex-fill" onclick="verDetalleEspecialidad(${esp.id})">
              <i class="fas fa-eye"></i> Ver
            </button>
            <button class="btn btn-sm btn-danger flex-fill" onclick="eliminarEspecialidad(${esp.id})">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </div>
      </div>
    `;

    contenedor.innerHTML += html;
  });

  anime({
    targets: ".tarjeta-especialidad",
    translateY: [80, 0],
    opacity: [0, 1],
    delay: anime.stagger(120),
    duration: 800,
    easing: "easeOutElastic(1, .5)",
  });
}

// Carga datos de la especialidad y abre formulario de edicion
function editarEspecialidad(id) {
  mostrarCargando("Cargando datos");

  fetch(`../php/especialidades/obtener_especialidades.php?id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        // Guardamos id y mostramos formulario con datos
        especialidadEditando = id;
        mostrarFormularioEspecialidad("editar", {
          nombre: data.especialidad.nombre,
          descripcion: data.especialidad.descripcion,
          activa: data.especialidad.activa,
        });
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar la especialidad: " + error.message);
    });
}

// Muestra detalles de la especialidad en modal
function verDetalleEspecialidad(id) {
  mostrarCargando("Cargando detalles");

  fetch(`../php/especialidades/obtener_especialidades.php?id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        const esp = data.especialidad;
        // Mostramos modal con informacion
        Swal.fire({
          title: esp.nombre,
          html: `
            <div style="text-align: left;">
              <p><strong>Descripcion:</strong><br>${esp.descripcion}</p>
              <hr>
              <p><strong>Medicos asignados:</strong> ${esp.totalMedicos}</p>
              <p><strong>Pacientes atendidos:</strong> ${esp.totalPacientes}</p>
              <p><strong>Estado:</strong> ${
                esp.activa ? "Activa" : "Inactiva"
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

// Elimina una especialidad previa confirmacion
function eliminarEspecialidad(id) {
  confirmarAccion(
    "¿Eliminar especialidad?",
    "Esta accion no se puede deshacer"
  ).then((result) => {
    if (result.isConfirmed) {
      mostrarCargando("Eliminando especialidad");

      const formData = new FormData();
      formData.append("idEspecialidad", id);

      // Enviamos peticion de eliminacion
      fetch("../php/especialidades/eliminar_especialidad.php", {
        method: "POST",
        body: formData,
      })
        .then((response) => response.json())
        .then((data) => {
          cerrarCargando();

          if (data.success) {
            mostrarExito(data.mensaje);
            cargarEspecialidades();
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

// Evento de busqueda de especialidades por texto
document
  .getElementById("inputBuscarEspecialidad")
  .addEventListener("input", function (e) {
    const termino = e.target.value.toLowerCase();
    const tarjetas = document.querySelectorAll(".tarjeta-especialidad");

    // Filtramos tarjetas segun coincidencia
    tarjetas.forEach((tarjeta) => {
      const nombre = tarjeta
        .querySelector(".nombre-especialidad")
        .textContent.toLowerCase();
      const descripcion = tarjeta
        .querySelector(".descripcion-especialidad")
        .textContent.toLowerCase();

      // Si coincide mostramos con animacion, si no ocultamos
      if (nombre.includes(termino) || descripcion.includes(termino)) {
        tarjeta.parentElement.style.display = "block";
        anime({
          targets: tarjeta.parentElement,
          opacity: [0, 1],
          scale: [0.9, 1],
          duration: 300,
        });
      } else {
        tarjeta.parentElement.style.display = "none";
      }
    });
  });
