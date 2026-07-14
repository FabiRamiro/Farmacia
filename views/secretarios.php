<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Secretarios - Clinica Lo Mismo Pero Mas Barato</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet" />
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../assets/css/estilos-globales.css" />

    <style>
        .tarjeta-secretario {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            height: 100%;
        }

        .tarjeta-secretario:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .foto-secretario {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg,
                    var(--color-principal),
                    var(--color-secundario));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 1rem;
        }

        .nombre-secretario {
            color: var(--color-principal);
            font-size: 1.2rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 0.5rem;
        }

        .rol-secretario {
            color: var(--color-texto-claro);
            text-align: center;
            margin-bottom: 1rem;
        }

        .info-secretario {
            font-size: 0.9rem;
            color: var(--color-texto);
            margin-bottom: 0.5rem;
        }

        .info-secretario i {
            color: var(--color-principal);
            width: 20px;
        }

        .medicos-asignados {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 0.75rem;
            margin-top: 1rem;
        }

        .medicos-asignados h6 {
            font-size: 0.85rem;
            color: var(--color-principal);
            margin-bottom: 0.5rem;
        }

        .lista-medicos {
            font-size: 0.8rem;
            color: var(--color-texto);
        }
    </style>
</head>

<body>
    <?php include 'components/navbar-lateral.php'; ?>

    <div class="contenedor-principal">
        <?php include 'components/header.php'; ?>

        <main class="contenido-principal">
            <div
                class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h2 class="titulo-seccion mb-0">
                    <i class="fas fa-user-tie me-2"></i>Control de Secretarios
                </h2>
                <button class="btn-primario" id="btnNuevoSecretario">
                    <i class="fas fa-plus me-2"></i>Nuevo Secretario/a
                </button>
            </div>

            <!-- Vista Lista Secretarios -->
            <div id="vistaListaSecretarios">
                <div class="row mb-3">
                    <div class="col-md-8">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input
                                type="text"
                                class="form-control"
                                id="inputBuscarSecretario"
                                placeholder="Buscar secretario/a..." />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" id="filtroEstadoSecretario">
                            <option value="">Todos</option>
                            <option value="activo">Activos</option>
                            <option value="inactivo">Inactivos</option>
                        </select>
                    </div>
                </div>

                <div class="row" id="contenedorSecretarios">
                    <!-- Los secretarios se agregaran dinamicamente aqui -->
                </div>
            </div>

            <!-- Vista del Formulario de Secretario -->
            <div id="vistaFormularioSecretario" style="display: none">
                <div class="tarjeta">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="titulo-tarjeta mb-0">
                            <i class="fas fa-user-tie"></i>
                            <span id="tituloFormularioSecretario">Nuevo Secretario/a</span>
                        </h3>
                        <button class="btn-secundario" id="btnVolverListaSecretarios">
                            <i class="fas fa-arrow-left me-2"></i>Volver
                        </button>
                    </div>

                    <form id="formularioSecretario" method="POST">
                        <div class="row">
                            <div class="col-md-12">
                                <h5 class="mb-3 text-primary">
                                    <i class="fas fa-user-circle me-2"></i>Datos Personales
                                </h5>
                            </div>

                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-id-card me-2"></i>Nombre Completo
                                    </label>
                                    <input
                                        type="text"
                                        class="campo-formulario"
                                        id="nombreCompletoSecretario"
                                        name="nombreCompletoSecretario"
                                        placeholder="Nombre completo del secretario/a"
                                        required />
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-phone me-2"></i>Telefono
                                    </label>
                                    <input
                                        type="tel"
                                        class="campo-formulario"
                                        id="telefonoSecretario"
                                        name="telefonoSecretario"
                                        placeholder="Numero de telefono" />
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-envelope me-2"></i>Correo Electronico
                                    </label>
                                    <input
                                        type="email"
                                        class="campo-formulario"
                                        id="correoSecretario"
                                        name="correoSecretario"
                                        placeholder="correo@ejemplo.com" />
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-home me-2"></i>Direccion
                                    </label>
                                    <input
                                        type="text"
                                        class="campo-formulario"
                                        id="direccionSecretario"
                                        name="direccionSecretario"
                                        placeholder="Direccion completa" />
                                </div>
                            </div>

                            <div class="col-md-12 mt-4">
                                <h5 class="mb-3 text-primary">
                                    <i class="fas fa-key me-2"></i>Datos de Acceso al Sistema
                                </h5>
                            </div>

                            <div class="col-md-4">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-user me-2"></i>Usuario
                                    </label>
                                    <input
                                        type="text"
                                        class="campo-formulario"
                                        id="usuarioSecretario"
                                        name="usuarioSecretario"
                                        placeholder="Nombre de usuario"
                                        required />
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario" for="contrasenaSecretario">
                                        <i class="fas fa-lock me-2"></i>Contraseña
                                    </label>
                                    <input
                                        type="password"
                                        class="campo-formulario"
                                        id="contrasenaSecretario"
                                        name="contrasenaSecretario"
                                        placeholder="Contraseña del usuario"
                                        required />
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-user-tag me-2"></i>Rol
                                    </label>
                                    <select
                                        class="campo-formulario"
                                        id="rolSecretario"
                                        name="rolSecretario"
                                        required>
                                        <option value="">Selecciona el rol...</option>
                                        <option value="Secretaria">Secretaria</option>
                                        <option value="Secretario">Secretario</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-12 mt-4">
                                <h5 class="mb-3 text-primary">
                                    <i class="fas fa-user-md me-2"></i>Asignar medicos a Cargo
                                </h5>
                            </div>

                            <div class="col-md-12">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-users-medical me-2"></i>Selecciona los medicos que estaran a cargo
                                    </label>
                                    <div id="listaMedicosAsignar" class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                        <div class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Cargando medicos...
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button
                                type="button"
                                class="btn-secundario"
                                id="btnCancelarFormSecretario">
                                <i class="fas fa-times me-2"></i>Cancelar
                            </button>
                            <button type="submit" class="btn-primario">
                                <i class="fas fa-save me-2"></i>Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>

        <?php include 'components/navbar-inferior.php'; ?>
    </div>
                    <div class="col-md-8">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input
                                type="text"
                                class="form-control"
                                id="inputBuscarSecretario"
                                placeholder="Buscar secretario/a..." />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" id="filtroEstadoSecretario">
                            <option value="">Todos</option>
                            <option value="activo">Activos</option>
                            <option value="inactivo">Inactivos</option>
                        </select>
                    </div>
                </div>

                <div class="row" id="contenedorSecretarios">
                    <!-- Los secretarios se agregaran dinamicamente aqui -->
                </div>
            </div>

            <!-- Vista del Formulario de Secretario -->
            <div id="vistaFormularioSecretario" style="display: none">
                <div class="tarjeta">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="titulo-tarjeta mb-0">
                            <i class="fas fa-user-tie"></i>
                            <span id="tituloFormularioSecretario">Nuevo Secretario/a</span>
                        </h3>
                        <button class="btn-secundario" id="btnVolverListaSecretarios">
                            <i class="fas fa-arrow-left me-2"></i>Volver
                        </button>
                    </div>

                    <form id="formularioSecretario" method="POST">
                        <div class="row">
                            <div class="col-md-12">
                                <h5 class="mb-3 text-primary">
                                    <i class="fas fa-user-circle me-2"></i>Datos Personales
                                </h5>
                            </div>

                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-id-card me-2"></i>Nombre Completo
                                    </label>
                                    <input
                                        type="text"
                                        class="campo-formulario"
                                        id="nombreCompletoSecretario"
                                        name="nombreCompletoSecretario"
                                        placeholder="Nombre completo del secretario/a"
                                        required />
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-phone me-2"></i>Telefono
                                    </label>
                                    <input
                                        type="tel"
                                        class="campo-formulario"
                                        id="telefonoSecretario"
                                        name="telefonoSecretario"
                                        placeholder="Numero de telefono" />
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-envelope me-2"></i>Correo Electronico
                                    </label>
                                    <input
                                        type="email"
                                        class="campo-formulario"
                                        id="correoSecretario"
                                        name="correoSecretario"
                                        placeholder="correo@ejemplo.com" />
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-home me-2"></i>Direccion
                                    </label>
                                    <input
                                        type="text"
                                        class="campo-formulario"
                                        id="direccionSecretario"
                                        name="direccionSecretario"
                                        placeholder="Direccion completa" />
                                </div>
                            </div>

                            <div class="col-md-12 mt-4">
                                <h5 class="mb-3 text-primary">
                                    <i class="fas fa-key me-2"></i>Datos de Acceso al Sistema
                                </h5>
                            </div>

                            <div class="col-md-4">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-user me-2"></i>Usuario
                                    </label>
                                    <input
                                        type="text"
                                        class="campo-formulario"
                                        id="usuarioSecretario"
                                        name="usuarioSecretario"
                                        placeholder="Nombre de usuario"
                                        required />
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario" for="contrasenaSecretario">
                                        <i class="fas fa-lock me-2"></i>Contraseña
                                    </label>
                                    <input
                                        type="password"
                                        class="campo-formulario"
                                        id="contrasenaSecretario"
                                        name="contrasenaSecretario"
                                        placeholder="Contraseña del usuario"
                                        required />
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-user-tag me-2"></i>Rol
                                    </label>
                                    <select
                                        class="campo-formulario"
                                        id="rolSecretario"
                                        name="rolSecretario"
                                        required>
                                        <option value="">Selecciona el rol...</option>
                                        <option value="Secretaria">Secretaria</option>
                                        <option value="Secretario">Secretario</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-12 mt-4">
                                <h5 class="mb-3 text-primary">
                                    <i class="fas fa-user-md me-2"></i>Asignar medicos a Cargo
                                </h5>
                            </div>

                            <div class="col-md-12">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-users-medical me-2"></i>Selecciona los medicos que estaran a cargo
                                    </label>
                                    <div id="listaMedicosAsignar" class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                        <div class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Cargando medicos...
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button
                                type="button"
                                class="btn-secundario"
                                id="btnCancelarFormSecretario">
                                <i class="fas fa-times me-2"></i>Cancelar
                            </button>
                            <button type="submit" class="btn-primario">
                                <i class="fas fa-save me-2"></i>Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>

        <?php include 'components/navbar-inferior.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.1/anime.min.js"></script>

    <script src="../assets/js/utils/navegacion.js"></script>
    <script src="../assets/js/utils/permisos-manager.js"></script>
    <script src="../assets/js/utils/sesion-manager.js"></script>
    <script src="../assets/js/utils/validaciones.js"></script>
    <script src="../assets/js/controllers/controlador-secretarios.js"></script>
</body>

</html>