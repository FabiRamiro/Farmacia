/*
  Controlador Agenda - Calendario de citas medicas
  Muestra calendario mensual, citas del dia y permite crear/editar citas
*/

// Variables globales
let mesActual = new Date().getMonth();
let anioActual = new Date().getFullYear();
let fechaSeleccionada = new Date();
let citasMes = {};
let pacientes = [];
let medicos = [];
let citaEditando = null;

// Cuando carga la pagina verificamos sesion e inicializamos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarAgenda();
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

// Inicializa la agenda cargando pacientes, medicos y citas
async function inicializarAgenda() {
  // Animacion de entrada
  anime({
    targets: ".tarjeta",
    translateY: [30, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutExpo",
  });

  // Cargamos datos para los selects
  await cargarPacientes();
  await cargarMedicos();

  generarCalendario();
  await cargarCitasMes();
  cargarCitasDia();
}

// Carga pacientes para el select
async function cargarPacientes() {
  try {
    const response = await fetch("../php/pacientes/obtener_pacientes.php");
    const data = await response.json();
    if (data.success) {
      pacientes = data.pacientes;
      const select = document.getElementById("pacienteCita");
      select.innerHTML = '<option value="">Selecciona un paciente...</option>';
      pacientes.forEach((pac) => {
        const option = document.createElement("option");
        option.value = pac.idPaciente;
        option.textContent = pac.nombreCompleto;
        select.appendChild(option);
      });
    }
  } catch (error) {
    console.error("Error al cargar pacientes:", error);
  }
}

// Carga medicos para el select
async function cargarMedicos() {
  try {
    const response = await fetch("../php/medicos/obtener_medicos.php");
    const data = await response.json();
    if (data.success) {
      medicos = data.medicos;
      const select = document.getElementById("medicoCita");
      select.innerHTML = '<option value="">Selecciona un medico...</option>';
      medicos.forEach((med) => {
        const option = document.createElement("option");
        option.value = med.idMedico;
        option.textContent = `${med.nombreCompleto} - ${
          med.especialidad || "General"
        }`;
        select.appendChild(option);
      });
    }
  } catch (error) {
    console.error("Error al cargar medicos:", error);
  }
}

// Carga citas del mes actual para mostrar en el calendario
async function cargarCitasMes() {
  try {
    const primerDia = new Date(anioActual, mesActual, 1);
    const ultimoDia = new Date(anioActual, mesActual + 1, 0);

    const fechaInicio = formatearFechaSQL(primerDia);
    const fechaFin = formatearFechaSQL(ultimoDia);

    const response = await fetch(
      `../php/agenda/obtener_citas.php?fechaInicio=${fechaInicio}&fechaFin=${fechaFin}`
    );
    const data = await response.json();

    if (data.success) {
      // Agrupamos citas por dia
      citasMes = {};
      data.citas.forEach((cita) => {
        const fechaParts = cita.fecha.split("-");
        const dia = parseInt(fechaParts[2], 10);
        if (!citasMes[dia]) {
          citasMes[dia] = [];
        }
        citasMes[dia].push(cita);
      });

      actualizarContadoresCitas();
    }
  } catch (error) {
    console.error("Error al cargar citas del mes:", error);
  }
}

// Muestra cuantas citas hay en cada dia del calendario
function actualizarContadoresCitas() {
  const dias = document.querySelectorAll(".dia-calendario:not(.dia-otro-mes)");
  dias.forEach((diaDiv) => {
    const diaNumero = parseInt(diaDiv.querySelector(".dia-numero").textContent);
    const citasDiv = diaDiv.querySelector(".cita-mini");

    if (citasMes[diaNumero] && citasMes[diaNumero].length > 0) {
      if (citasDiv) {
        citasDiv.textContent = `${citasMes[diaNumero].length} cita${
          citasMes[diaNumero].length > 1 ? "s" : ""
        }`;
      } else {
        const miniDiv = document.createElement("div");
        miniDiv.className = "cita-mini";
        miniDiv.textContent = `${citasMes[diaNumero].length} cita${
          citasMes[diaNumero].length > 1 ? "s" : ""
        }`;
        diaDiv.appendChild(miniDiv);
      }
    } else {
      if (citasDiv) {
        citasDiv.remove();
      }
    }
  });
}

// Genera el calendario del mes actual
function generarCalendario() {
  const primerDia = new Date(anioActual, mesActual, 1).getDay();
  const diasEnMes = new Date(anioActual, mesActual + 1, 0).getDate();
  const diasMesAnterior = new Date(anioActual, mesActual, 0).getDate();

  const contenedorDias = document.getElementById("diasCalendario");
  contenedorDias.innerHTML = "";

  const nombresMeses = [
    "Enero",
    "Febrero",
    "Marzo",
    "Abril",
    "Mayo",
    "Junio",
    "Julio",
    "Agosto",
    "Septiembre",
    "Octubre",
    "Noviembre",
    "Diciembre",
  ];

  document.getElementById(
    "mesAnioActual"
  ).textContent = `${nombresMeses[mesActual]} ${anioActual}`;

  // Dias del mes anterior
  for (let i = primerDia - 1; i >= 0; i--) {
    const dia = diasMesAnterior - i;
    const divDia = crearDiaCalendario(dia, true, mesActual - 1);
    contenedorDias.appendChild(divDia);
  }

  // Dias del mes actual
  for (let dia = 1; dia <= diasEnMes; dia++) {
    const divDia = crearDiaCalendario(dia, false, mesActual);
    contenedorDias.appendChild(divDia);
  }

  // Dias del mes siguiente
  const diasRestantes = 42 - (primerDia + diasEnMes);
  for (let dia = 1; dia <= diasRestantes; dia++) {
    const divDia = crearDiaCalendario(dia, true, mesActual + 1);
    contenedorDias.appendChild(divDia);
  }
}

// Crea un div para representar un dia del calendario
function crearDiaCalendario(dia, otroMes, mes) {
  const divDia = document.createElement("div");
  divDia.className = "dia-calendario";

  if (otroMes) {
    divDia.classList.add("dia-otro-mes");
  }

  // Marcamos el dia de hoy
  const hoy = new Date();
  if (
    !otroMes &&
    dia === hoy.getDate() &&
    mesActual === hoy.getMonth() &&
    anioActual === hoy.getFullYear()
  ) {
    divDia.classList.add("dia-hoy");
  }

  divDia.innerHTML = `<div class="dia-numero">${dia}</div>`;

  divDia.addEventListener("click", function () {
    fechaSeleccionada = new Date(anioActual, mes, dia);
    actualizarFechaSeleccionada();
    cargarCitasDia();
  });

  return divDia;
}

// Actualiza el texto de la fecha seleccionada
function actualizarFechaSeleccionada() {
  const meses = [
    "Enero",
    "Febrero",
    "Marzo",
    "Abril",
    "Mayo",
    "Junio",
    "Julio",
    "Agosto",
    "Septiembre",
    "Octubre",
    "Noviembre",
    "Diciembre",
  ];

  const textoFecha = `${fechaSeleccionada.getDate()} de ${
    meses[fechaSeleccionada.getMonth()]
  }, ${fechaSeleccionada.getFullYear()}`;
  document.getElementById("fechaSeleccionada").textContent = textoFecha;
}

// Boton mes anterior
document
  .getElementById("btnMesAnterior")
  .addEventListener("click", async function () {
    if (mesActual === 0) {
      mesActual = 11;
      anioActual--;
    } else {
      mesActual--;
    }
    generarCalendario();
    await cargarCitasMes();
  });

// Boton mes siguiente
document
  .getElementById("btnMesSiguiente")
  .addEventListener("click", async function () {
    if (mesActual === 11) {
      mesActual = 0;
      anioActual++;
    } else {
      mesActual++;
    }
    generarCalendario();
    await cargarCitasMes();
  });

// Boton nueva cita
document.getElementById("btnNuevaCita").addEventListener("click", function () {
  mostrarFormularioCita("nueva");
});

// Boton volver al calendario
document
  .getElementById("btnVolverCalendario")
  .addEventListener("click", function () {
    mostrarCalendario();
  });

// Boton cancelar en formulario
document
  .getElementById("btnCancelarFormCita")
  .addEventListener("click", function () {
    mostrarCalendario();
  });

// Muestra formulario para nueva o editar cita
function mostrarFormularioCita(tipo, datos = null) {
  citaEditando = datos;

  // Escondemos el calendario y mostramos el formulario
  document.getElementById("vistaCalendario").style.display = "none";
  document.getElementById("vistaFormularioCita").style.display = "block";

  if (tipo === "nueva") {
    // Si es una cita nueva, vaciamos el formulario
    document.getElementById("tituloFormularioCita").textContent = "Nueva Cita";
    document.getElementById("formularioCita").reset();

    // Fecha minima es manana
    const manana = new Date();
    manana.setDate(manana.getDate() + 1);
    const fechaMinima = formatearFechaInput(manana);
    document.getElementById("fechaCita").setAttribute("min", fechaMinima);

    // Si la fecha seleccionada es pasada, usamos manana
    const fechaStr = formatearFechaInput(fechaSeleccionada);
    const hoy = new Date();
    hoy.setHours(0, 0, 0, 0);
    const fechaSel = new Date(fechaSeleccionada);
    fechaSel.setHours(0, 0, 0, 0);

    if (fechaSel <= hoy) {
      document.getElementById("fechaCita").value = fechaMinima;
    } else {
      document.getElementById("fechaCita").value = fechaStr;
    }
  } else {
    document.getElementById("tituloFormularioCita").textContent = "Editar Cita";

    const manana = new Date();
    manana.setDate(manana.getDate() + 1);
    const fechaMinima = formatearFechaInput(manana);
    document.getElementById("fechaCita").setAttribute("min", fechaMinima);

    // Llenamos los campos con los datos de la cita
    if (datos) {
      document.getElementById("pacienteCita").value = datos.idPaciente;
      document.getElementById("medicoCita").value = datos.idMedico;
      document.getElementById("fechaCita").value = datos.fecha;
      document.getElementById("horaCita").value = datos.hora;
      document.getElementById("motivoCita").value = datos.motivo;
      document.getElementById("observacionesCita").value =
        datos.observaciones || "";
    }
  }

  anime({
    targets: "#vistaFormularioCita .tarjeta",
    translateX: [100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Vuelve a mostrar el calendario
function mostrarCalendario() {
  document.getElementById("vistaFormularioCita").style.display = "none";
  document.getElementById("vistaCalendario").style.display = "block";
  citaEditando = null;

  anime({
    targets: "#vistaCalendario .tarjeta",
    translateX: [-100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Submit del formulario de cita
document
  .getElementById("formularioCita")
  .addEventListener("submit", async function (e) {
    e.preventDefault();

    // Recopilamos los datos
    const formData = new FormData();
    formData.append(
      "idPaciente",
      document.getElementById("pacienteCita").value
    );
    formData.append("idMedico", document.getElementById("medicoCita").value);
    formData.append("fecha", document.getElementById("fechaCita").value);
    formData.append("hora", document.getElementById("horaCita").value);
    formData.append("motivo", document.getElementById("motivoCita").value);
    formData.append(
      "observaciones",
      document.getElementById("observacionesCita").value
    );

    mostrarCargando("Guardando cita...");

    try {
      let url = "../php/agenda/registrar_cita.php";

      // Si estamos editando, usamos endpoint de actualizacion
      if (citaEditando) {
        url = "../php/agenda/actualizar_cita.php";
        formData.append("idCita", citaEditando.idCita);
      }

      const response = await fetch(url, {
        method: "POST",
        body: formData,
      });

      const data = await response.json();

      if (data.success) {
        cerrarCargando();
        mostrarExito("Cita guardada correctamente");
        mostrarCalendario(); // Regresamos al calendario
        await cargarCitasMes(); // Recargamos las citas
        cargarCitasDia(); // Recargamos las citas del dia
      } else {
        throw new Error(data.mensaje || "Error al guardar la cita");
      }
    } catch (error) {
      cerrarCargando();
      mostrarError(error.message);
    }
  });

// Carga las citas del dia seleccionado
async function cargarCitasDia() {
  actualizarFechaSeleccionada();

  const tbody = document.getElementById("tablaCitasDia");
  tbody.innerHTML =
    '<tr><td colspan="6" class="text-center"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>';

  try {
    const fechaStr = formatearFechaSQL(fechaSeleccionada);
    const response = await fetch(
      `../php/agenda/obtener_citas.php?fecha=${fechaStr}`
    );
    const data = await response.json();

    if (data.success) {
      if (data.citas.length === 0) {
        tbody.innerHTML =
          '<tr><td colspan="6" class="text-center">No hay citas programadas para este dia</td></tr>';
        return;
      }

      tbody.innerHTML = "";
      const rol = sessionStorage.getItem("rol");

      data.citas.forEach((cita) => {
        const tr = document.createElement("tr");

        // Guardar el idCita para las funciones onclick
        const citaId = cita.idCita;

        const estadoClass =
          cita.estadoCita === "Programada"
            ? "success"
            : cita.estadoCita === "En Proceso"
            ? "warning"
            : cita.estadoCita === "Atendida"
            ? "info"
            : "secondary";

        tr.innerHTML = `
          <td>${cita.hora}</td>
          <td>${cita.nombrePaciente}</td>
          <td>${cita.nombreMedico}</td>
          <td>${cita.motivo}</td>
          <td><span class="badge bg-${estadoClass}">${
          cita.estadoCita
        }</span></td>
          <td>
            ${
              cita.estadoCita === "Programada"
                ? `
              <button class="btn btn-sm btn-warning me-1" onclick="editarCita(${citaId})">
                <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-sm btn-danger me-1" onclick="cancelarCita(${citaId})">
                <i class="fas fa-times"></i>
              </button>
              ${
                rol === "Medico"
                  ? `
                <button class="btn btn-sm btn-success" onclick="abrirConsulta(${citaId})">
                  <i class="fas fa-folder-open"></i> Abrir
                </button>
              `
                  : ""
              }
            `
                : ""
            }
          </td>
        `;

        tbody.appendChild(tr);
      });
    }
  } catch (error) {
    console.error("Error:", error);
    tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${error.message}</td></tr>`;
  }
}

// Abre el formulario para editar una cita
async function editarCita(idCita) {
  try {
    const response = await fetch(`../php/agenda/obtener_citas.php`);
    const data = await response.json();

    if (data.success) {
      const cita = data.citas.find((c) => c.idCita === idCita);
      if (cita) {
        mostrarFormularioCita("editar", cita);
      }
    }
  } catch (error) {
    mostrarError("Error al cargar la cita");
  }
}

// Cancela una cita
async function cancelarCita(idCita) {
  const result = await confirmarAccion(
    "¿Cancelar cita?",
    "¿Estas seguro de cancelar esta cita?"
  );

  if (result.isConfirmed) {
    mostrarCargando("Cancelando cita...");

    try {
      const formData = new FormData();
      formData.append("idCita", idCita);

      const response = await fetch("../php/agenda/cancelar_cita.php", {
        method: "POST",
        body: formData,
      });

      const data = await response.json();

      if (data.success) {
        cerrarCargando();
        mostrarExito("Cita cancelada correctamente");
        await cargarCitasMes();
        cargarCitasDia();
      } else {
        throw new Error(data.mensaje || "Error al cancelar la cita");
      }
    } catch (error) {
      cerrarCargando();
      mostrarError(error.message);
    }
  }
}

// Abre consulta y crea expediente (solo medicos)
async function abrirConsulta(idCita) {
  const result = await Swal.fire({
    title: "¿Abrir consulta?",
    text: "Se creara un expediente clinico para esta cita",
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#00a0e3",
    cancelButtonColor: "#6c757d",
    confirmButtonText: "Si, abrir consulta",
    cancelButtonText: "Cancelar",
  });

  if (result.isConfirmed) {
    mostrarCargando("Abriendo consulta...");

    try {
      const formData = new FormData();
      formData.append("idCita", idCita);

      const response = await fetch("../php/agenda/abrir_consulta.php", {
        method: "POST",
        body: formData,
      });

      const data = await response.json();

      if (data.success) {
        mostrarExito("Consulta abierta correctamente");
        // Redirigir a expedientes
        setTimeout(() => {
          window.location.href = `expedientes.php?idExpediente=${data.expediente.idExpediente}`;
        }, 1000);
      } else {
        throw new Error(data.mensaje || "Error al abrir consulta");
      }
    } catch (error) {
      cerrarCargando();
      mostrarError(error.message);
    }
  }
}

// Formatea fecha a YYYY-MM-DD para SQL
function formatearFechaSQL(fecha) {
  const year = fecha.getFullYear();
  const month = String(fecha.getMonth() + 1).padStart(2, "0");
  const day = String(fecha.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

// Formatea fecha para input type date
function formatearFechaInput(fecha) {
  return formatearFechaSQL(fecha);
}
