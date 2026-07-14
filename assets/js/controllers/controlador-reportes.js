/* Controlador Reportes - maneja la generacion de reportes, graficas y exportaciones */

// variables globales para las graficas de ApexCharts
let graficaTendencia;
let graficaDistribucion;

// cuando carga la pagina verificamos sesion e inicializamos reportes
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarReportes();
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

// inicializamos el modulo de reportes con animaciones y fechas por defecto
function inicializarReportes() {
  // animamos las tarjetas de estadisticas
  anime({
    targets: ".tarjeta-estadistica",
    scale: [0, 1],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 600,
    easing: "easeOutElastic(1, .5)",
  });

  anime({
    targets: ".tarjeta",
    translateY: [30, 0],
    opacity: [0, 1],
    delay: anime.stagger(150, { start: 400 }),
    duration: 600,
    easing: "easeOutExpo",
  });

  // establecemos fechas por defecto (ultimos 30 dias)
  const hoy = new Date();
  const hace30Dias = new Date(hoy);
  hace30Dias.setDate(hace30Dias.getDate() - 30);

  document.getElementById("fechaInicio").value = hace30Dias
    .toISOString()
    .split("T")[0];
  document.getElementById("fechaFin").value = hoy.toISOString().split("T")[0];

  // cargamos los datos iniciales
  cargarEstadisticas();
  inicializarGraficas();
  cargarDatosTabla();
}

// cargamos las estadisticas desde la base de datos segun el rango de fechas
async function cargarEstadisticas() {
  try {
    const fechaInicio = document.getElementById("fechaInicio").value;
    const fechaFin = document.getElementById("fechaFin").value;

    const respuesta = await fetch(
      `../php/reportes/obtener_estadisticas_reportes.php?fechaInicio=${fechaInicio}&fechaFin=${fechaFin}`
    );
    const data = await respuesta.json();

    if (data.success) {
      // actualizamos las tarjetas con los totales
      document.getElementById("totalCitasReporte").textContent =
        data.data.totalCitas;
      document.getElementById("totalPacientesReporte").textContent =
        data.data.totalPacientes;
      document.getElementById("ingresosReporte").textContent =
        data.data.ingresos;
      document.getElementById("tasaOcupacion").textContent =
        data.data.tasaOcupacion;

      // animamos para que el usuario note el cambio
      anime({
        targets: ".tarjeta-estadistica h3",
        scale: [1, 1.1, 1],
        duration: 500,
        easing: "easeInOutQuad",
      });
    }
  } catch (error) {
    console.error("Error al cargar estadisticas:", error);
    mostrarError("Error al cargar las estadisticas");
  }
}

// inicializamos las graficas de ApexCharts con configuracion base
function inicializarGraficas() {
  // configuracion de la grafica de tendencia (tipo area)
  const opcionesTendencia = {
    series: [
      {
        name: "Valores",
        data: [],
      },
    ],
    chart: {
      type: "area",
      height: 350,
      toolbar: {
        show: true,
      },
      animations: {
        enabled: true,
        easing: "easeinout",
        speed: 800,
      },
    },
    colors: ["#00a0e3"],
    dataLabels: {
      enabled: false,
    },
    stroke: {
      curve: "smooth",
      width: 3,
    },
    fill: {
      type: "gradient",
      gradient: {
        shadeIntensity: 1,
        opacityFrom: 0.7,
        opacityTo: 0.2,
      },
    },
    xaxis: {
      type: "datetime",
      categories: [],
    },
    tooltip: {
      x: {
        format: "dd/MM/yy",
      },
      y: {
        formatter: function (val) {
          return val + " registros";
        },
      },
    },
  };

  // creamos e inicializamos la grafica de tendencia
  graficaTendencia = new ApexCharts(
    document.querySelector("#graficaTendenciaCitas"),
    opcionesTendencia
  );
  graficaTendencia.render();

  // configuracion de la grafica de distribucion (tipo dona)
  const opcionesDistribucion = {
    series: [],
    chart: {
      type: "donut",
      height: 350,
      animations: {
        enabled: true,
        easing: "easeinout",
        speed: 800,
      },
    },
    labels: [],
    colors: [
      "#00a0e3",
      "#0077be",
      "#28a745",
      "#ffc107",
      "#dc3545",
      "#6610f2",
      "#fd7e14",
    ],
    legend: {
      position: "bottom",
    },
    plotOptions: {
      pie: {
        donut: {
          labels: {
            show: true,
            total: {
              show: true,
              label: "Total",
              formatter: function (w) {
                return (
                  w.globals.seriesTotals.reduce((a, b) => a + b, 0).toFixed(1) +
                  "%"
                );
              },
            },
          },
        },
      },
    },
    responsive: [
      {
        breakpoint: 480,
        options: {
          chart: {
            width: 300,
          },
          legend: {
            position: "bottom",
          },
        },
      },
    ],
  };

  // creamos e inicializamos la grafica de distribucion
  graficaDistribucion = new ApexCharts(
    document.querySelector("#graficaDistribucion"),
    opcionesDistribucion
  );
  graficaDistribucion.render();

  // cargamos los datos reales desde el servidor
  cargarDatosGraficaTendencia();
  cargarDatosGraficaEspecialidades();
}

// cargamos los datos para la grafica de tendencia segun filtros
async function cargarDatosGraficaTendencia() {
  try {
    const fechaInicio = document.getElementById("fechaInicio").value;
    const fechaFin = document.getElementById("fechaFin").value;
    const tipo = document.getElementById("tipoReporte").value;

    const respuesta = await fetch(
      `../php/reportes/obtener_datos_grafica_tendencia.php?fechaInicio=${fechaInicio}&fechaFin=${fechaFin}&tipo=${tipo}`
    );
    const data = await respuesta.json();

    if (data.success) {
      // actualizamos los ejes X con las fechas
      graficaTendencia.updateOptions({
        xaxis: {
          type: "datetime",
          categories: data.data.fechas,
        },
      });

      // actualizamos la serie de datos
      graficaTendencia.updateSeries([
        {
          name: obtenerNombreSerie(tipo),
          data: data.data.valores,
        },
      ]);
    }
  } catch (error) {
    console.error("Error al cargar datos de grafica:", error);
  }
}

// cargamos los datos para la grafica de distribucion por especialidades
async function cargarDatosGraficaEspecialidades() {
  try {
    const fechaInicio = document.getElementById("fechaInicio").value;
    const fechaFin = document.getElementById("fechaFin").value;

    const respuesta = await fetch(
      `../php/reportes/obtener_datos_grafica_especialidades.php?fechaInicio=${fechaInicio}&fechaFin=${fechaFin}`
    );
    const data = await respuesta.json();

    if (data.success) {
      // actualizamos las etiquetas y valores de la dona
      graficaDistribucion.updateOptions({
        labels: data.data.labels,
      });

      graficaDistribucion.updateSeries(data.data.series);
    }
  } catch (error) {
    console.error("Error al cargar datos de especialidades:", error);
  }
}

// devolvemos el nombre legible de la serie segun el tipo de reporte
function obtenerNombreSerie(tipo) {
  const nombres = {
    citas: "Citas",
    pacientes: "Pacientes",
    ingresos: "Ingresos ($)",
    medicos: "Consultas",
  };
  return nombres[tipo] || "Valores";
}

// cargamos los datos para la tabla de reporte detallado
async function cargarDatosTabla() {
  try {
    const fechaInicio = document.getElementById("fechaInicio").value;
    const fechaFin = document.getElementById("fechaFin").value;
    const tipo = document.getElementById("tipoReporte").value;

    const respuesta = await fetch(
      `../php/reportes/obtener_datos_tabla_reporte.php?fechaInicio=${fechaInicio}&fechaFin=${fechaFin}&tipo=${tipo}`
    );
    const data = await respuesta.json();

    if (data.success) {
      const tbody = document.querySelector("#tablaDatosReporte tbody");
      tbody.innerHTML = "";

      // si no hay datos mostramos mensaje
      if (data.data.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="text-center">No hay datos para mostrar en el rango seleccionado</td>
          </tr>
        `;
        return;
      }

      // generamos las filas de la tabla
      data.data.forEach((fila) => {
        const tr = document.createElement("tr");

        // asignamos color del badge segun el estado
        let badgeClass = "bg-secondary";
        if (
          fila.estado === "Atendida" ||
          fila.estado === "Completada" ||
          fila.estado === "Pagado"
        ) {
          badgeClass = "bg-success";
        } else if (
          fila.estado === "Programada" ||
          fila.estado === "Pendiente"
        ) {
          badgeClass = "bg-warning";
        } else if (fila.estado === "Cancelada" || fila.estado === "Cancelado") {
          badgeClass = "bg-danger";
        }

        tr.innerHTML = `
          <td>${fila.fecha}</td>
          <td>${fila.paciente}</td>
          <td>${fila.medico}</td>
          <td>${fila.especialidad}</td>
          <td>${fila.monto}</td>
          <td><span class="badge ${badgeClass}">${fila.estado}</span></td>
        `;
        tbody.appendChild(tr);
      });

      // animamos la aparicion de las filas
      anime({
        targets: "#tablaDatosReporte tbody tr",
        translateX: [-30, 0],
        opacity: [0, 1],
        delay: anime.stagger(30),
        duration: 400,
        easing: "easeOutExpo",
      });
    }
  } catch (error) {
    console.error("Error al cargar datos de tabla:", error);
    mostrarError("Error al cargar los datos de la tabla");
  }
}

// cuando cambia la fecha de inicio recargamos todos los datos
document.getElementById("fechaInicio").addEventListener("change", function () {
  const fechaInicio = document.getElementById("fechaInicio").value;
  const fechaFin = document.getElementById("fechaFin").value;

  // validamos que las fechas sean coherentes
  if (fechaInicio && fechaFin && new Date(fechaInicio) <= new Date(fechaFin)) {
    cargarEstadisticas();
    cargarDatosGraficaTendencia();
    cargarDatosGraficaEspecialidades();
    cargarDatosTabla();
  }
});

// cuando cambia la fecha fin recargamos todos los datos
document.getElementById("fechaFin").addEventListener("change", function () {
  const fechaInicio = document.getElementById("fechaInicio").value;
  const fechaFin = document.getElementById("fechaFin").value;

  // validamos que las fechas sean coherentes
  if (fechaInicio && fechaFin && new Date(fechaInicio) <= new Date(fechaFin)) {
    cargarEstadisticas();
    cargarDatosGraficaTendencia();
    cargarDatosGraficaEspecialidades();
    cargarDatosTabla();
  }
});

// exportamos la grafica de tendencia como imagen PNG
document
  .getElementById("btnExportarGrafica")
  .addEventListener("click", function () {
    mostrarCargando("Exportando grafica...");

    // usamos la funcionalidad de ApexCharts para generar la imagen
    setTimeout(() => {
      graficaTendencia.dataURI().then(({ imgURI }) => {
        // creamos un enlace temporal para descargar
        const link = document.createElement("a");
        link.href = imgURI;
        link.download = `grafica_tendencia_${new Date().getTime()}.png`;
        link.click();

        cerrarCargando();
        mostrarExito("Grafica exportada correctamente");
      });
    }, 500);
  });

// exportamos los datos a archivo Excel (CSV)
document
  .getElementById("btnExportarExcel")
  .addEventListener("click", function () {
    const fechaInicio = document.getElementById("fechaInicio").value;
    const fechaFin = document.getElementById("fechaFin").value;
    const tipo = document.getElementById("tipoReporte").value;

    if (!fechaInicio || !fechaFin) {
      mostrarAdvertencia("Por favor selecciona el rango de fechas");
      return;
    }

    mostrarCargando("Generando archivo Excel...");

    // construimos la URL con los parametros para el PHP
    const url = `../php/reportes/exportar_excel.php?fechaInicio=${fechaInicio}&fechaFin=${fechaFin}&tipo=${tipo}`;

    // abrimos en nueva ventana para iniciar la descarga
    setTimeout(() => {
      window.open(url, "_blank");

      cerrarCargando();
      Swal.fire({
        icon: "success",
        title: "Archivo generado",
        text: "El archivo Excel se esta descargando",
        confirmButtonColor: "#00a0e3",
      });
    }, 800);
  });

// exportamos los datos a archivo PDF
document
  .getElementById("btnExportarPDF")
  .addEventListener("click", function () {
    const fechaInicio = document.getElementById("fechaInicio").value;
    const fechaFin = document.getElementById("fechaFin").value;
    const tipo = document.getElementById("tipoReporte").value;

    if (!fechaInicio || !fechaFin) {
      mostrarAdvertencia("Por favor selecciona el rango de fechas");
      return;
    }

    mostrarCargando("Generando archivo PDF...");

    // construimos la URL con los parametros para el PHP
    const url = `../php/reportes/exportar_pdf.php?fechaInicio=${fechaInicio}&fechaFin=${fechaFin}&tipo=${tipo}`;

    // abrimos en nueva ventana para iniciar la descarga
    setTimeout(() => {
      window.open(url, "_blank");

      cerrarCargando();
      Swal.fire({
        icon: "success",
        title: "Archivo generado",
        text: "El archivo PDF se esta generando",
        confirmButtonColor: "#00a0e3",
      });
    }, 800);
  });

// cuando cambia el tipo de reporte actualizamos graficas y tabla
document.getElementById("tipoReporte").addEventListener("change", function () {
  // pequeña animacion visual al cambiar
  anime({
    targets: ".tarjeta-estadistica",
    scale: [1, 1.05, 1],
    duration: 400,
    easing: "easeInOutQuad",
  });

  // recargamos los datos con el nuevo tipo seleccionado
  cargarDatosGraficaTendencia();
  cargarDatosTabla();
});
