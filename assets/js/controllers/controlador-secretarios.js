/*
  Controlador Secretarios - CRUD de secretarios
  Carga, muestra en grid, edita y elimina secretarios
*/

// Cuando carga la pagina verificamos sesion e inicializamos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarSecretarios();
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
function inicializarSecretarios() {
  anime({
    targets: ".tarjeta-secretario",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutExpo",
  });

  cargarSecretarios();
}

// Variables globales para edicion y filtros
let secretarioEditando = null;
let secretariosGlobal = [];

// Boton nuevo secretario
document
  .getElementById("btnNuevoSecretario")
  .addEventListener("click", function () {
    secretarioEditando = null;
    mostrarFormularioSecretario("nuevo");
  });

// Boton volver a lista
document
  .getElementById("btnVolverListaSecretarios")
  .addEventListener("click", function () {
    secretarioEditando = null;
    mostrarListaSecretarios();
  });

// Boton cancelar formulario
document
  .getElementById("btnCancelarFormSecretario")
  .addEventListener("click", function () {
    secretarioEditando = null;
    mostrarListaSecretarios();
  });

// Muestra el formulario para nuevo o editar secretario
function mostrarFormularioSecretario(tipo, datos = null) {
  // Ocultamos lista y mostramos formulario
  document.getElementById("vistaListaSecretarios").style.display = "none";
  document.getElementById("vistaFormularioSecretario").style.display = "block";

  if (tipo === "nuevo") {
    // Configuramos formulario vacio para nuevo secretario
    document.getElementById("tituloFormularioSecretario").textContent =
      "Nuevo Secretario/a";
    document.getElementById("formularioSecretario").reset();

    // Hacemos la contrasena obligatoria para nuevo
    document.getElementById("contrasenaSecretario").required = true;
    document.querySelector('label[for="contrasenaSecretario"]').innerHTML =
      '<i class="fas fa-lock me-2"></i>Contrasena *';

    // Cargamos medicos despues de que el DOM este completamente renderizado
    setTimeout(() => cargarMedicosParaAsignar(), 100);
  } else {
    // Configuramos formulario para edicion
    document.getElementById("tituloFormularioSecretario").textContent =
      "Editar Secretario/a";

    // Hacemos la contrasena opcional para editar
    document.getElementById("contrasenaSecretario").required = false;
    document.querySelector('label[for="contrasenaSecretario"]').innerHTML =
      '<i class="fas fa-lock me-2"></i>Contrasena (dejar en blanco para no cambiar)';

    // Llenamos campos con datos existentes
    if (datos) {
      document.getElementById("nombreCompletoSecretario").value =
        datos.nombreCompleto;
      document.getElementById("telefonoSecretario").value =
        datos.telefono || "";
      document.getElementById("correoSecretario").value =
        datos.correoElectronico || "";
      document.getElementById("direccionSecretario").value =
        datos.direccion || "";
      document.getElementById("usuarioSecretario").value = datos.usuario;
      document.getElementById("contrasenaSecretario").value = "";
      document.getElementById("rolSecretario").value = datos.rol;

      // Cargamos medicos con los que ya estan asignados
      setTimeout(() => cargarMedicosParaAsignar(datos.medicos || []), 100);
    }
  }

  // Animacion de entrada
  anime({
    targets: "#vistaFormularioSecretario .tarjeta",
    translateX: [100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Vuelve a mostrar la lista de secretarios
function mostrarListaSecretarios() {
  document.getElementById("vistaFormularioSecretario").style.display = "none";
  document.getElementById("vistaListaSecretarios").style.display = "block";

  // Animacion de entrada para las tarjetas
  anime({
    targets: ".tarjeta-secretario",
    scale: [0.9, 1],
    opacity: [0, 1],
    delay: anime.stagger(50),
    duration: 400,
    easing: "easeOutExpo",
  });
}

// Manejamos envio del formulario de secretario
document
  .getElementById("formularioSecretario")
  .addEventListener("submit", function (e) {
    e.preventDefault();

    // Validamos contrasena
    const contrasena = document.getElementById("contrasenaSecretario").value;

    if (!secretarioEditando && contrasena.length < 6) {
      mostrarError("La contrasena debe tener al menos 6 caracteres");
      return;
    }

    if (secretarioEditando && contrasena && contrasena.length < 6) {
      mostrarError("La contrasena debe tener al menos 6 caracteres");
      return;
    }

    // Validamos correo si se proporciono
    const correo = document.getElementById("correoSecretario").value;
    if (correo && !validarEmail(correo)) {
      mostrarError("El formato del correo electronico no es valido");
      return;
    }

    // Preparamos datos para enviar
    const formData = new FormData(this);

    // Agregamos id si estamos editando
    if (secretarioEditando) {
      formData.append("idSecretario", secretarioEditando);
    }

    // Determinamos URL segun si es nuevo o edicion
    const url = secretarioEditando
      ? "../php/secretarios/actualizar_secretario.php"
      : "../php/secretarios/registrar_secretario.php";

    mostrarCargando(
      secretarioEditando
        ? "Actualizando secretario/a"
        : "Guardando secretario/a"
    );

    // Enviamos al servidor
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
            secretarioEditando = null;
            mostrarListaSecretarios();
            cargarSecretarios();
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

// Obtiene todos los secretarios del servidor
function cargarSecretarios() {
  mostrarCargando("Cargando secretarios");

  fetch("../php/secretarios/obtener_secretarios.php")
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        // Guardamos en variable global para filtros
        secretariosGlobal = data.secretarios;
        mostrarSecretariosEnGrid(data.secretarios);
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar secretarios: " + error.message);
    });
}

// Muestra los secretarios en formato de tarjetas (grid)
function mostrarSecretariosEnGrid(secretarios) {
  const contenedor = document.getElementById("contenedorSecretarios");
  contenedor.innerHTML = "";

  // Si no hay secretarios mostramos mensaje
  if (secretarios.length === 0) {
    contenedor.innerHTML = `
      <div class="col-12">
        <div class="alert alert-info">
          <i class="fas fa-info-circle me-2"></i>
          No hay secretarios registrados
        </div>
      </div>
    `;
    return;
  }

  // Generamos tarjeta para cada secretario
  secretarios.forEach((secretario) => {
    const html = `
      <div class="col-md-4 col-lg-3 mb-4">
        <div class="tarjeta-secretario">
          <div class="foto-secretario">
            <i class="fas fa-user-tie"></i>
          </div>
          <h4 class="nombre-secretario">${secretario.nombreCompleto}</h4>
          <p class="rol-secretario">${secretario.rol}</p>
          <div class="info-secretario">
            <i class="fas fa-user"></i>
            Usuario: ${secretario.usuario}
          </div>
          <div class="info-secretario">
            <i class="fas fa-phone"></i>
            Tel: ${secretario.telefono || "N/A"}
          </div>
          <div class="info-secretario">
            <i class="fas fa-check-circle"></i>
            Estado: ${secretario.estatus}
          </div>
          <div class="medicos-asignados">
            <h6><i class="fas fa-user-md me-1"></i>Medicos a cargo:</h6>
            <div class="lista-medicos">
              ${secretario.totalMedicos} medico(s)
            </div>
          </div>
          <div class="d-flex gap-2 mt-3">
            <button
              class="btn btn-sm btn-info flex-fill"
              onclick="verSecretario(${secretario.idSecretario})">
              <i class="fas fa-eye"></i>
            </button>
            <button
              class="btn btn-sm btn-warning flex-fill"
              onclick="editarSecretario(${secretario.idSecretario})">
              <i class="fas fa-edit"></i>
            </button>
            <button
              class="btn btn-sm btn-danger flex-fill"
              onclick="eliminarSecretario(${secretario.idSecretario})">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </div>
      </div>
    `;
    contenedor.innerHTML += html;
  });

  anime({
    targets: ".tarjeta-secretario",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutExpo",
  });
}

// Muestra los detalles de un secretario en modal
function verSecretario(id) {
  mostrarCargando("Cargando detalles");

  fetch(`../php/secretarios/obtener_secretarios.php?id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        const s = data.secretario;

        // Armamos lista de medicos asignados
        let htmlMedicos = "<p><strong>Medicos asignados:</strong></p><ul>";
        if (s.medicos && s.medicos.length > 0) {
          s.medicos.forEach((medico) => {
            htmlMedicos += `<li>${medico.nombreCompleto} - ${medico.especialidad}</li>`;
          });
        } else {
          htmlMedicos += "<li>Sin medicos asignados</li>";
        }
        htmlMedicos += "</ul>";

        Swal.fire({
          title: s.nombreCompleto,
          html: `
            <div style="text-align: left;">
              <p><strong>Usuario:</strong> ${s.usuario}</p>
              <p><strong>Rol:</strong> ${s.rol}</p>
              <p><strong>Telefono:</strong> ${s.telefono || "N/A"}</p>
              <p><strong>Email:</strong> ${s.correoElectronico || "N/A"}</p>
              <p><strong>Direccion:</strong> ${s.direccion || "N/A"}</p>
              <hr>
              ${htmlMedicos}
              <hr>
              <p><strong>Fecha de Ingreso:</strong> ${new Date(
                s.fechaIngreso
              ).toLocaleDateString("es-MX")}</p>
              <p><strong>Estado:</strong> ${
                s.estatus == 1 ? "Activo" : "Inactivo"
              }</p>
              ${
                s.ultimoAcceso
                  ? `<p><strong>ultimo Acceso:</strong> ${new Date(
                      s.ultimoAcceso
                    ).toLocaleString("es-MX")}</p>`
                  : ""
              }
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

// Carga datos del secretario y abre formulario de edicion
function editarSecretario(id) {
  mostrarCargando("Cargando datos");

  fetch(`../php/secretarios/obtener_secretarios.php?id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      cerrarCargando();

      if (data.success) {
        // Guardamos id y mostramos formulario con datos
        secretarioEditando = id;
        mostrarFormularioSecretario("editar", data.secretario);
      } else {
        mostrarError(data.mensaje);
      }
    })
    .catch((error) => {
      cerrarCargando();
      mostrarError("Error al cargar el secretario: " + error.message);
    });
}

// Elimina (desactiva) un secretario previa confirmacion
function eliminarSecretario(id) {
  confirmarAccion(
    "¿Eliminar secretario/a?",
    "Esta accion desactivara al secretario/a y su usuario del sistema"
  ).then((result) => {
    if (result.isConfirmed) {
      mostrarCargando("Eliminando secretario/a");

      const formData = new FormData();
      formData.append("idSecretario", id);

      // Enviamos peticion de eliminacion
      fetch("../php/secretarios/eliminar_secretario.php", {
        method: "POST",
        body: formData,
      })
        .then((response) => response.json())
        .then((data) => {
          cerrarCargando();

          if (data.success) {
            mostrarExito(data.mensaje);
            cargarSecretarios();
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

// Evento de busqueda por texto
document
  .getElementById("inputBuscarSecretario")
  .addEventListener("input", function (e) {
    aplicarFiltros();
  });

// Evento de filtro por estado
document
  .getElementById("filtroEstadoSecretario")
  .addEventListener("change", function (e) {
    aplicarFiltros();
  });

// Aplica filtros de busqueda y estado a la lista
function aplicarFiltros() {
  const terminoBusqueda = document
    .getElementById("inputBuscarSecretario")
    .value.toLowerCase();
  const estadoSeleccionado = document.getElementById(
    "filtroEstadoSecretario"
  ).value;

  let secretariosFiltrados = secretariosGlobal;

  // Primero filtramos por estado si hay uno seleccionado
  if (estadoSeleccionado) {
    secretariosFiltrados = secretariosFiltrados.filter((secretario) => {
      return secretario.estatus.toLowerCase() === estadoSeleccionado;
    });
  }

  // Luego filtramos por termino de busqueda
  if (terminoBusqueda) {
    secretariosFiltrados = secretariosFiltrados.filter((secretario) => {
      const nombre = secretario.nombreCompleto.toLowerCase();
      const usuario = (secretario.usuario || "").toLowerCase();
      const telefono = (secretario.telefono || "").toLowerCase();

      return (
        nombre.includes(terminoBusqueda) ||
        usuario.includes(terminoBusqueda) ||
        telefono.includes(terminoBusqueda)
      );
    });
  }

  mostrarSecretariosEnGrid(secretariosFiltrados);
}

// Valida formato de correo electronico
function validarEmail(email) {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return re.test(email);
}

// Carga lista de medicos disponibles para asignar al secretario
function cargarMedicosParaAsignar(medicosAsignados = []) {
  console.log("Iniciando cargarMedicosParaAsignar...");
  console.log("Medicos asignados recibidos:", medicosAsignados);

  const contenedor = document.getElementById("listaMedicosAsignar");

  // Verificamos que el elemento existe
  if (!contenedor) {
    console.error("Error: No se encontro el elemento 'listaMedicosAsignar'");
    console.error(
      "vistaFormularioSecretario display:",
      document.getElementById("vistaFormularioSecretario")?.style.display
    );
    console.error(
      "Todos los elementos con id en el formulario:",
      Array.from(
        document
          .getElementById("vistaFormularioSecretario")
          ?.querySelectorAll("[id]") || []
      ).map((el) => el.id)
    );

    // Intentamos de nuevo despues de un momento
    setTimeout(() => {
      const contenedor2 = document.getElementById("listaMedicosAsignar");
      if (contenedor2) {
        console.log("Elemento encontrado en segundo intento");
        cargarMedicosParaAsignar(medicosAsignados);
      } else {
        mostrarError(
          "No se puede cargar la lista de medicos. Por favor, recarga la pagina."
        );
      }
    }, 200);
    return;
  }

  console.log("Elemento listaMedicosAsignar encontrado");

  // Mostramos mensaje de carga
  contenedor.innerHTML =
    '<div class="text-center text-muted"><i class="fas fa-spinner fa-spin me-2"></i>Cargando medicos...</div>';

  // Obtenemos lista de medicos del servidor
  fetch("../php/medicos/obtener_medicos.php")
    .then((response) => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.text();
    })
    .then((text) => {
      console.log("Respuesta recibida de obtener_medicos.php");
      try {
        const data = JSON.parse(text);
        console.log("Datos parseados:", data);

        if (data.success && data.medicos && data.medicos.length > 0) {
          let html = "";
          data.medicos.forEach((medico) => {
            // Verificamos si el medico esta en la lista de asignados
            const isChecked = medicosAsignados.some(
              (m) => m.idMedico == medico.idMedico
            )
              ? "checked"
              : "";

            html += `
              <div class="form-check mb-2 p-2 border-bottom">
                <input 
                  class="form-check-input" 
                  type="checkbox" 
                  value="${medico.idMedico}" 
                  id="medico${medico.idMedico}"
                  name="medicosAsignados[]"
                  ${isChecked}>
                <label class="form-check-label w-100" for="medico${medico.idMedico}">
                  <strong>${medico.nombreCompleto}</strong>
                  <br>
                  <small class="text-muted">
                    <i class="fas fa-stethoscope me-1"></i>${medico.especialidad} | 
                    <i class="fas fa-id-card me-1"></i>${medico.cedulaProfesional}
                  </small>
                </label>
              </div>
            `;
          });

          const contenedorActual = document.getElementById(
            "listaMedicosAsignar"
          );
          if (contenedorActual) {
            contenedorActual.innerHTML = html;
            console.log("Lista de medicos cargada correctamente");
          } else {
            console.error(
              "El contenedor desaparecio mientras se cargaban los datos"
            );
          }
        } else {
          const contenedorActual = document.getElementById(
            "listaMedicosAsignar"
          );
          if (contenedorActual) {
            contenedorActual.innerHTML = `
              <div class="alert alert-warning mb-0">
                <i class="fas fa-exclamation-triangle me-2"></i>
                No hay medicos disponibles. Registra medicos primero para poder asignarlos.
              </div>
            `;
          }
        }
      } catch (e) {
        console.error("Error al parsear JSON:", e);
        console.error("Respuesta del servidor:", text);
        const contenedorActual = document.getElementById("listaMedicosAsignar");
        if (contenedorActual) {
          contenedorActual.innerHTML = `
            <div class="alert alert-danger mb-0">
              <i class="fas fa-times-circle me-2"></i>
              Error al procesar respuesta del servidor
            </div>
          `;
        }
      }
    })
    .catch((error) => {
      console.error("Error al cargar medicos:", error);
      const elem = document.getElementById("listaMedicosAsignar");
      if (elem) {
        elem.innerHTML = `
          <div class="alert alert-danger mb-0">
            <i class="fas fa-times-circle me-2"></i>
            Error al cargar la lista de medicos: ${error.message}
          </div>
        `;
      }
    });
}
