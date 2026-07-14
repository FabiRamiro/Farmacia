/*
  Controlador Expedientes - Gestion de expedientes clinicos
  Solo accesible para medicos, permite ver, editar y cerrar consultas
*/

// Variables globales
let expedienteActual = null;
let serviciosDisponibles = [];
let modalAgregarServicio = null;

// Cuando carga la pagina verificamos sesion e inicializamos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarExpedientes();
});

// Verifica sesion y que el usuario sea medico
function verificarSesion() {
  const sesionActiva = sessionStorage.getItem("sesionActiva");
  const rol = sessionStorage.getItem("rol");

  if (!sesionActiva) {
    window.location.href = "../index.html";
    return;
  }

  // Solo medicos pueden acceder a expedientes
  if (rol !== "Medico") {
    Swal.fire({
      icon: "error",
      title: "Acceso Denegado",
      text: "Solo los medicos pueden acceder a expedientes clinicos",
    }).then(() => {
      window.location.href = "dashboard.php";
    });
    return;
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

// Inicializa la vista, eventos y carga datos
function inicializarExpedientes() {
  // Animacion de entrada
  anime({
    targets: ".tarjeta",
    translateY: [30, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutExpo",
  });

  // Inicializamos modal de servicios
  modalAgregarServicio = new bootstrap.Modal(
    document.getElementById("modalAgregarServicio")
  );

  // Registramos todos los event listeners
  document
    .getElementById("btnFiltros")
    .addEventListener("click", toggleFiltros);
  document
    .getElementById("btnAplicarFiltros")
    .addEventListener("click", cargarExpedientes);
  document
    .getElementById("btnVolverLista")
    .addEventListener("click", mostrarListaExpedientes);
  document
    .getElementById("btnVolverDesdeVoucher")
    .addEventListener("click", mostrarListaExpedientes);
  document
    .getElementById("formularioExpediente")
    .addEventListener("submit", guardarExpediente);
  document
    .getElementById("btnAgregarServicio")
    .addEventListener("click", mostrarModalServicio);
  document
    .getElementById("btnConfirmarServicio")
    .addEventListener("click", agregarServicio);
  document
    .getElementById("btnCerrarConsulta")
    .addEventListener("click", cerrarConsulta);
  document
    .getElementById("btnEliminarExpediente")
    .addEventListener("click", eliminarExpediente);
  document
    .getElementById("btnImprimirVoucher")
    .addEventListener("click", imprimirVoucher);

  // Cargamos datos iniciales
  cargarExpedientes();
  cargarServicios();

  // Verificamos si hay un ID de expediente en la URL para abrirlo directo
  const urlParams = new URLSearchParams(window.location.search);
  const idExpediente = urlParams.get("idExpediente");
  if (idExpediente) {
    verExpediente(parseInt(idExpediente));
  }
}

// Muestra u oculta la seccion de filtros
function toggleFiltros() {
  const seccion = document.getElementById("seccionFiltros");
  if (seccion.style.display === "none") {
    seccion.style.display = "block";
  } else {
    seccion.style.display = "none";
  }
}

// Obtiene la lista de expedientes del servidor con filtros
async function cargarExpedientes() {
  const tablaBody = document.getElementById("tablaExpedientes");
  tablaBody.innerHTML =
    '<tr><td colspan="6" class="text-center"><i class="fas fa-spinner fa-spin me-2"></i>Cargando...</td></tr>';

  try {
    // Construimos parametros de filtro
    const params = new URLSearchParams();
    const idMedico = sessionStorage.getItem("idMedico");
    if (idMedico) {
      params.append("idMedico", idMedico);
    }

    // Agregamos filtros si estan seleccionados
    const estado = document.getElementById("filtroEstado").value;
    if (estado) params.append("estado", estado);

    const fechaInicio = document.getElementById("filtroFechaInicio").value;
    if (fechaInicio) params.append("fechaInicio", fechaInicio);

    const fechaFin = document.getElementById("filtroFechaFin").value;
    if (fechaFin) params.append("fechaFin", fechaFin);

    const response = await fetch(
      `../php/expedientes/obtener_expedientes.php?${params.toString()}`
    );
    const data = await response.json();

    if (data.success) {
      if (data.expedientes.length === 0) {
        tablaBody.innerHTML =
          '<tr><td colspan="6" class="text-center">No se encontraron expedientes</td></tr>';
        return;
      }

      tablaBody.innerHTML = "";
      data.expedientes.forEach((exp) => {
        const tr = document.createElement("tr");

        const estadoClass =
          exp.estadoExpediente === "Abierto"
            ? "estado-abierto"
            : exp.estadoExpediente === "En Proceso"
            ? "estado-en-proceso"
            : "estado-cerrado";

        tr.innerHTML = `
          <td>${formatearFecha(exp.fechaConsulta)}</td>
          <td>${exp.nombrePaciente} <small class="text-muted">(${
          exp.edadPaciente
        } anos)</small></td>
          <td>${exp.nombreMedico}</td>
          <td>${
            exp.diagnostico || '<span class="text-muted">Sin diagnostico</span>'
          }</td>
          <td><span class="estado-badge ${estadoClass}">${
          exp.estadoExpediente
        }</span></td>
          <td>
            <button class="btn btn-sm btn-primary" onclick="verExpediente(${
              exp.idExpediente
            })">
              <i class="fas fa-eye"></i>
            </button>
            ${
              exp.estadoExpediente !== "Cerrado"
                ? `<button class="btn btn-sm btn-danger" onclick="confirmarEliminarExpediente(${exp.idExpediente})">
                     <i class="fas fa-trash"></i>
                   </button>`
                : ""
            }
          </td>
        `;

        tablaBody.appendChild(tr);
      });
    } else {
      throw new Error(data.mensaje || "Error al cargar expedientes");
    }
  } catch (error) {
    console.error("Error:", error);
    tablaBody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${error.message}</td></tr>`;
    mostrarError(error.message);
  }
}

// Carga y muestra el detalle de un expediente
async function verExpediente(idExpediente) {
  mostrarCargando("Cargando expediente...");

  try {
    const response = await fetch(
      `../php/expedientes/obtener_expediente.php?idExpediente=${idExpediente}`
    );
    const data = await response.json();

    if (data.success) {
      // Guardamos en variable global y mostramos
      expedienteActual = data.expediente;
      mostrarDetalleExpediente();
    } else {
      throw new Error(data.mensaje || "Error al cargar expediente");
    }
  } catch (error) {
    console.error("Error:", error);
    mostrarError(error.message);
  } finally {
    cerrarCargando();
  }
}

// Muestra la vista de detalle del expediente
function mostrarDetalleExpediente() {
  // Cambiamos de vista
  document.getElementById("vistaListaExpedientes").style.display = "none";
  document.getElementById("vistaDetalleExpediente").style.display = "block";

  // Llenamos informacion del paciente
  document.getElementById("nombrePaciente").textContent =
    expedienteActual.paciente.nombre;
  document.getElementById("edadPaciente").textContent =
    expedienteActual.paciente.edad + " anos";
  document.getElementById("sexoPaciente").textContent =
    expedienteActual.paciente.sexo === "M" ? "Masculino" : "Femenino";
  document.getElementById("curpPaciente").textContent =
    expedienteActual.paciente.curp || "-";
  document.getElementById("alergiasPaciente").textContent =
    expedienteActual.paciente.alergias || "Ninguna";
  document.getElementById("antecedentesPaciente").textContent =
    expedienteActual.paciente.antecedentes || "Ninguno";

  // Llenamos formulario con datos del expediente
  document.getElementById("idExpediente").value = expedienteActual.idExpediente;
  document.getElementById("sintomas").value = expedienteActual.sintomas || "";
  document.getElementById("diagnostico").value =
    expedienteActual.diagnostico || "";
  document.getElementById("tratamiento").value =
    expedienteActual.tratamiento || "";
  document.getElementById("recetaMedica").value =
    expedienteActual.recetaMedica || "";
  document.getElementById("notasAdicionales").value =
    expedienteActual.notasAdicionales || "";
  document.getElementById("proximaCita").value = expedienteActual.proximaCita
    ? formatearFechaInput(expedienteActual.proximaCita)
    : "";

  // Si esta cerrado deshabilitamos edicion
  const esCerrado = expedienteActual.estadoExpediente === "Cerrado";
  document
    .querySelectorAll(
      "#formularioExpediente input, #formularioExpediente textarea"
    )
    .forEach((el) => {
      el.disabled = esCerrado;
    });
  document.getElementById("btnGuardarExpediente").style.display = esCerrado
    ? "none"
    : "block";
  document.getElementById("accionesExpediente").style.display = esCerrado
    ? "none"
    : "block";
  document.getElementById("btnAgregarServicio").style.display = esCerrado
    ? "none"
    : "inline-block";

  // Cargamos servicios del expediente
  cargarServiciosExpediente();

  // Mostramos totales
  document.getElementById("tarifaConsulta").textContent =
    expedienteActual.totales.tarifaConsulta.toFixed(2);
  actualizarTotales();

  // Animacion
  anime({
    targets: "#vistaDetalleExpediente .tarjeta",
    translateX: [100, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Muestra los servicios agregados al expediente
function cargarServiciosExpediente() {
  const lista = document.getElementById("listaServicios");

  // Mensaje si no hay servicios
  if (!expedienteActual.servicios || expedienteActual.servicios.length === 0) {
    lista.innerHTML = '<p class="text-muted">No hay servicios agregados</p>';
    return;
  }

  // Generamos HTML para cada servicio
  lista.innerHTML = "";
  expedienteActual.servicios.forEach((servicio) => {
    const div = document.createElement("div");
    div.className = "servicio-item";
    // Solo mostramos boton eliminar si no esta cerrado
    div.innerHTML = `
      <div>
        <strong>${servicio.descripcionServicio}</strong>
        <br />
        <small>Cantidad: ${
          servicio.cantidad
        } x $${servicio.precioUnitario.toFixed(2)}</small>
        ${
          servicio.observaciones
            ? `<br /><small class="text-muted">${servicio.observaciones}</small>`
            : ""
        }
      </div>
      <div class="d-flex align-items-center gap-2">
        <strong>$${servicio.subtotal.toFixed(2)}</strong>
        ${
          expedienteActual.estadoExpediente !== "Cerrado"
            ? `<button class="btn btn-sm btn-danger" onclick="eliminarServicioExpediente(${servicio.idExpedienteServicio})">
                 <i class="fas fa-trash"></i>
               </button>`
            : ""
        }
      </div>
    `;
    lista.appendChild(div);
  });
}

// Calcula y muestra los totales del expediente
function actualizarTotales() {
  // Sumamos todos los servicios
  let totalServicios = 0;
  if (expedienteActual.servicios) {
    totalServicios = expedienteActual.servicios.reduce(
      (sum, s) => sum + s.subtotal,
      0
    );
  }

  // Sumamos tarifa de consulta
  const tarifaConsulta = expedienteActual.totales.tarifaConsulta;
  const totalGeneral = totalServicios + tarifaConsulta;

  // Actualizamos en pantalla
  document.getElementById("totalServicios").textContent =
    totalServicios.toFixed(2);
  document.getElementById("totalGeneral").textContent = totalGeneral.toFixed(2);

  // Actualizamos en el objeto
  expedienteActual.totales.totalServicios = totalServicios;
  expedienteActual.totales.totalGeneral = totalGeneral;
}

// Guarda los cambios del expediente
async function guardarExpediente(e) {
  e.preventDefault();

  // Validamos campos requeridos antes de enviar
  const sintomas = document.getElementById("sintomas").value.trim();
  const diagnostico = document.getElementById("diagnostico").value.trim();
  const tratamiento = document.getElementById("tratamiento").value.trim();
  const recetaMedica = document.getElementById("recetaMedica").value.trim();

  // Construimos lista de campos faltantes
  const camposFaltantes = [];
  if (!sintomas) camposFaltantes.push("Síntomas");
  if (!diagnostico) camposFaltantes.push("Diagnóstico");
  if (!tratamiento) camposFaltantes.push("Tratamiento");
  if (!recetaMedica) camposFaltantes.push("Receta Médica");

  // Si faltan campos mostramos error y no continuamos
  if (camposFaltantes.length > 0) {
    await Swal.fire({
      icon: "error",
      title: "Datos incompletos",
      html:
        "Por favor, complete los siguientes campos requeridos:<br><br>" +
        camposFaltantes
          .map((campo) => `• <strong>${campo}</strong>`)
          .join("<br>"),
      confirmButtonColor: "#00a0e3",
      confirmButtonText: "Entendido",
      allowOutsideClick: false,
      allowEscapeKey: false,
    });

    // Resaltamos campos vacios
    if (!sintomas)
      document.getElementById("sintomas").classList.add("is-invalid");
    if (!diagnostico)
      document.getElementById("diagnostico").classList.add("is-invalid");
    if (!tratamiento)
      document.getElementById("tratamiento").classList.add("is-invalid");
    if (!recetaMedica)
      document.getElementById("recetaMedica").classList.add("is-invalid");

    return;
  }

  // Remover clases de invalidez si los campos están completos
  document.getElementById("sintomas").classList.remove("is-invalid");
  document.getElementById("diagnostico").classList.remove("is-invalid");
  document.getElementById("tratamiento").classList.remove("is-invalid");
  document.getElementById("recetaMedica").classList.remove("is-invalid");

  const idExpediente = document.getElementById("idExpediente").value;
  const formData = new FormData();
  formData.append("idExpediente", idExpediente);
  formData.append("sintomas", document.getElementById("sintomas").value);
  formData.append("diagnostico", diagnostico);
  formData.append("tratamiento", tratamiento);
  formData.append(
    "recetaMedica",
    document.getElementById("recetaMedica").value
  );
  formData.append(
    "notasAdicionales",
    document.getElementById("notasAdicionales").value
  );
  formData.append("proximaCita", document.getElementById("proximaCita").value);

  mostrarCargando("Guardando cambios...");

  try {
    const response = await fetch(
      "../php/expedientes/actualizar_expediente.php",
      {
        method: "POST",
        body: formData,
      }
    );

    const data = await response.json();

    if (data.success) {
      mostrarExito("Expediente actualizado correctamente");
      // Recargar datos
      verExpediente(idExpediente);
    } else {
      throw new Error(data.mensaje || "Error al guardar expediente");
    }
  } catch (error) {
    console.error("Error:", error);
    mostrarError(error.message);
  } finally {
    cerrarCargando();
  }
}

// Obtiene la lista de servicios disponibles
async function cargarServicios() {
  try {
    const response = await fetch("../php/servicios/obtener_servicios.php");
    const data = await response.json();

    if (data.success) {
      serviciosDisponibles = data.servicios;
    }
  } catch (error) {
    console.error("Error al cargar servicios:", error);
  }
}

// Abre el modal para seleccionar un servicio
function mostrarModalServicio() {
  // Llenamos select con servicios disponibles
  const select = document.getElementById("servicioSeleccionado");
  select.innerHTML = '<option value="">Seleccione un servicio...</option>';

  serviciosDisponibles.forEach((servicio) => {
    const option = document.createElement("option");
    option.value = servicio.idServicio;
    option.textContent = `${
      servicio.nombreServicio
    } - $${servicio.precio.toFixed(2)}`;
    option.dataset.precio = servicio.precio;
    select.appendChild(option);
  });

  // Reseteamos campos
  document.getElementById("cantidadServicio").value = 1;
  document.getElementById("observacionesServicio").value = "";

  modalAgregarServicio.show();
}

// Agrega el servicio seleccionado al expediente
async function agregarServicio() {
  const idServicio = document.getElementById("servicioSeleccionado").value;
  const cantidad = document.getElementById("cantidadServicio").value;
  const observaciones = document.getElementById("observacionesServicio").value;

  // Validamos que se selecciono un servicio
  if (!idServicio) {
    mostrarError("Debe seleccionar un servicio");
    return;
  }

  // Preparamos datos para enviar
  const formData = new FormData();
  formData.append("idExpediente", expedienteActual.idExpediente);
  formData.append("idServicio", idServicio);
  formData.append("cantidad", cantidad);
  formData.append("observaciones", observaciones);

  mostrarCargando("Agregando servicio...");

  try {
    const response = await fetch(
      "../php/expedientes/agregar_servicio_expediente.php",
      {
        method: "POST",
        body: formData,
      }
    );

    const data = await response.json();

    if (data.success) {
      modalAgregarServicio.hide();
      mostrarExito("Servicio agregado correctamente");
      // Recargar expediente
      verExpediente(expedienteActual.idExpediente);
    } else {
      throw new Error(data.mensaje || "Error al agregar servicio");
    }
  } catch (error) {
    console.error("Error:", error);
    mostrarError(error.message);
  } finally {
    cerrarCargando();
  }
}

// Elimina un servicio del expediente previa confirmacion
async function eliminarServicioExpediente(idExpedienteServicio) {
  const result = await confirmarAccion(
    "¿Eliminar servicio?",
    "¿Esta seguro de eliminar este servicio del expediente?"
  );

  if (result.isConfirmed) {
    const formData = new FormData();
    formData.append("idExpedienteServicio", idExpedienteServicio);

    mostrarCargando("Eliminando servicio...");

    try {
      const response = await fetch(
        "../php/expedientes/eliminar_servicio_expediente.php",
        {
          method: "POST",
          body: formData,
        }
      );

      const data = await response.json();

      if (data.success) {
        mostrarExito("Servicio eliminado correctamente");
        verExpediente(expedienteActual.idExpediente);
      } else {
        throw new Error(data.mensaje || "Error al eliminar servicio");
      }
    } catch (error) {
      console.error("Error:", error);
      mostrarError(error.message);
    } finally {
      cerrarCargando();
    }
  }
}

// Cierra la consulta generando un voucher de pago
async function cerrarConsulta() {
  // Validamos campos requeridos antes de cerrar
  const sintomas = document.getElementById("sintomas").value.trim();
  const diagnostico = document.getElementById("diagnostico").value.trim();
  const tratamiento = document.getElementById("tratamiento").value.trim();
  const recetaMedica = document.getElementById("recetaMedica").value.trim();

  // Construimos lista de campos faltantes
  const camposFaltantes = [];
  if (!sintomas) camposFaltantes.push("Síntomas");
  if (!diagnostico) camposFaltantes.push("Diagnóstico");
  if (!tratamiento) camposFaltantes.push("Tratamiento");
  if (!recetaMedica) camposFaltantes.push("Receta Médica");

  // Si faltan campos mostramos error y no continuamos
  if (camposFaltantes.length > 0) {
    await Swal.fire({
      icon: "error",
      title: "Datos incompletos",
      html:
        "No se puede cerrar la consulta sin completar los siguientes campos requeridos:<br><br>" +
        camposFaltantes
          .map((campo) => `• <strong>${campo}</strong>`)
          .join("<br>"),
      confirmButtonColor: "#00a0e3",
      confirmButtonText: "Entendido",
      allowOutsideClick: false,
      allowEscapeKey: false,
    });

    // Resaltamos campos vacios
    if (!sintomas) {
      document.getElementById("sintomas").classList.add("is-invalid");
      document.getElementById("sintomas").focus();
    }
    if (!diagnostico)
      document.getElementById("diagnostico").classList.add("is-invalid");
    if (!tratamiento)
      document.getElementById("tratamiento").classList.add("is-invalid");
    if (!recetaMedica)
      document.getElementById("recetaMedica").classList.add("is-invalid");

    return;
  }

  // Remover clases de invalidez si los campos están completos
  document.getElementById("sintomas").classList.remove("is-invalid");
  document.getElementById("diagnostico").classList.remove("is-invalid");
  document.getElementById("tratamiento").classList.remove("is-invalid");
  document.getElementById("recetaMedica").classList.remove("is-invalid");

  // Ahora sí, mostrar el modal de confirmación
  const result = await Swal.fire({
    title: "¿Cerrar consulta?",
    html: "Se generara un voucher de pago con el total de la consulta.<br><strong>Esta accion no se puede deshacer.</strong>",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#00a0e3",
    cancelButtonColor: "#d33",
    confirmButtonText: "Si, cerrar consulta",
    cancelButtonText: "Cancelar",
  });

  if (result.isConfirmed) {
    mostrarCargando("Guardando cambios y cerrando consulta...");

    try {
      // PRIMERO: Guardar los cambios del expediente
      const idExpediente = document.getElementById("idExpediente").value;
      const formData = new FormData();
      formData.append("idExpediente", idExpediente);
      formData.append("sintomas", document.getElementById("sintomas").value);
      formData.append("diagnostico", diagnostico);
      formData.append("tratamiento", tratamiento);
      formData.append(
        "recetaMedica",
        document.getElementById("recetaMedica").value
      );
      formData.append(
        "notasAdicionales",
        document.getElementById("notasAdicionales").value
      );
      formData.append(
        "proximaCita",
        document.getElementById("proximaCita").value
      );

      const responseGuardar = await fetch(
        "../php/expedientes/actualizar_expediente.php",
        {
          method: "POST",
          body: formData,
        }
      );

      const dataGuardar = await responseGuardar.json();

      if (!dataGuardar.success) {
        throw new Error(dataGuardar.mensaje || "Error al guardar expediente");
      }

      // SEGUNDO: Cerrar la consulta
      const formDataCerrar = new FormData();
      formDataCerrar.append("idExpediente", idExpediente);

      const response = await fetch("../php/expedientes/cerrar_consulta.php", {
        method: "POST",
        body: formDataCerrar,
      });

      const data = await response.json();

      if (data.success) {
        cerrarCargando();
        mostrarExito("Consulta cerrada correctamente. Voucher generado.");
        mostrarVoucher(data.voucher);
      } else {
        throw new Error(data.mensaje || "Error al cerrar consulta");
      }
    } catch (error) {
      console.error("Error:", error);
      cerrarCargando();
      mostrarError(error.message);
    }
  }
}

// Muestra la vista del voucher generado
function mostrarVoucher(voucher) {
  // Cambiamos de vista
  document.getElementById("vistaDetalleExpediente").style.display = "none";
  document.getElementById("vistaVoucher").style.display = "block";

  // Llenamos datos del voucher
  document.getElementById("voucherFolio").textContent = voucher.folio;
  document.getElementById("voucherFecha").textContent = formatearFecha(
    voucher.fecha
  );
  document.getElementById("voucherPaciente").textContent = voucher.paciente;
  document.getElementById("voucherMedico").textContent = voucher.medico;
  document.getElementById("voucherDiagnostico").textContent =
    voucher.diagnostico;
  document.getElementById("voucherTratamiento").textContent =
    voucher.tratamiento;

  // Llenamos tabla de servicios (primero la consulta)
  const tbody = document.getElementById("voucherServicios");
  tbody.innerHTML = `
    <tr>
      <td>Consulta Medica</td>
      <td style="text-align: center">1</td>
      <td style="text-align: right">$${voucher.tarifaConsulta.toFixed(2)}</td>
      <td style="text-align: right">$${voucher.tarifaConsulta.toFixed(2)}</td>
    </tr>
  `;

  // Agregamos los demas servicios
  voucher.servicios.forEach((servicio) => {
    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${servicio.descripcion}</td>
      <td style="text-align: center">${servicio.cantidad}</td>
      <td style="text-align: right">$${servicio.precioUnitario.toFixed(2)}</td>
      <td style="text-align: right">$${servicio.subtotal.toFixed(2)}</td>
    `;
    tbody.appendChild(tr);
  });

  document.getElementById("voucherTotal").textContent =
    voucher.totalGeneral.toFixed(2);

  // Animacion de entrada
  anime({
    targets: ".voucher-container",
    scale: [0.9, 1],
    opacity: [0, 1],
    duration: 500,
    easing: "easeOutExpo",
  });
}

// Imprime el voucher usando la funcion del navegador
function imprimirVoucher() {
  window.print();
}

// Confirma y elimina un expediente
async function confirmarEliminarExpediente(idExpediente) {
  const result = await confirmarAccion(
    "¿Eliminar expediente?",
    "Esta accion no se puede deshacer. Solo se pueden eliminar expedientes que no esten cerrados."
  );

  if (result.isConfirmed) {
    const formData = new FormData();
    formData.append("idExpediente", idExpediente);

    mostrarCargando("Eliminando expediente...");

    try {
      const response = await fetch(
        "../php/expedientes/eliminar_expediente.php",
        {
          method: "POST",
          body: formData,
        }
      );

      const data = await response.json();

      if (data.success) {
        mostrarExito("Expediente eliminado correctamente");
        cargarExpedientes();
      } else {
        throw new Error(data.mensaje || "Error al eliminar expediente");
      }
    } catch (error) {
      console.error("Error:", error);
      mostrarError(error.message);
    } finally {
      cerrarCargando();
    }
  }
}

// Elimina el expediente actual desde la vista de detalle
async function eliminarExpediente() {
  await confirmarEliminarExpediente(expedienteActual.idExpediente);
  mostrarListaExpedientes();
}

// Vuelve a la lista de expedientes
function mostrarListaExpedientes() {
  document.getElementById("vistaDetalleExpediente").style.display = "none";
  document.getElementById("vistaVoucher").style.display = "none";
  document.getElementById("vistaListaExpedientes").style.display = "block";
  expedienteActual = null;
  cargarExpedientes();
}

// Formatea una fecha para mostrar
function formatearFecha(fecha) {
  if (!fecha) return "-";
  const d = new Date(fecha);
  const opciones = {
    year: "numeric",
    month: "long",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  };
  return d.toLocaleString("es-MX", opciones);
}

// Formatea una fecha para input datetime-local
function formatearFechaInput(fecha) {
  if (!fecha) return "";
  const d = new Date(fecha);
  const year = d.getFullYear();
  const month = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  const hours = String(d.getHours()).padStart(2, "0");
  const minutes = String(d.getMinutes()).padStart(2, "0");
  return `${year}-${month}-${day}T${hours}:${minutes}`;
}
