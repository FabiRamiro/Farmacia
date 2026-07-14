-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 22, 2025 at 06:54 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_simi`
--

-- --------------------------------------------------------

--
-- Table structure for table `bitacoraacceso`
--

CREATE TABLE `bitacoraacceso` (
  `IdBitacora` int(11) NOT NULL,
  `IdUsuario` int(11) NOT NULL,
  `FechaAcceso` datetime DEFAULT current_timestamp(),
  `AccionRealizada` varchar(250) DEFAULT NULL,
  `Modulo` varchar(100) DEFAULT NULL,
  `DireccionIP` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bitacoraacceso`
--

-- Las bitacoras se generan durante el uso del sistema.

-- --------------------------------------------------------

--
-- Table structure for table `controlagenda`
--

CREATE TABLE `controlagenda` (
  `IdCita` int(11) NOT NULL,
  `IdPaciente` int(11) NOT NULL,
  `IdMedico` int(11) NOT NULL,
  `FechaCita` datetime NOT NULL,
  `MotivoConsulta` varchar(250) DEFAULT NULL,
  `EstadoCita` varchar(20) DEFAULT 'Programada' CHECK (`EstadoCita` in ('Programada','Cancelada','Atendida','En Proceso','No Asistió')),
  `Observaciones` varchar(250) DEFAULT NULL,
  `FechaRegistro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `controlagenda`
--

-- Las citas se registran desde el modulo de agenda.

-- --------------------------------------------------------

--
-- Table structure for table `controlmedicos`
--

CREATE TABLE `controlmedicos` (
  `IdMedico` int(11) NOT NULL,
  `NombreCompleto` varchar(150) NOT NULL,
  `CedulaProfesional` varchar(50) NOT NULL,
  `EspecialidadId` int(11) NOT NULL,
  `Telefono` varchar(20) DEFAULT NULL,
  `CorreoElectronico` varchar(100) DEFAULT NULL,
  `HorarioAtencion` varchar(100) DEFAULT NULL,
  `TarifaConsulta` decimal(10,2) NOT NULL DEFAULT 0.00,
  `FechaIngreso` datetime DEFAULT current_timestamp(),
  `Estatus` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `controlmedicos`
--

-- Los medicos se registran desde el modulo correspondiente.

-- --------------------------------------------------------

--
-- Table structure for table `controlpacientes`
--

CREATE TABLE `controlpacientes` (
  `IdPaciente` int(11) NOT NULL,
  `NombreCompleto` varchar(150) NOT NULL,
  `CURP` varchar(18) DEFAULT NULL,
  `FechaNacimiento` date NOT NULL,
  `Sexo` char(1) DEFAULT NULL CHECK (`Sexo` in ('M','F')),
  `Telefono` varchar(20) DEFAULT NULL,
  `CorreoElectronico` varchar(100) DEFAULT NULL,
  `Direccion` varchar(250) DEFAULT NULL,
  `ContactoEmergencia` varchar(150) DEFAULT NULL,
  `TelefonoEmergencia` varchar(20) DEFAULT NULL,
  `Alergias` varchar(250) DEFAULT NULL,
  `AntecedentesMedicos` text DEFAULT NULL,
  `FechaRegistro` datetime DEFAULT current_timestamp(),
  `Estatus` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `controlpacientes`
--

-- No se incluyen datos personales de pacientes en el repositorio.

-- --------------------------------------------------------

--
-- Table structure for table `controlsecretarios`
--

CREATE TABLE `controlsecretarios` (
  `IdSecretario` int(11) NOT NULL,
  `NombreCompleto` varchar(150) NOT NULL,
  `Telefono` varchar(20) DEFAULT NULL,
  `CorreoElectronico` varchar(100) DEFAULT NULL,
  `Direccion` varchar(250) DEFAULT NULL,
  `FechaIngreso` datetime DEFAULT current_timestamp(),
  `Estatus` tinyint(1) DEFAULT 1,
  `IdUsuario` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `controlsecretarios`
--

-- Los secretarios se registran desde el modulo correspondiente.

-- --------------------------------------------------------

--
-- Table structure for table `especialidades`
--

CREATE TABLE `especialidades` (
  `IdEspecialidad` int(11) NOT NULL,
  `NombreEspecialidad` varchar(100) NOT NULL,
  `Descripcion` varchar(250) DEFAULT NULL,
  `Estatus` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `especialidades`
--

INSERT INTO `especialidades` (`IdEspecialidad`, `NombreEspecialidad`, `Descripcion`, `Estatus`) VALUES
(1, 'Medicina general', 'Atencion medica de primer contacto', 1);

-- --------------------------------------------------------

--
-- Table structure for table `expedienteclinico`
--

CREATE TABLE `expedienteclinico` (
  `IdExpediente` int(11) NOT NULL,
  `IdPaciente` int(11) NOT NULL,
  `IdMedico` int(11) NOT NULL,
  `IdCita` int(11) DEFAULT NULL,
  `FechaConsulta` datetime NOT NULL DEFAULT current_timestamp(),
  `Sintomas` text DEFAULT NULL,
  `Diagnostico` text DEFAULT NULL,
  `Tratamiento` text DEFAULT NULL,
  `RecetaMedica` text DEFAULT NULL,
  `NotasAdicionales` text DEFAULT NULL,
  `ProximaCita` datetime DEFAULT NULL,
  `EstadoExpediente` varchar(20) DEFAULT 'Abierto' CHECK (`EstadoExpediente` in ('Abierto','En Proceso','Cerrado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expedienteclinico`
--

-- No se incluyen expedientes clinicos de ejemplo para evitar datos sensibles.

-- --------------------------------------------------------

--
-- Table structure for table `expedienteservicios`
--

CREATE TABLE `expedienteservicios` (
  `IdExpedienteServicio` int(11) NOT NULL,
  `IdExpediente` int(11) NOT NULL,
  `IdServicio` int(11) NOT NULL,
  `Cantidad` int(11) DEFAULT 1,
  `PrecioUnitario` decimal(10,2) NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL,
  `Observaciones` varchar(250) DEFAULT NULL,
  `FechaRegistro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expedienteservicios`
--

-- Los servicios de cada expediente se generan durante una consulta.

-- --------------------------------------------------------

--
-- Table structure for table `gestorpagos`
--

CREATE TABLE `gestorpagos` (
  `IdPago` int(11) NOT NULL,
  `Folio` varchar(50) DEFAULT NULL,
  `IdCita` int(11) DEFAULT NULL,
  `IdExpediente` int(11) DEFAULT NULL,
  `IdPaciente` int(11) NOT NULL,
  `Concepto` varchar(255) DEFAULT NULL,
  `Monto` decimal(10,2) NOT NULL CHECK (`Monto` >= 0),
  `MetodoPago` varchar(50) DEFAULT NULL CHECK (`MetodoPago` in ('Efectivo','Tarjeta','Transferencia','Cheque')),
  `FechaPago` datetime DEFAULT current_timestamp(),
  `Referencia` varchar(100) DEFAULT NULL,
  `EstatusPago` varchar(20) DEFAULT 'Pendiente' CHECK (`EstatusPago` in ('Pagado','Pendiente','Cancelado','Reembolsado')),
  `Observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gestorpagos`
--

-- Los pagos se registran desde el modulo correspondiente.

-- --------------------------------------------------------

--
-- Table structure for table `gestorservicios`
--

CREATE TABLE `gestorservicios` (
  `IdServicio` int(11) NOT NULL,
  `DescripcionServicio` varchar(150) NOT NULL,
  `CostoBase` decimal(10,2) NOT NULL CHECK (`CostoBase` >= 0),
  `Categoria` varchar(100) DEFAULT NULL,
  `EspecialidadId` int(11) DEFAULT NULL,
  `Duracion` int(11) DEFAULT NULL COMMENT 'Duración en minutos',
  `Estatus` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gestorservicios`
--

INSERT INTO `gestorservicios` (`IdServicio`, `DescripcionServicio`, `CostoBase`, `Categoria`, `EspecialidadId`, `Duracion`, `Estatus`) VALUES
(1, 'Consulta general', 350.00, 'Consultas', 1, 30, 1);

-- --------------------------------------------------------

--
-- Table structure for table `reportes`
--

CREATE TABLE `reportes` (
  `IdReporte` int(11) NOT NULL,
  `TipoReporte` varchar(50) DEFAULT NULL CHECK (`TipoReporte` in ('Medico','Financiero','Citas','Inventario','Auditoria')),
  `IdPaciente` int(11) DEFAULT NULL,
  `IdMedico` int(11) DEFAULT NULL,
  `FechaGeneracion` datetime DEFAULT current_timestamp(),
  `RutaArchivo` varchar(250) DEFAULT NULL,
  `Descripcion` varchar(250) DEFAULT NULL,
  `GeneradoPor` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `secretariosmedicos`
--

CREATE TABLE `secretariosmedicos` (
  `IdRelacion` int(11) NOT NULL,
  `IdSecretario` int(11) NOT NULL,
  `IdMedico` int(11) NOT NULL,
  `FechaAsignacion` datetime DEFAULT current_timestamp(),
  `Estatus` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `secretariosmedicos`
--

-- Las asignaciones se crean desde el modulo de secretarios.

-- --------------------------------------------------------

--
-- Table structure for table `usuariossistema`
--

CREATE TABLE `usuariossistema` (
  `IdUsuario` int(11) NOT NULL,
  `Usuario` varchar(50) NOT NULL,
  `ContrasenaHash` varchar(200) NOT NULL,
  `Rol` varchar(50) NOT NULL,
  `IdMedico` int(11) DEFAULT NULL,
  `IdSecretario` int(11) DEFAULT NULL,
  `IdPaciente` int(11) DEFAULT NULL,
  `Activo` tinyint(1) DEFAULT 1,
  `Permisos` text DEFAULT NULL,
  `UltimoAcceso` datetime DEFAULT NULL,
  `FechaCreacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `usuariossistema`
--

-- Cuenta de demostracion. Contrasena: admin123
INSERT INTO `usuariossistema` (`IdUsuario`, `Usuario`, `ContrasenaHash`, `Rol`, `IdMedico`, `IdSecretario`, `IdPaciente`, `Activo`, `Permisos`, `UltimoAcceso`, `FechaCreacion`) VALUES
(1, 'admin', '$2y$10$bFxLSqidYVsvSUyFyZqf9e2/PMtQ4mfzNW8BVc1v5ssG09z8B5joO', 'Administrador', NULL, NULL, NULL, 1, '[\"dashboard\",\"pacientes\",\"medicos\",\"secretarios\",\"agenda\",\"expedientes\",\"pagos\",\"servicios\",\"reportes\",\"bitacoras\",\"especialidades\",\"usuarios\"]', NULL, CURRENT_TIMESTAMP);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bitacoraacceso`
--
ALTER TABLE `bitacoraacceso`
  ADD PRIMARY KEY (`IdBitacora`),
  ADD KEY `IX_Bitacora_Fecha` (`FechaAcceso`),
  ADD KEY `IX_Bitacora_Usuario` (`IdUsuario`);

--
-- Indexes for table `controlagenda`
--
ALTER TABLE `controlagenda`
  ADD PRIMARY KEY (`IdCita`),
  ADD KEY `IX_Cita_Fecha` (`FechaCita`),
  ADD KEY `IX_Cita_Paciente` (`IdPaciente`),
  ADD KEY `IX_Cita_Medico` (`IdMedico`),
  ADD KEY `IX_Cita_Estado` (`EstadoCita`);

--
-- Indexes for table `controlmedicos`
--
ALTER TABLE `controlmedicos`
  ADD PRIMARY KEY (`IdMedico`),
  ADD UNIQUE KEY `CedulaProfesional` (`CedulaProfesional`),
  ADD KEY `IX_Medico_Especialidad` (`EspecialidadId`),
  ADD KEY `IX_Medico_Cedula` (`CedulaProfesional`);

--
-- Indexes for table `controlpacientes`
--
ALTER TABLE `controlpacientes`
  ADD PRIMARY KEY (`IdPaciente`),
  ADD UNIQUE KEY `CURP` (`CURP`),
  ADD KEY `IX_Paciente_CURP` (`CURP`),
  ADD KEY `IX_Paciente_Nombre` (`NombreCompleto`),
  ADD KEY `IX_Paciente_Estatus` (`Estatus`);

--
-- Indexes for table `controlsecretarios`
--
ALTER TABLE `controlsecretarios`
  ADD PRIMARY KEY (`IdSecretario`),
  ADD KEY `IX_Secretario_Nombre` (`NombreCompleto`),
  ADD KEY `IX_Secretario_Estatus` (`Estatus`),
  ADD KEY `IX_Secretario_Usuario` (`IdUsuario`);

--
-- Indexes for table `especialidades`
--
ALTER TABLE `especialidades`
  ADD PRIMARY KEY (`IdEspecialidad`),
  ADD UNIQUE KEY `UQ_NombreEspecialidad` (`NombreEspecialidad`);

--
-- Indexes for table `expedienteclinico`
--
ALTER TABLE `expedienteclinico`
  ADD PRIMARY KEY (`IdExpediente`),
  ADD KEY `FK_Expediente_Cita` (`IdCita`),
  ADD KEY `IX_Expediente_Paciente` (`IdPaciente`),
  ADD KEY `IX_Expediente_Medico` (`IdMedico`),
  ADD KEY `IX_Expediente_Fecha` (`FechaConsulta`),
  ADD KEY `IX_Expediente_Estado` (`EstadoExpediente`);

--
-- Indexes for table `expedienteservicios`
--
ALTER TABLE `expedienteservicios`
  ADD PRIMARY KEY (`IdExpedienteServicio`),
  ADD KEY `FK_ExpServ_Expediente` (`IdExpediente`),
  ADD KEY `FK_ExpServ_Servicio` (`IdServicio`);

--
-- Indexes for table `gestorpagos`
--
ALTER TABLE `gestorpagos`
  ADD PRIMARY KEY (`IdPago`),
  ADD UNIQUE KEY `IX_Pago_Folio` (`Folio`),
  ADD KEY `FK_Pago_Cita` (`IdCita`),
  ADD KEY `FK_Pago_Paciente` (`IdPaciente`),
  ADD KEY `IX_Pago_Estatus` (`EstatusPago`),
  ADD KEY `IX_Pago_Fecha` (`FechaPago`),
  ADD KEY `FK_Pago_Expediente` (`IdExpediente`);

--
-- Indexes for table `gestorservicios`
--
ALTER TABLE `gestorservicios`
  ADD PRIMARY KEY (`IdServicio`),
  ADD KEY `FK_Servicio_Especialidad` (`EspecialidadId`);

--
-- Indexes for table `reportes`
--
ALTER TABLE `reportes`
  ADD PRIMARY KEY (`IdReporte`),
  ADD KEY `FK_Reporte_Paciente` (`IdPaciente`),
  ADD KEY `FK_Reporte_Medico` (`IdMedico`);

--
-- Indexes for table `secretariosmedicos`
--
ALTER TABLE `secretariosmedicos`
  ADD PRIMARY KEY (`IdRelacion`),
  ADD UNIQUE KEY `UQ_Secretario_Medico` (`IdSecretario`,`IdMedico`),
  ADD KEY `IX_SecMed_Secretario` (`IdSecretario`),
  ADD KEY `IX_SecMed_Medico` (`IdMedico`),
  ADD KEY `IX_SecMed_Estatus` (`Estatus`);

--
-- Indexes for table `usuariossistema`
--
ALTER TABLE `usuariossistema`
  ADD PRIMARY KEY (`IdUsuario`),
  ADD UNIQUE KEY `Usuario` (`Usuario`),
  ADD KEY `FK_Usuario_Medico` (`IdMedico`),
  ADD KEY `IX_Usuario_Secretario` (`IdSecretario`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bitacoraacceso`
--
ALTER TABLE `bitacoraacceso`
  MODIFY `IdBitacora` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `controlagenda`
--
ALTER TABLE `controlagenda`
  MODIFY `IdCita` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `controlmedicos`
--
ALTER TABLE `controlmedicos`
  MODIFY `IdMedico` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `controlpacientes`
--
ALTER TABLE `controlpacientes`
  MODIFY `IdPaciente` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `controlsecretarios`
--
ALTER TABLE `controlsecretarios`
  MODIFY `IdSecretario` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `especialidades`
--
ALTER TABLE `especialidades`
  MODIFY `IdEspecialidad` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expedienteclinico`
--
ALTER TABLE `expedienteclinico`
  MODIFY `IdExpediente` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expedienteservicios`
--
ALTER TABLE `expedienteservicios`
  MODIFY `IdExpedienteServicio` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gestorpagos`
--
ALTER TABLE `gestorpagos`
  MODIFY `IdPago` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gestorservicios`
--
ALTER TABLE `gestorservicios`
  MODIFY `IdServicio` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reportes`
--
ALTER TABLE `reportes`
  MODIFY `IdReporte` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `secretariosmedicos`
--
ALTER TABLE `secretariosmedicos`
  MODIFY `IdRelacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `usuariossistema`
--
ALTER TABLE `usuariossistema`
  MODIFY `IdUsuario` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bitacoraacceso`
--
ALTER TABLE `bitacoraacceso`
  ADD CONSTRAINT `FK_Bitacora_Usuario` FOREIGN KEY (`IdUsuario`) REFERENCES `usuariossistema` (`IdUsuario`);

--
-- Constraints for table `controlagenda`
--
ALTER TABLE `controlagenda`
  ADD CONSTRAINT `FK_Cita_Medico` FOREIGN KEY (`IdMedico`) REFERENCES `controlmedicos` (`IdMedico`),
  ADD CONSTRAINT `FK_Cita_Paciente` FOREIGN KEY (`IdPaciente`) REFERENCES `controlpacientes` (`IdPaciente`);

--
-- Constraints for table `controlmedicos`
--
ALTER TABLE `controlmedicos`
  ADD CONSTRAINT `FK_Medico_Especialidad` FOREIGN KEY (`EspecialidadId`) REFERENCES `especialidades` (`IdEspecialidad`);

--
-- Constraints for table `controlsecretarios`
--
ALTER TABLE `controlsecretarios`
  ADD CONSTRAINT `FK_Secretario_Usuario` FOREIGN KEY (`IdUsuario`) REFERENCES `usuariossistema` (`IdUsuario`);

--
-- Constraints for table `expedienteclinico`
--
ALTER TABLE `expedienteclinico`
  ADD CONSTRAINT `FK_Expediente_Cita` FOREIGN KEY (`IdCita`) REFERENCES `controlagenda` (`IdCita`),
  ADD CONSTRAINT `FK_Expediente_Medico` FOREIGN KEY (`IdMedico`) REFERENCES `controlmedicos` (`IdMedico`),
  ADD CONSTRAINT `FK_Expediente_Paciente` FOREIGN KEY (`IdPaciente`) REFERENCES `controlpacientes` (`IdPaciente`);

--
-- Constraints for table `expedienteservicios`
--
ALTER TABLE `expedienteservicios`
  ADD CONSTRAINT `FK_ExpServ_Expediente` FOREIGN KEY (`IdExpediente`) REFERENCES `expedienteclinico` (`IdExpediente`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_ExpServ_Servicio` FOREIGN KEY (`IdServicio`) REFERENCES `gestorservicios` (`IdServicio`);

--
-- Constraints for table `gestorpagos`
--
ALTER TABLE `gestorpagos`
  ADD CONSTRAINT `FK_Pago_Cita` FOREIGN KEY (`IdCita`) REFERENCES `controlagenda` (`IdCita`),
  ADD CONSTRAINT `FK_Pago_Expediente` FOREIGN KEY (`IdExpediente`) REFERENCES `expedienteclinico` (`IdExpediente`),
  ADD CONSTRAINT `FK_Pago_Paciente` FOREIGN KEY (`IdPaciente`) REFERENCES `controlpacientes` (`IdPaciente`);

--
-- Constraints for table `gestorservicios`
--
ALTER TABLE `gestorservicios`
  ADD CONSTRAINT `FK_Servicio_Especialidad` FOREIGN KEY (`EspecialidadId`) REFERENCES `especialidades` (`IdEspecialidad`);

--
-- Constraints for table `reportes`
--
ALTER TABLE `reportes`
  ADD CONSTRAINT `FK_Reporte_Medico` FOREIGN KEY (`IdMedico`) REFERENCES `controlmedicos` (`IdMedico`),
  ADD CONSTRAINT `FK_Reporte_Paciente` FOREIGN KEY (`IdPaciente`) REFERENCES `controlpacientes` (`IdPaciente`);

--
-- Constraints for table `secretariosmedicos`
--
ALTER TABLE `secretariosmedicos`
  ADD CONSTRAINT `FK_SecMed_Medico` FOREIGN KEY (`IdMedico`) REFERENCES `controlmedicos` (`IdMedico`),
  ADD CONSTRAINT `FK_SecMed_Secretario` FOREIGN KEY (`IdSecretario`) REFERENCES `controlsecretarios` (`IdSecretario`);

--
-- Constraints for table `usuariossistema`
--
ALTER TABLE `usuariossistema`
  ADD CONSTRAINT `FK_Usuario_Medico` FOREIGN KEY (`IdMedico`) REFERENCES `controlmedicos` (`IdMedico`),
  ADD CONSTRAINT `FK_Usuario_Secretario` FOREIGN KEY (`IdSecretario`) REFERENCES `controlsecretarios` (`IdSecretario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
