/*
  Controlador Bitacoras - Visualizacion de registros de actividad
  Carga, filtra y exporta registros de acciones del sistema
*/

// Cuando carga la pagina verificamos sesion e inicializamos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarBitacoras();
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

// Inicializa animaciones y carga bitacoras de ultimos 7 dias
function inicializarBitacoras() {
  // Animaciones de entrada
  anime({
    targets: ".tarjeta",
    translateY: [30, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutExpo",
  });

  // Configuramos fechas por defecto (ultimos 7 dias)
  const hoy = new Date();
  const hace7Dias = new Date(hoy);
  hace7Dias.setDate(hace7Dias.getDate() - 7);

  document.getElementById("fechaInicioBitacora").value = hace7Dias
    .toISOString()
    .split("T")[0];
  document.getElementById("fechaFinBitacora").value = hoy
    .toISOString()
    .split("T")[0];

  cargarBitacoras();
}

// Boton para filtrar registros
document
  .getElementById("btnFiltrarBitacora")
  .addEventListener("click", function () {
    // Obtenemos valores de los filtros
    const filtros = {
      usuario: document.getElementById("filtroUsuario").value,
      accion: document.getElementById("filtroAccion").value,
      fechaInicio: document.getElementById("fechaInicioBitacora").value,
      fechaFin: document.getElementById("fechaFinBitacora").value,
    };

    cargarBitacoras(filtros);
  });

// Boton para exportar bitacoras a archivo
document
  .getElementById("btnExportarBitacora")
  .addEventListener("click", function () {
    // Obtenemos filtros actuales
    const usuario = document.getElementById("filtroUsuario").value;
    const accion = document.getElementById("filtroAccion").value;
    const fechaInicio = document.getElementById("fechaInicioBitacora").value;
    const fechaFin = document.getElementById("fechaFinBitacora").value;

    // Construimos URL con parametros
    const params = new URLSearchParams({
      usuario: usuario,
      accion: accion,
      fechaInicio: fechaInicio,
      fechaFin: fechaFin,
    });

    // Abrimos en nueva ventana para descargar
    window.open(
      `../php/bitacoras/exportar_bitacoras.php?${params.toString()}`,
      "_blank"
    );

    Swal.fire({
      icon: "success",
      title: "Exportando bitacoras",
      text: "La descarga comenzara en un momento",
      confirmButtonColor: "#00a0e3",
      timer: 2000,
      showConfirmButton: false,
    });
  });

// Obtiene registros de bitacora del servidor con filtros opcionales
function cargarBitacoras(filtros) {
  // Preparamos datos para enviar
  const datos = {
    usuario: filtros?.usuario || "",
    accion: filtros?.accion || "",
    modulo: filtros?.modulo || "",
    fechaInicio: filtros?.fechaInicio || "",
    fechaFin: filtros?.fechaFin || "",
    pagina: filtros?.pagina || 1,
  };

  // Enviamos peticion al servidor
  fetch("../php/bitacoras/obtener_bitacoras.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(datos),
  })
    .then((response) => response.json())
    .then((respuesta) => {
      if (respuesta.success) {
        mostrarBitacoras(respuesta.data, respuesta.paginacion);
      } else {
        mostrarError(respuesta.mensaje || "Error al cargar bitacoras");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      mostrarError("Error de conexion al cargar bitacoras");
    });
}

// Muestra los registros de bitacora en el contenedor
function mostrarBitacoras(bitacoras, paginacion) {
  const contenedor = document.getElementById("contenedorRegistros");
  contenedor.innerHTML = "";

  // Mensaje si no hay registros
  if (bitacoras.length === 0) {
    contenedor.innerHTML =
      '<p class="text-center text-muted p-4">No se encontraron registros</p>';
    return;
  }

  // Generamos HTML para cada registro
  bitacoras.forEach((registro) => {
    // Detectamos tipo de accion para estilos
    const tipoAccion = detectarTipoAccion(registro.accion);
    const icono = obtenerIcono(tipoAccion);
    const badgeClass = obtenerBadgeClass(tipoAccion);

    // Formateamos fecha legible
    const fecha = new Date(registro.fecha);
    const fechaFormateada =
      fecha.toLocaleDateString("es-MX") +
      " " +
      fecha.toLocaleTimeString("es-MX");

    const html = `
            <div class="registro-bitacora ${tipoAccion}">
                <div class="d-flex align-items-center gap-3">
                    <div class="icono-accion icono-${tipoAccion}">
                        <i class="${icono}"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong>${registro.usuario}</strong> - ${
      registro.accion
    }
                                <br/>
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>${fechaFormateada}
                                    <span class="ms-3">
                                        <i class="fas fa-folder me-1"></i>${
                                          registro.modulo || "Sistema"
                                        }
                                    </span>
                                </small>
                            </div>
                            <span class="badge ${badgeClass}">${
      tipoAccion.charAt(0).toUpperCase() + tipoAccion.slice(1)
    }</span>
                        </div>
                    </div>
                </div>
            </div>
        `;

    contenedor.innerHTML += html;
  });

  // Actualizar paginacion
  actualizarPaginacion(paginacion);

  // Animar registros
  anime({
    targets: ".registro-bitacora",
    translateX: [-50, 0],
    opacity: [0, 1],
    delay: anime.stagger(60),
    duration: 400,
    easing: "easeOutExpo",
  });
}

// Detecta el tipo de accion segun el texto
function detectarTipoAccion(accion) {
  accion = accion.toLowerCase();
  if (accion.includes("crear") || accion.includes("registro")) return "crear";
  if (
    accion.includes("editar") ||
    accion.includes("actualizar") ||
    accion.includes("modificar")
  )
    return "editar";
  if (accion.includes("eliminar") || accion.includes("borrar"))
    return "eliminar";
  if (
    accion.includes("login") ||
    accion.includes("logout") ||
    accion.includes("sesion")
  )
    return "login";
  return "login";
}

// Devuelve icono segun tipo de accion
function obtenerIcono(tipo) {
  const iconos = {
    crear: "fas fa-plus",
    editar: "fas fa-edit",
    eliminar: "fas fa-trash",
    login: "fas fa-sign-in-alt",
  };
  return iconos[tipo] || "fas fa-info-circle";
}

// Devuelve clase de badge segun tipo de accion
function obtenerBadgeClass(tipo) {
  const badges = {
    crear: "bg-success",
    editar: "bg-warning",
    eliminar: "bg-danger",
    login: "bg-primary",
  };
  return badges[tipo] || "bg-secondary";
}

// Actualiza la barra de paginacion
function actualizarPaginacion(paginacion) {
  // Actualizamos texto informativo
  const infoDiv = document.querySelector(
    ".d-flex.justify-content-between.align-items-center.mt-4 div"
  );
  if (infoDiv) {
    const inicio =
      (paginacion.paginaActual - 1) * paginacion.registrosPorPagina + 1;
    const fin = Math.min(
      inicio + paginacion.registrosPorPagina - 1,
      paginacion.totalRegistros
    );
    infoDiv.textContent = `Mostrando ${inicio} a ${fin} de ${paginacion.totalRegistros} registros`;
  }

  // Generamos botones de paginacion
  const paginacionNav = document.querySelector(".pagination");
  if (!paginacionNav) return;

  paginacionNav.innerHTML = "";

  const totalPaginas = paginacion.totalPaginas;
  const paginaActual = paginacion.paginaActual;

  // Boton Anterior
  const prevLi = document.createElement("li");
  prevLi.className = `page-item ${paginaActual === 1 ? "disabled" : ""}`;
  prevLi.innerHTML = `<a class="page-link" href="#" data-pagina="${
    paginaActual - 1
  }">Anterior</a>`;
  paginacionNav.appendChild(prevLi);

  // Calculamos rango de paginas a mostrar
  let inicio = Math.max(1, paginaActual - 2);
  let fin = Math.min(totalPaginas, paginaActual + 2);

  if (paginaActual <= 3) {
    fin = Math.min(5, totalPaginas);
  }
  if (paginaActual >= totalPaginas - 2) {
    inicio = Math.max(1, totalPaginas - 4);
  }

  // Primera pagina si no esta en el rango
  if (inicio > 1) {
    const firstLi = document.createElement("li");
    firstLi.className = "page-item";
    firstLi.innerHTML = `<a class="page-link" href="#" data-pagina="1">1</a>`;
    paginacionNav.appendChild(firstLi);

    if (inicio > 2) {
      const dotsLi = document.createElement("li");
      dotsLi.className = "page-item disabled";
      dotsLi.innerHTML = `<span class="page-link">...</span>`;
      paginacionNav.appendChild(dotsLi);
    }
  }

  // Paginas numeradas
  for (let i = inicio; i <= fin; i++) {
    const li = document.createElement("li");
    li.className = `page-item ${i === paginaActual ? "active" : ""}`;
    li.innerHTML = `<a class="page-link" href="#" data-pagina="${i}">${i}</a>`;
    paginacionNav.appendChild(li);
  }

  // Ultima pagina si no esta en el rango
  if (fin < totalPaginas) {
    if (fin < totalPaginas - 1) {
      const dotsLi = document.createElement("li");
      dotsLi.className = "page-item disabled";
      dotsLi.innerHTML = `<span class="page-link">...</span>`;
      paginacionNav.appendChild(dotsLi);
    }

    const lastLi = document.createElement("li");
    lastLi.className = "page-item";
    lastLi.innerHTML = `<a class="page-link" href="#" data-pagina="${totalPaginas}">${totalPaginas}</a>`;
    paginacionNav.appendChild(lastLi);
  }

  // Boton Siguiente
  const nextLi = document.createElement("li");
  nextLi.className = `page-item ${
    paginaActual === totalPaginas ? "disabled" : ""
  }`;
  nextLi.innerHTML = `<a class="page-link" href="#" data-pagina="${
    paginaActual + 1
  }">Siguiente</a>`;
  paginacionNav.appendChild(nextLi);

  // Agregar event listeners a los botones
  paginacionNav.querySelectorAll("a.page-link").forEach((link) => {
    link.addEventListener("click", function (e) {
      e.preventDefault();
      const pagina = parseInt(this.getAttribute("data-pagina"));
      if (pagina && pagina > 0 && pagina <= totalPaginas) {
        const filtros = {
          usuario: document.getElementById("filtroUsuario").value,
          accion: document.getElementById("filtroAccion").value,
          fechaInicio: document.getElementById("fechaInicioBitacora").value,
          fechaFin: document.getElementById("fechaFinBitacora").value,
          pagina: pagina,
        };
        cargarBitacoras(filtros);
      }
    });
  });
}

// Muestra mensaje de error en el contenedor
function mostrarError(mensaje) {
  const contenedor = document.getElementById("contenedorRegistros");
  contenedor.innerHTML = `<div class="alert alert-danger">${mensaje}</div>`;
}

// Funcion para registrar acciones desde otros controladores
function registrarAccion(accion, modulo, descripcion) {
  console.log("Registrando accion:", { accion, modulo, descripcion });
}

// Exponemos la funcion globalmente
window.registrarAccionBitacora = registrarAccion;
