<?php
session_start();
require_once '../config/database.php';

// Verificamos que sea administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Usuarios - Clinica Lo Mismo Pero Mas Barato</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../assets/css/estilos-globales.css" />
    <style>
        .tarjeta-usuario {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            height: 100%;
        }

        .tarjeta-usuario:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .avatar-usuario-card {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--color-principal), var(--color-secundario));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1rem;
        }

        .nombre-usuario-card {
            color: var(--color-principal);
            font-size: 1.1rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 0.3rem;
        }

        .rol-usuario {
            text-align: center;
            margin-bottom: 0.5rem;
        }

        .badge-rol {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .badge-admin {
            background: #dc3545;
            color: white;
        }

        .badge-medico {
            background: #0d6efd;
            color: white;
        }

        .badge-secretario {
            background: #198754;
            color: white;
        }

        .badge-paciente {
            background: #6c757d;
            color: white;
        }

        .info-usuario-card {
            font-size: 0.85rem;
            color: var(--color-texto);
            margin-bottom: 0.3rem;
        }

        .info-usuario-card i {
            color: var(--color-principal);
            width: 18px;
        }

        .estado-activo {
            color: #198754;
        }

        .estado-inactivo {
            color: #dc3545;
        }

        /* Estilos para el grid de permisos */
        .permisos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
            max-height: 300px;
            overflow-y: auto;
            padding: 0.5rem;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            background-color: #f8f9fa;
        }

        .permiso-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            padding: 0.75rem;
            cursor: pointer;
            transition: all 0.2s;
            user-select: none;
        }

        .permiso-item:hover {
            border-color: var(--color-principal);
            background-color: #f0f8ff;
        }

        .permiso-item.activo {
            border-color: var(--color-principal);
            background-color: #e3f2fd;
            box-shadow: 0 2px 4px rgba(0, 160, 227, 0.1);
        }

        .permiso-checkbox {
            margin-right: 0.75rem;
            width: 1.2rem;
            height: 1.2rem;
            cursor: pointer;
        }

        .permiso-icono {
            color: var(--color-principal);
            margin-right: 0.5rem;
            width: 20px;
            text-align: center;
        }
    </style>
</head>

<body>
    <?php include 'components/navbar-lateral.php'; ?>

    <div class="contenedor-principal">
        <?php include 'components/header.php'; ?>

        <main class="contenido-principal">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h2 class="titulo-seccion mb-0"><i class="fas fa-users-cog me-2"></i>Gestion de Usuarios</h2>
                <button class="btn-primario" id="btnNuevoUsuario"><i class="fas fa-plus me-2"></i>Nuevo Usuario</button>
            </div>

            <!-- Vista Lista Usuarios -->
            <div id="vistaListaUsuarios">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" id="inputBuscarUsuario" placeholder="Buscar usuario..." />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filtroRol">
                            <option value="">Todos los roles</option>
                            <option value="Administrador">Administrador</option>
                            <option value="Medico">Medico</option>
                            <option value="Secretario">Secretario</option>
                            <option value="Secretaria">Secretaria</option>
                            <option value="Paciente">Paciente</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filtroEstado">
                            <option value="">Todos los estados</option>
                            <option value="1">Activos</option>
                            <option value="0">Inactivos</option>
                        </select>
                    </div>
                </div>

                <div class="row" id="contenedorUsuarios">
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-spinner fa-spin fa-3x text-primary"></i>
                        <p class="mt-3">Cargando usuarios...</p>
                    </div>
                </div>
            </div>

            <!-- Vista Formulario Usuario -->
            <div id="vistaFormularioUsuario" style="display: none">
                <div class="tarjeta">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="titulo-tarjeta mb-0"><i class="fas fa-user-plus"></i> <span id="tituloFormularioUsuario">Nuevo Usuario</span></h3>
                        <button class="btn-secundario" id="btnVolverListaUsuarios"><i class="fas fa-arrow-left me-2"></i>Volver</button>
                    </div>

                    <form id="formularioUsuario">
                        <input type="hidden" id="idUsuarioEditar" value="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario"><i class="fas fa-user me-2"></i>Nombre de Usuario</label>
                                    <input type="text" class="campo-formulario" id="usuarioNombre" placeholder="Nombre de usuario" required />
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario"><i class="fas fa-id-badge me-2"></i>Rol</label>
                                    <select class="campo-formulario" id="usuarioRol" required>
                                        <option value="">Selecciona un rol...</option>
                                        <option value="Administrador">Administrador</option>
                                        <option value="Medico">Medico</option>
                                        <option value="Secretario">Secretario</option>
                                        <option value="Secretaria">Secretaria</option>
                                        <option value="Paciente">Paciente</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario"><i class="fas fa-lock me-2"></i>Contrasena</label>
                                    <input type="password" class="campo-formulario" id="usuarioPassword" placeholder="Contrasena" />
                                    <small class="text-muted">Dejar vacio para mantener la actual (solo al editar)</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario"><i class="fas fa-toggle-on me-2"></i>Estado</label>
                                    <select class="campo-formulario" id="usuarioActivo">
                                        <option value="1">Activo</option>
                                        <option value="0">Inactivo</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Seccion de Permisos -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="grupo-formulario">
                                    <label class="etiqueta-formulario">
                                        <i class="fas fa-shield-alt me-2"></i>Permisos del Usuario
                                    </label>
                                    <div id="permisosGrid" class="permisos-grid mt-2">
                                        <p class="text-muted"><i class="fas fa-info-circle me-2"></i>Selecciona un rol para configurar permisos</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" class="btn-secundario" id="btnCancelarFormUsuario"><i class="fas fa-times me-2"></i>Cancelar</button>
                            <button type="submit" class="btn-primario"><i class="fas fa-save me-2"></i>Guardar</button>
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
    <script src="../assets/js/controllers/controlador-usuarios.js"></script>
</body>

</html>