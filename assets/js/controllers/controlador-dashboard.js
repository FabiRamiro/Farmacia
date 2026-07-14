/*
  Controlador Dashboard - Pagina principal despues del login
  Muestra estadisticas, graficas y proximas citas
*/

// Cuando carga la pagina verificamos sesion y cargamos datos
document.addEventListener("DOMContentLoaded", function () {
  verificarSesion();
  inicializarDashboard();
  cargarDatos();
});

// Verifica que haya sesion activa, si no redirige al login
function verificarSesion() {
  const sesionActiva = sessionStorage.getItem("sesionActiva");
  if (!sesionActiva) {
    window.location.href = "../index.html";
  }

  // Mostramos nombre del usuario en la interfaz
  const usuario = sessionStorage.getItem("usuario");
  if (usuario) {
    document.getElementById("nombreUsuario").textContent = usuario;
    document.getElementById("inicialesUsuario").textContent = usuario
      .charAt(0)
      .toUpperCase();
  }
}

// Inicializa animaciones de entrada y las graficas
function inicializarDashboard() {
  // Animamos las tarjetas de estadisticas
  anime({
    targets: ".tarjeta-estadistica",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(100),
    duration: 800,
    easing: "easeOutExpo",
  });

  // Animamos las tarjetas de contenido
  anime({
    targets: ".tarjeta",
    translateY: [50, 0],
    opacity: [0, 1],
    delay: anime.stagger(150, { start: 400 }),
    duration: 800,
    easing: "easeOutExpo",
  });

  inicializarGraficas();
}

// Carga todos los datos del dashboard desde el servidor
async function cargarDatos() {
  try {
    await cargarEstadisticas();
    await cargarDatosGraficas();
    await cargarProximasCitas();
  } catch (error) {
    console.error("Error al cargar datos del dashboard:", error);
    Swal.fire({
      icon: "error",
      title: "Error",
      text: "No se pudieron cargar los datos del dashboard",
    });
  }
}

// Carga las 4 estadisticas principales: pacientes, citas, medicos, ingresos
async function cargarEstadisticas() {
  try {
    const response = await fetch("../php/dashboard/obtener_estadisticas.php");
    const resultado = await response.json();

    if (resultado.success) {
      const { totalPacientes, citasHoy, totalMedicos, ingresosMes } =
        resultado.data;

      // Actualizamos los valores en las tarjetas
      document.getElementById("totalPacientes").textContent = totalPacientes;
      document.getElementById("citasHoy").textContent = citasHoy;
      document.getElementById("totalMedicos").textContent = totalMedicos;
      document.getElementById("ingresosMes").textContent =
        "$" +
        parseFloat(ingresosMes).toLocaleString("es-MX", {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
        });
    }
  } catch (error) {
    console.error("Error al cargar estadisticas:", error);
  }
}

// Carga las proximas citas y las muestra en la tabla
async function cargarProximasCitas() {
  try {
    const response = await fetch("../php/dashboard/obtener_proximas_citas.php");
    const resultado = await response.json();

    if (resultado.success) {
      const tbody = document.getElementById("tablaCitasProximas");
      tbody.innerHTML = "";

      if (resultado.data.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="5" class="text-center">No hay citas proximas programadas</td>
          </tr>
        `;
      } else {
        // Generamos una fila por cada cita
        resultado.data.forEach((cita) => {
          const estadoClass =
            cita.estado === "Programada" ? "success" : "warning";
          const row = `
            <tr>
              <td>${cita.paciente}</td>
              <td>${cita.medico}</td>
              <td>${cita.fecha}</td>
              <td>${cita.hora}</td>
              <td><span class="badge bg-${estadoClass}">${cita.estado}</span></td>
            </tr>
          `;
          tbody.innerHTML += row;
        });
      }
    }
  } catch (error) {
    console.error("Error al cargar proximas citas:", error);
  }
}

// Variables globales para las graficas de ApexCharts
let graficaCitas = null;
let graficaEspecialidades = null;

// Inicializa las graficas con valores en 0
function inicializarGraficas() {
  // Grafica de area para citas por mes
  const opcionesGraficaCitas = {
    series: [
      {
        name: "Citas",
        data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
      },
    ],
    chart: {
      type: "area",
      height: 350,
      toolbar: {
        show: false,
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
      categories: [
        "Ene",
        "Feb",
        "Mar",
        "Abr",
        "May",
        "Jun",
        "Jul",
        "Ago",
        "Sep",
        "Oct",
        "Nov",
        "Dic",
      ],
    },
    tooltip: {
      y: {
        formatter: function (val) {
          return val + " citas";
        },
      },
    },
  };

  graficaCitas = new ApexCharts(
    document.querySelector("#graficaCitas"),
    opcionesGraficaCitas
  );
  graficaCitas.render();

  // Grafica de dona para pacientes por especialidad
  const opcionesGraficaEspecialidades = {
    series: [0],
    chart: {
      type: "donut",
      height: 350,
    },
    labels: ["Sin datos"],
    colors: ["#00a0e3", "#0077be", "#28a745", "#ffc107", "#dc3545"],
    legend: {
      position: "bottom",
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

  graficaEspecialidades = new ApexCharts(
    document.querySelector("#graficaEspecialidades"),
    opcionesGraficaEspecialidades
  );
  graficaEspecialidades.render();
}

// Carga los datos reales desde el servidor y actualiza las graficas
async function cargarDatosGraficas() {
  try {
    // Citas por mes
    const responseCitas = await fetch("../php/dashboard/obtener_citas_mes.php");
    const resultadoCitas = await responseCitas.json();

    if (resultadoCitas.success && graficaCitas) {
      graficaCitas.updateSeries([
        {
          name: "Citas",
          data: resultadoCitas.data,
        },
      ]);
    }

    // Pacientes por especialidad
    const responseEspecialidades = await fetch(
      "../php/dashboard/obtener_pacientes_especialidad.php"
    );
    const resultadoEspecialidades = await responseEspecialidades.json();

    if (resultadoEspecialidades.success && graficaEspecialidades) {
      graficaEspecialidades.updateOptions({
        labels: resultadoEspecialidades.data.labels,
      });
      graficaEspecialidades.updateSeries(resultadoEspecialidades.data.valores);
    }
  } catch (error) {
    console.error("Error al cargar datos de graficas:", error);
  }
}

// Animacion de hover en las tarjetas de estadisticas
document.querySelectorAll(".tarjeta-estadistica").forEach((tarjeta) => {
  tarjeta.addEventListener("mouseenter", function () {
    anime({
      targets: this,
      scale: 1.05,
      duration: 300,
      easing: "easeOutQuad",
    });
  });

  tarjeta.addEventListener("mouseleave", function () {
    anime({
      targets: this,
      scale: 1,
      duration: 300,
      easing: "easeOutQuad",
    });
  });
});
