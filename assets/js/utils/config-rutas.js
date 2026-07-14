// Rutas de imagenes del sistema
const RUTAS_IMAGENES = {
  logoSimi: "../assets/img/logo-simi.png",
};

// Devuelve la ruta del logo
function obtenerRutaLogo() {
  return RUTAS_IMAGENES.logoSimi;
}

// Lo hacemos global
window.RUTAS_IMAGENES = RUTAS_IMAGENES;
window.obtenerRutaLogo = obtenerRutaLogo;
