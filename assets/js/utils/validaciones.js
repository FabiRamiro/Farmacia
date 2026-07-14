// Funciones de validacion

// Valida formato de email
function validarEmail(email) {
  const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return regex.test(email);
}

// Valida telefono de 10 digitos
function validarTelefono(telefono) {
  const regex = /^[0-9]{10}$/;
  return regex.test(telefono);
}

// Verifica que el campo no este vacio
function validarCampoVacio(valor) {
  return valor.trim() !== "";
}

// Verifica que sea un numero valido
function validarCampoNumerico(valor) {
  return !isNaN(valor) && valor.trim() !== "";
}

// Verifica que sea una fecha valida
function validarFecha(fecha) {
  const fechaObj = new Date(fecha);
  return fechaObj instanceof Date && !isNaN(fechaObj);
}

// Valida todos los campos required de un formulario
function validarFormulario(formulario) {
  const campos = formulario.querySelectorAll("[required]");
  let valido = true;
  let mensajes = [];

  campos.forEach((campo) => {
    if (!validarCampoVacio(campo.value)) {
      valido = false;
      mensajes.push(`El campo ${campo.name || campo.id} es requerido`);
      campo.classList.add("is-invalid");
    } else {
      campo.classList.remove("is-invalid");
    }
  });

  return { valido, mensajes };
}

// Muestra alerta de error
function mostrarError(mensaje) {
  Swal.fire({
    icon: "error",
    title: "Error",
    text: mensaje,
    confirmButtonColor: "#00a0e3",
  });
}

// Muestra alerta de exito
function mostrarExito(mensaje) {
  Swal.fire({
    icon: "success",
    title: "Exito",
    text: mensaje,
    confirmButtonColor: "#00a0e3",
  });
}

// Muestra alerta de advertencia
function mostrarAdvertencia(mensaje) {
  Swal.fire({
    icon: "warning",
    title: "Advertencia",
    text: mensaje,
    confirmButtonColor: "#00a0e3",
  });
}

// Muestra loading spinner
function mostrarCargando(mensaje = "Procesando...") {
  Swal.fire({
    title: mensaje,
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    },
  });
}

// Cierra el loading
function cerrarCargando() {
  Swal.close();
}

// Muestra confirmacion antes de una accion
function confirmarAccion(titulo, texto) {
  return Swal.fire({
    title: titulo,
    text: texto,
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#00a0e3",
    cancelButtonColor: "#dc3545",
    confirmButtonText: "Continuar",
    cancelButtonText: "Cancelar",
  });
}

// Formatea fecha a dd/mm/yyyy
function formatearFecha(fecha) {
  const fechaObj = new Date(fecha);
  const dia = String(fechaObj.getDate()).padStart(2, "0");
  const mes = String(fechaObj.getMonth() + 1).padStart(2, "0");
  const anio = fechaObj.getFullYear();
  return `${dia}/${mes}/${anio}`;
}

// Formatea a pesos mexicanos
function formatearMoneda(cantidad) {
  return new Intl.NumberFormat("es-MX", {
    style: "currency",
    currency: "MXN",
  }).format(cantidad);
}
