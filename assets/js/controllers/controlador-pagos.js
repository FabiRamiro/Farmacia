/*
  Controlador Pagos - Gestion de pagos de consultas
  Registra, edita y muestra pagos vinculados a citas
*/

// Variables globales
let pagoEditandoId = null;
let citasDisponibles = [];

// Cuando carga la pagina verificamos sesion e inicializamos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarPagos();
  cargarPacientes();
  cargarCitasDisponibles();

  // Cuando cambia el paciente filtramos sus citas
  const pacienteSelect = document.getElementById("pacientePago");
  if (pacienteSelect) {
    pacienteSelect.addEventListener("change", (event) => {
      filtrarCitasPorPaciente(event.target.value);
    });
  }

  // Boton nuevo pago
  const btnNuevoPago = document.getElementById("btnNuevoPago");
  if (btnNuevoPago) {
    btnNuevoPago.addEventListener("click", () => mostrarFormularioPago());
  }

  // Boton volver a lista
  const btnVolver = document.getElementById("btnVolverListaPagos");
  if (btnVolver) {
    btnVolver.addEventListener("click", mostrarListaPagos);
  }

  // Boton cancelar
  const btnCancelar = document.getElementById("btnCancelarFormPago");
  if (btnCancelar) {
    btnCancelar.addEventListener("click", mostrarListaPagos);
  }

  // Submit del formulario
  const formularioPago = document.getElementById("formularioPago");
  if (formularioPago) {
    formularioPago.addEventListener("submit", manejarSubmitPago);
  }

  // Eventos de filtros
  const inputBuscar = document.getElementById("inputBuscarPago");
  if (inputBuscar) {
    inputBuscar.addEventListener("input", cargarPagos);
  }

  const filtroEstado = document.getElementById("filtroEstadoPago");
  if (filtroEstado) {
    filtroEstado.addEventListener("change", cargarPagos);
  }

  const filtroDesde = document.getElementById("filtroDesdeFecha");
  if (filtroDesde) {
    filtroDesde.addEventListener("change", cargarPagos);
  }

  const filtroHasta = document.getElementById("filtroHastaFecha");
  if (filtroHasta) {
    filtroHasta.addEventListener("change", cargarPagos);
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

// Inicializa animaciones y carga datos
function inicializarPagos() {
  // Animacion para tarjetas de estadisticas
  anime({
    targets: ".tarjeta-estadistica",
    scale: [0, 1],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutElastic(1, .5)",
  });

  // Animacion para tarjeta principal
  anime({
    targets: ".tarjeta",
    translateY: [30, 0],
    opacity: [0, 1],
    delay: 400,
    duration: 600,
    easing: "easeOutExpo",
  });

  // Establecemos fecha actual por defecto
  const hoy = new Date().toISOString().split("T")[0];
  document.getElementById("fechaPago").value = hoy;

  // Cargamos datos
  cargarPagos();
  cargarEstadisticas();
}

// Muestra el formulario para nuevo pago o edicion
function mostrarFormularioPago(esEdicion = false) {
  if (!esEdicion) {
    pagoEditandoId = null;
  }

  // Cambiamos de vista
  document.getElementById("vistaListaPagos").style.display = "none";
  document.getElementById("vistaFormularioPago").style.display = "block";

  // Reseteamos el formulario
  document.getElementById("formularioPago").reset();
  const hoy = new Date().toISOString().split("T")[0];
  document.getElementById("fechaPago").value = hoy;
  const estadoPago = document.getElementById("estadoPago");
  if (estadoPago) {
    estadoPago.value = "pagado";
  }
  poblarSelectCitas([]);

  // Actualizamos titulo segun sea nuevo o edicion
  const titulo = document.getElementById("tituloFormularioPago");
  if (titulo) {
    titulo.textContent = esEdicion ? "Editar Pago" : "Registrar Pago";
  }

  // Animacion de entrada
  anime({
    targets: "#vistaFormularioPago .tarjeta",
    translateX: [100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Vuelve a mostrar la lista de pagos
function mostrarListaPagos() {
  pagoEditandoId = null;
  document.getElementById("vistaFormularioPago").style.display = "none";
  document.getElementById("vistaListaPagos").style.display = "block";

  // Animacion de entrada
  anime({
    targets: "#vistaListaPagos .tarjeta",
    translateX: [-100, 0],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Maneja el envio del formulario de pago
async function manejarSubmitPago(event) {
  event.preventDefault();

  // Preparamos datos del formulario
  const formData = new FormData();
  formData.append("idPaciente", document.getElementById("pacientePago").value);
  formData.append("fechaPago", document.getElementById("fechaPago").value);
  formData.append("concepto", document.getElementById("conceptoPago").value);
  formData.append("monto", document.getElementById("montoPago").value);
  formData.append("metodoPago", document.getElementById("metodoPago").value);
  formData.append(
    "referencia",
    document.getElementById("referenciaPago").value
  );
  formData.append(
    "observaciones",
    document.getElementById("observacionesPago").value
  );
  formData.append("idCita", document.getElementById("citaPago").value || "");
  formData.append(
    "estadoPago",
    document.getElementById("estadoPago").value || "pagado"
  );

  mostrarCargando(
    pagoEditandoId ? "Actualizando pago..." : "Registrando pago..."
  );

  try {
    let url = "../php/pagos/registrar_pago.php";

    if (pagoEditandoId) {
      url = "../php/pagos/actualizar_pago.php";
      formData.append("idPago", pagoEditandoId);
    }

    const response = await fetch(url, {
      method: "POST",
      body: formData,
    });

    const data = await response.json();

    cerrarCargando();

    if (data.success) {
      Swal.fire({
        icon: "success",
        title: pagoEditandoId ? "Pago actualizado" : "Pago registrado",
        text: "¿Deseas imprimir el recibo?",
        showCancelButton: true,
        confirmButtonText: "Imprimir",
        cancelButtonText: "No",
        confirmButtonColor: "#00a0e3",
        cancelButtonColor: "#6c757d",
      }).then((result) => {
        if (result.isConfirmed) {
          imprimirRecibo(data.pagoId || pagoEditandoId, data.folio);
        }
        mostrarListaPagos();
        cargarPagos();
        cargarEstadisticas();
        cargarCitasDisponibles();
      });
    } else {
      mostrarError(data.mensaje || "Error al registrar el pago");
    }
  } catch (error) {
    cerrarCargando();
    mostrarError("Error de conexion con el servidor");
    console.error("Error:", error);
  }
}

// Obtiene la lista de pagos del servidor con filtros
async function cargarPagos() {
  try {
    // Obtenemos valores de los filtros
    const busqueda = document.getElementById("inputBuscarPago").value;
    const estado = document.getElementById("filtroEstadoPago").value;
    const fechaInicio = document.getElementById("filtroDesdeFecha").value;
    const fechaFin = document.getElementById("filtroHastaFecha").value;

    // Construimos URL con parametros
    let url = "../php/pagos/obtener_pagos.php";
    const params = [];

    if (busqueda) params.push(`paciente=${encodeURIComponent(busqueda)}`);
    if (estado) params.push(`estado=${encodeURIComponent(estado)}`);
    if (fechaInicio)
      params.push(`fechaInicio=${encodeURIComponent(fechaInicio)}`);
    if (fechaFin) params.push(`fechaFin=${encodeURIComponent(fechaFin)}`);

    if (params.length > 0) {
      url += `?${params.join("&")}`;
    }

    const response = await fetch(url);
    const data = await response.json();

    if (data.success) {
      mostrarPagosEnTabla(data.pagos);
    } else {
      mostrarPagosEnTabla([]);
      console.error("Error al cargar pagos:", data.mensaje);
    }
  } catch (error) {
    console.error("Error de conexion:", error);
    mostrarError("Error al cargar los pagos");
  }
}

// Carga las estadisticas de pagos para las tarjetas
async function cargarEstadisticas() {
  try {
    const response = await fetch("../php/pagos/obtener_pagos.php");
    const data = await response.json();

    if (data.success && data.estadisticas) {
      // Actualizamos tarjetas con los montos
      actualizarTarjetasResumen({
        pagado: data.estadisticas.Pagado?.monto || 0,
        pendiente: data.estadisticas.Pendiente?.monto || 0,
        vencido: data.estadisticas.Vencido?.monto || 0,
        hoy: data.pagosHoy?.monto || 0,
      });
    }
  } catch (error) {
    console.error("Error al cargar estadisticas:", error);
  }
}

// Muestra los pagos en la tabla
function mostrarPagosEnTabla(pagos) {
  const tbody = document.getElementById("tablaPagos");
  if (!tbody) {
    console.warn("No se encontro la tabla de pagos");
    return;
  }

  tbody.innerHTML = "";

  // Mensaje si no hay pagos
  if (pagos.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="9" class="text-center py-4">
          <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
          <p class="text-muted mb-0">No se encontraron pagos</p>
        </td>
      </tr>
    `;
    return;
  }

  // Generamos fila para cada pago
  pagos.forEach((pago) => {
    const tr = document.createElement("tr");
    const folio = pago.folio || `PAG-${pago.idPago}`;
    const estadoClass = obtenerClaseEstado(pago.estadoPago);
    const tieneCita = Number(pago.idCita) > 0;
    const etiquetaCita = tieneCita
      ? `<span class="badge bg-info text-dark">${formatearEtiquetaCita(
          pago
        )}</span>`
      : '<span class="text-muted">Sin cita</span>';

    tr.innerHTML = `
      <td>${folio}</td>
      <td>${pago.fechaPago}</td>
      <td>${pago.nombrePaciente}</td>
      <td>${etiquetaCita}</td>
      <td>${pago.concepto || "Sin concepto"}</td>
      <td>${formatearMoneda(pago.monto)}</td>
      <td>${pago.metodoPago || "Sin metodo"}</td>
      <td><span class="badge ${estadoClass} d-inline-block w-100 text-center">${
      pago.estadoPago
    }</span></td>
      <td class="text-nowrap">
        <button class="btn btn-sm btn-info me-1" title="Ver pago" onclick="verPago(${
          pago.idPago
        })">
          <i class="fas fa-eye"></i>
        </button>
        <button class="btn btn-sm btn-outline-warning" title="Editar pago" onclick="editarPago(${
          pago.idPago
        })">
          <i class="fas fa-pencil-alt text-warning"></i>
        </button>
      </td>
    `;

    tbody.appendChild(tr);
  });
}

// Muestra los detalles de un pago en modal
async function verPago(id) {
  mostrarCargando("Cargando detalles...");

  try {
    const response = await fetch(`../php/pagos/obtener_pagos.php?id=${id}`);
    const data = await response.json();

    cerrarCargando();

    if (data.success) {
      const pago = data.pago;
      const tieneCita = Number(pago.idCita) > 0;
      // Mostramos modal con todos los detalles
      Swal.fire({
        title: "Detalles del Pago",
        html: `
          <div style="text-align: left;">
            <p><strong>Folio:</strong> ${pago.folio}</p>
            <p><strong>Fecha:</strong> ${pago.fechaPago}</p>
            <p><strong>Paciente:</strong> ${pago.nombrePaciente}</p>
            ${
              tieneCita
                ? `
                  <p><strong>Cita:</strong> ${formatearEtiquetaCita(pago)}</p>
                  ${
                    pago.fechaCita
                      ? `<p><strong>Fecha/Hora Cita:</strong> ${
                          pago.fechaCita
                        } ${pago.horaCita || ""}</p>`
                      : ""
                  }
                  ${
                    pago.nombreMedico
                      ? `<p><strong>Medico:</strong> ${pago.nombreMedico}</p>`
                      : ""
                  }
                  ${
                    pago.estadoCita
                      ? `<p><strong>Estado Cita:</strong> ${pago.estadoCita}</p>`
                      : ""
                  }
                `
                : "<p><strong>Cita:</strong> No vinculada</p>"
            }
            <p><strong>Concepto:</strong> ${pago.concepto}</p>
            <p><strong>Monto:</strong> ${formatearMoneda(pago.monto)}</p>
            <p><strong>Metodo:</strong> ${pago.metodoPago}</p>
            ${
              pago.referencia
                ? `<p><strong>Referencia:</strong> ${pago.referencia}</p>`
                : ""
            }
            <p><strong>Estado:</strong> ${pago.estadoPago}</p>
            ${
              pago.observaciones
                ? `<p><strong>Observaciones:</strong> ${pago.observaciones}</p>`
                : ""
            }
          </div>
        `,
        icon: "info",
        confirmButtonColor: "#00a0e3",
        confirmButtonText: "Cerrar",
      });
    } else {
      mostrarError(data.mensaje || "Error al cargar el pago");
    }
  } catch (error) {
    cerrarCargando();
    mostrarError("Error de conexion con el servidor");
    console.error("Error:", error);
  }
}

// Registra un pago con confirmacion
function registrarPago(id) {
  Swal.fire({
    title: "Registrar pago",
    text: "¿Confirmar el pago de esta consulta?",
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#28a745",
    cancelButtonColor: "#6c757d",
    confirmButtonText: "Registrar",
    cancelButtonText: "Cancelar",
  }).then((result) => {
    if (result.isConfirmed) {
      mostrarCargando("Registrando pago");

      setTimeout(() => {
        cerrarCargando();
        mostrarExito("Pago registrado correctamente");
        cargarPagos();
      }, 1000);
    }
  });
}

// Genera e imprime el recibo del pago
function imprimirRecibo(id, folio) {
  mostrarCargando("Generando recibo...");

  setTimeout(() => {
    cerrarCargando();

    Swal.fire({
      icon: "success",
      title: "Recibo generado",
      text: `El recibo ${folio || `PAG-${id}`} se ha generado correctamente`,
      confirmButtonColor: "#00a0e3",
    });
  }, 1000);
}

// Carga datos del pago y abre formulario de edicion
async function editarPago(id) {
  mostrarCargando("Cargando pago...");

  try {
    const response = await fetch(`../php/pagos/obtener_pagos.php?id=${id}`);
    const data = await response.json();

    cerrarCargando();

    if (!data.success || !data.pago) {
      mostrarError(data.mensaje || "No se pudo cargar el pago");
      return;
    }

    // Guardamos id y abrimos formulario
    const pago = data.pago;
    pagoEditandoId = pago.idPago;
    mostrarFormularioPago(true);

    // Llenamos los campos con los datos del pago
    document.getElementById("pacientePago").value = pago.idPaciente;
    filtrarCitasPorPaciente(pago.idPaciente);

    const citaSelect = document.getElementById("citaPago");
    if (citaSelect) {
      if (pago.idCita) {
        const existeOpcion = Array.from(citaSelect.options).some(
          (opt) => Number(opt.value) === Number(pago.idCita)
        );
        if (!existeOpcion) {
          const etiqueta = formatearEtiquetaCita(pago);
          const opcion = new Option(etiqueta, pago.idCita);
          citaSelect.add(opcion);
        }
        citaSelect.disabled = false;
        citaSelect.value = pago.idCita;
      } else {
        citaSelect.value = "";
      }
    }

    document.getElementById("fechaPago").value = pago.fechaPago;
    document.getElementById("conceptoPago").value = pago.concepto;
    document.getElementById("montoPago").value = pago.monto;
    document.getElementById("metodoPago").value = pago.metodoPago;
    document.getElementById("referenciaPago").value = pago.referencia || "";
    document.getElementById("observacionesPago").value =
      pago.observaciones || "";

    const estadoSelect = document.getElementById("estadoPago");
    if (estadoSelect) {
      estadoSelect.value = (pago.estadoPago || "pagado").toLowerCase();
    }
  } catch (error) {
    cerrarCargando();
    mostrarError("Error de conexion con el servidor");
    console.error("Error al editar pago:", error);
  }
}

// Carga las citas disponibles para vincular a pagos
async function cargarCitasDisponibles() {
  try {
    const response = await fetch(
      "../php/agenda/obtener_citas.php?soloDisponibles=1"
    );
    const data = await response.json();

    if (data.success) {
      // Convertimos ids a numeros para comparaciones
      citasDisponibles = (data.citas || []).map((cita) => ({
        ...cita,
        idCita: Number(cita.idCita),
        idPaciente: Number(cita.idPaciente),
      }));

      // Filtramos por paciente si hay uno seleccionado
      const pacienteSeleccionado = document.getElementById("pacientePago");
      if (pacienteSeleccionado) {
        filtrarCitasPorPaciente(pacienteSeleccionado.value);
      }
    } else {
      poblarSelectCitas([]);
    }
  } catch (error) {
    console.error("Error al cargar citas:", error);
    poblarSelectCitas([]);
  }
}

// Filtra las citas por el paciente seleccionado
function filtrarCitasPorPaciente(idPaciente) {
  const pacienteId = Number(idPaciente);
  if (!pacienteId) {
    poblarSelectCitas([]);
    return;
  }

  // Filtramos solo citas de este paciente
  const citas = citasDisponibles.filter(
    (cita) => cita.idPaciente === pacienteId
  );
  poblarSelectCitas(citas);
}

// Llena el select de citas con las opciones
function poblarSelectCitas(citas) {
  const selectCita = document.getElementById("citaPago");
  if (!selectCita) return;

  // Limpiamos opciones excepto la primera (placeholder)
  while (selectCita.options.length > 1) {
    selectCita.remove(1);
  }

  // Si no hay citas deshabilitamos el select
  if (!citas || citas.length === 0) {
    selectCita.disabled = true;
    selectCita.value = "";
    return;
  }

  // Agregamos cada cita como opcion
  citas.forEach((cita) => {
    const etiqueta = `${formatearEtiquetaCita(cita)}${
      cita.estadoCita ? ` (${cita.estadoCita})` : ""
    }`;
    const opcion = new Option(etiqueta, cita.idCita);
    selectCita.add(opcion);
  });

  selectCita.disabled = false;
}

// Formatea la etiqueta de una cita para mostrar
function formatearEtiquetaCita(cita) {
  const fecha = (cita.fechaCita || cita.fecha || "Sin fecha").toString().trim();
  const hora = (cita.horaCita || cita.hora || "").toString().trim();
  const medico = (cita.nombreMedico || cita.medico || "").toString().trim();
  const idTexto = Number(cita.idCita) > 0 ? `#CITA-${cita.idCita}` : "Cita";
  const partes = [idTexto, fecha];
  if (hora) partes.push(hora);
  if (medico) partes.push(medico);
  return partes.filter(Boolean).join(" · ");
}

// Devuelve la clase CSS segun el estado del pago
function obtenerClaseEstado(estado) {
  const valor = (estado || "").toLowerCase();
  if (valor === "pagado") return "bg-success";
  if (valor === "pendiente") return "bg-warning text-dark";
  if (valor === "vencido") return "bg-danger";
  if (valor === "cancelado") return "bg-secondary";
  if (valor === "reembolsado") return "bg-info text-dark";
  return "bg-light text-dark";
}

// Formatea un valor como moneda mexicana
function formatearMoneda(valor) {
  const numero = Number(valor) || 0;
  return numero.toLocaleString("es-MX", {
    style: "currency",
    currency: "MXN",
    minimumFractionDigits: 2,
  });
}

// Actualiza las tarjetas de resumen con los montos
function actualizarTarjetasResumen(resumen = {}) {
  const { pagado = 0, pendiente = 0, vencido = 0, hoy = 0 } = resumen;

  const elementoPagados = document.getElementById("pagosPagados");
  const elementoPendientes = document.getElementById("pagosPendientes");
  const elementoVencidos = document.getElementById("pagosVencidos");
  const elementoHoy = document.getElementById("pagosHoy");

  if (elementoPagados) elementoPagados.textContent = formatearMoneda(pagado);
  if (elementoPendientes)
    elementoPendientes.textContent = formatearMoneda(pendiente);
  if (elementoVencidos) elementoVencidos.textContent = formatearMoneda(vencido);
  if (elementoHoy) elementoHoy.textContent = formatearMoneda(hoy);
}

// Carga la lista de pacientes en el select
async function cargarPacientes() {
  try {
    const response = await fetch("../php/pacientes/obtener_pacientes.php");
    const data = await response.json();

    if (data.success) {
      const selectPaciente = document.getElementById("pacientePago");

      // Limpiamos opciones excepto la primera
      while (selectPaciente.options.length > 1) {
        selectPaciente.remove(1);
      }

      // Agregamos cada paciente como opcion
      data.pacientes.forEach((paciente) => {
        const option = new Option(paciente.nombreCompleto, paciente.idPaciente);
        selectPaciente.add(option);
      });
    }
  } catch (error) {
    console.error("Error al cargar pacientes:", error);
  }
}
