/* Controlador Servicios - maneja el CRUD de servicios medicos */

// variable para saber si estamos editando o creando un servicio
let servicioEditandoId = null;

// cuando carga la pagina inicializamos todo
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarServicios();
  cargarEspecialidades();
});

// verificamos que el usuario tenga sesion activa
function verificarSesion() {
  const sesionActiva = sessionStorage.getItem("sesionActiva");
  if (!sesionActiva) {
    window.location.href = "../index.html";
  }

  // mostramos el nombre del usuario en la interfaz
  const usuario = sessionStorage.getItem("usuario");
  if (usuario) {
    document.getElementById("nombreUsuario").textContent = usuario;
    document.getElementById("inicialesUsuario").textContent = usuario
      .charAt(0)
      .toUpperCase();
  }
}

// inicializamos el modulo con animaciones y cargamos los servicios
function inicializarServicios() {
  // animamos las tarjetas de servicios
  anime({
    targets: ".tarjeta-servicio",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(80),
    duration: 600,
    easing: "easeOutExpo",
  });

  cargarServicios();
}

// evento para mostrar formulario de nuevo servicio
document
  .getElementById("btnNuevoServicio")
  .addEventListener("click", function () {
    mostrarFormularioServicio("nuevo");
  });

// evento para volver a la lista de servicios
document
  .getElementById("btnVolverListaServicios")
  .addEventListener("click", function () {
    mostrarListaServicios();
  });

// evento para cancelar el formulario
document
  .getElementById("btnCancelarFormServicio")
  .addEventListener("click", function () {
    mostrarListaServicios();
  });

// mostramos el formulario para crear o editar un servicio
function mostrarFormularioServicio(tipo, datos = null) {
  // ocultamos la lista y mostramos el formulario
  document.getElementById("vistaListaServicios").style.display = "none";
  document.getElementById("vistaFormularioServicio").style.display = "block";

  if (tipo === "nuevo") {
    // modo creacion: limpiamos el formulario
    servicioEditandoId = null;
    document.getElementById("tituloFormularioServicio").textContent =
      "Nuevo Servicio";
    document.getElementById("formularioServicio").reset();
    document.getElementById("servicioActivo").checked = true;
  } else {
    // modo edicion: cargamos los datos del servicio
    document.getElementById("tituloFormularioServicio").textContent =
      "Editar Servicio";
    if (datos) {
      servicioEditandoId = datos.idServicio;
      document.getElementById("nombreServicio").value = datos.nombreServicio;
      document.getElementById("precioServicio").value = datos.precio;
      document.getElementById("categoriaServicio").value = datos.categoria;

      // manejamos el select de especialidad
      const selectEspecialidad = document.getElementById(
        "especialidadServicio"
      );
      if (selectEspecialidad) {
        const valorEspecialidad = datos.especialidadId || "";
        if (valorEspecialidad) {
          // si no existe la opcion, la agregamos
          const existeOpcion = Array.from(selectEspecialidad.options).some(
            (opt) => opt.value === String(valorEspecialidad)
          );
          if (!existeOpcion && datos.nombreEspecialidad) {
            selectEspecialidad.add(
              new Option(datos.nombreEspecialidad, valorEspecialidad)
            );
          }
        }
        selectEspecialidad.value = valorEspecialidad;
      }
      document.getElementById("duracionServicio").value = datos.duracion || "";
      document.getElementById("servicioActivo").checked = datos.activo;
    }
  }

  // animamos la aparicion del formulario
  anime({
    targets: "#vistaFormularioServicio .tarjeta",
    translateX: [100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// volvemos a mostrar la lista de servicios
function mostrarListaServicios() {
  document.getElementById("vistaFormularioServicio").style.display = "none";
  document.getElementById("vistaListaServicios").style.display = "block";

  // animamos las tarjetas al volver
  anime({
    targets: ".tarjeta-servicio",
    scale: [0.9, 1],
    opacity: [0, 1],
    delay: anime.stagger(50),
    duration: 400,
    easing: "easeOutExpo",
  });
}

// manejamos el envio del formulario de servicio
document
  .getElementById("formularioServicio")
  .addEventListener("submit", async function (e) {
    e.preventDefault();

    // preparamos los datos del formulario
    const formData = new FormData();
    formData.append(
      "nombreServicio",
      document.getElementById("nombreServicio").value
    );
    formData.append("precio", document.getElementById("precioServicio").value);
    formData.append(
      "categoria",
      document.getElementById("categoriaServicio").value
    );
    formData.append(
      "especialidadId",
      document.getElementById("especialidadServicio").value
    );
    formData.append(
      "duracion",
      document.getElementById("duracionServicio").value
    );

    if (document.getElementById("servicioActivo").checked) {
      formData.append("activo", "1");
    }

    mostrarCargando("Guardando servicio...");

    try {
      // decidimos si es registro nuevo o actualizacion
      let url = "../php/servicios/registrar_servicio.php";

      if (servicioEditandoId) {
        url = "../php/servicios/actualizar_servicio.php";
        formData.append("idServicio", servicioEditandoId);
      }

      const response = await fetch(url, {
        method: "POST",
        body: formData,
      });

      const data = await response.json();

      cerrarCargando();

      if (data.success) {
        mostrarExito(data.mensaje || "Servicio guardado correctamente");
        mostrarListaServicios();
        cargarServicios();
      } else {
        mostrarError(data.mensaje || "Error al guardar el servicio");
      }
    } catch (error) {
      cerrarCargando();
      mostrarError("Error de conexion con el servidor");
      console.error("Error:", error);
    }
  });

// cargamos los servicios desde el servidor aplicando los filtros
async function cargarServicios() {
  try {
    // obtenemos los valores de los filtros
    const busqueda = document.getElementById("inputBuscarServicio").value;
    const categoria = document.getElementById("filtroCategoria").value;
    const especialidad = document.getElementById(
      "filtroEspecialidadServicio"
    ).value;

    // construimos la URL con los parametros
    let url = "../php/servicios/obtener_servicios.php?";
    const params = [];

    if (busqueda) params.push(`busqueda=${encodeURIComponent(busqueda)}`);
    if (categoria) params.push(`categoria=${encodeURIComponent(categoria)}`);
    if (especialidad)
      params.push(`especialidad=${encodeURIComponent(especialidad)}`);

    url += params.join("&");

    const response = await fetch(url);
    const data = await response.json();

    if (data.success) {
      mostrarServiciosEnTabla(data.servicios);
    } else {
      console.error("Error al cargar servicios:", data.mensaje);
    }
  } catch (error) {
    console.error("Error de conexion:", error);
    mostrarError("Error al cargar los servicios");
  }
}

// mostramos los servicios en el grid de tarjetas
function mostrarServiciosEnTabla(servicios) {
  const contenedor = document.getElementById("contenedorServicios");
  contenedor.innerHTML = "";

  // si no hay servicios mostramos mensaje
  if (servicios.length === 0) {
    contenedor.innerHTML = `
      <div class="col-12 text-center py-5">
        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
        <p class="text-muted">No se encontraron servicios</p>
      </div>
    `;
    return;
  }

  // generamos una tarjeta por cada servicio
  servicios.forEach((servicio) => {
    const col = document.createElement("div");
    col.className = "col-md-4 col-lg-3 mb-4";

    col.innerHTML = `
      <div class="tarjeta-servicio">
        <div class="nombre-servicio">${servicio.nombreServicio}</div>
        <div class="precio-servicio">$${parseFloat(servicio.precio).toFixed(
          2
        )}</div>
        <div class="detalle-servicio">
          <i class="fas fa-stethoscope me-1"></i>
          ${servicio.nombreEspecialidad || "General (todas)"}
        </div>
        <div class="mb-2">
          <small class="text-muted">
            <i class="fas fa-tag me-1"></i>${
              servicio.categoria || "Sin categoria"
            }
          </small>
        </div>
        ${
          servicio.duracion
            ? `<div class="mb-2"><small class="text-muted"><i class="fas fa-clock me-1"></i>${servicio.duracion} min</small></div>`
            : ""
        }
        <div class="d-flex gap-2">
          <button
            class="btn btn-sm btn-warning flex-fill"
            onclick="editarServicio(${servicio.idServicio})"
          >
            <i class="fas fa-edit"></i> Editar
          </button>
          <button
            class="btn btn-sm btn-danger flex-fill"
            onclick="eliminarServicio(${servicio.idServicio})"
          >
            <i class="fas fa-trash"></i> Eliminar
          </button>
        </div>
      </div>
    `;

    contenedor.appendChild(col);
  });

  // animamos las tarjetas
  anime({
    targets: ".tarjeta-servicio",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(80),
    duration: 600,
    easing: "easeOutExpo",
  });
}

// cargamos un servicio especifico para editarlo
async function editarServicio(id) {
  mostrarCargando("Cargando servicio...");

  try {
    const response = await fetch(
      `../php/servicios/obtener_servicios.php?id=${id}`
    );
    const data = await response.json();

    cerrarCargando();

    if (data.success) {
      mostrarFormularioServicio("editar", data.servicio);
    } else {
      mostrarError(data.mensaje || "Error al cargar el servicio");
    }
  } catch (error) {
    cerrarCargando();
    mostrarError("Error de conexion con el servidor");
    console.error("Error:", error);
  }
}

// eliminamos un servicio previa confirmacion
async function eliminarServicio(id) {
  const result = await confirmarAccion(
    "¿Eliminar servicio?",
    "¿Estas seguro de eliminar este servicio?"
  );

  if (result.isConfirmed) {
    mostrarCargando("Eliminando servicio...");

    try {
      const formData = new FormData();
      formData.append("idServicio", id);

      const response = await fetch("../php/servicios/eliminar_servicio.php", {
        method: "POST",
        body: formData,
      });

      const data = await response.json();

      cerrarCargando();

      if (data.success) {
        mostrarExito(data.mensaje || "Servicio eliminado correctamente");
        cargarServicios();
      } else {
        mostrarError(data.mensaje || "Error al eliminar el servicio");
      }
    } catch (error) {
      cerrarCargando();
      mostrarError("Error de conexion con el servidor");
      console.error("Error:", error);
    }
  }
}

// cargamos las especialidades para los selects del formulario y filtros
async function cargarEspecialidades() {
  try {
    const response = await fetch(
      "../php/especialidades/obtener_especialidades.php?estado=activa"
    );
    const data = await response.json();

    if (data.success) {
      const selectEspecialidad = document.getElementById(
        "especialidadServicio"
      );
      const filtroEspecialidad = document.getElementById(
        "filtroEspecialidadServicio"
      );

      if (!selectEspecialidad || !filtroEspecialidad) {
        return;
      }

      // limpiamos opciones existentes excepto la primera (placeholder)
      while (selectEspecialidad.options.length > 1) {
        selectEspecialidad.remove(1);
      }
      while (filtroEspecialidad.options.length > 1) {
        filtroEspecialidad.remove(1);
      }

      const especialidades = Array.isArray(data.especialidades)
        ? data.especialidades
        : [];

      // agregamos cada especialidad a los selects
      especialidades.forEach((esp) => {
        const id = esp.idEspecialidad || esp.id;
        const nombre = esp.nombreEspecialidad || esp.nombre;

        if (!id || !nombre) {
          return;
        }

        selectEspecialidad.add(new Option(nombre, id));
        filtroEspecialidad.add(new Option(nombre, id));
      });
    }
  } catch (error) {
    console.error("Error al cargar especialidades:", error);
  }
}

// evento de busqueda en tiempo real
document
  .getElementById("inputBuscarServicio")
  .addEventListener("input", function () {
    cargarServicios();
  });

// evento para filtrar por categoria
document
  .getElementById("filtroCategoria")
  .addEventListener("change", function () {
    cargarServicios();
  });

// evento para filtrar por especialidad
document
  .getElementById("filtroEspecialidadServicio")
  .addEventListener("change", function () {
    cargarServicios();
  });
