# Sistema de Gestión Clínica

Aplicación web para administrar los procesos principales de una clínica: pacientes, personal médico, citas, expedientes clínicos, servicios, pagos, reportes y bitácoras de acceso.

Desarrollé este proyecto como parte de mi formación en Ingeniería en Tecnologías de la Información e Innovación Digital. Mi objetivo fue integrar una interfaz web responsiva con un backend en PHP y una base de datos relacional, además de practicar autenticación, sesiones, roles y operaciones CRUD.

![Vista principal del sistema](imagenes/admin_dashboard_1764468974580.png)

## Funcionalidades

- Inicio de sesión y registro de usuarios.
- Control de acceso mediante roles y permisos por módulo.
- Panel principal con indicadores y gráficas.
- Gestión de pacientes, médicos, secretarios y especialidades.
- Agenda de citas con validación de horarios.
- Apertura, actualización y cierre de expedientes clínicos.
- Catálogo de servicios y registro de pagos.
- Generación de reportes y exportación de información.
- Bitácora de accesos y acciones realizadas.
- Diseño adaptable para computadoras y dispositivos móviles.

## Tecnologías utilizadas

| Área | Tecnologías |
| --- | --- |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5 |
| Backend | PHP 8.2 y API basada en respuestas JSON |
| Base de datos | MariaDB 10.4 / MySQL |
| Librerías | Font Awesome, SweetAlert2, Anime.js y ApexCharts |
| Entorno local | Apache y XAMPP |

## Arquitectura

Organicé el sistema en tres capas sencillas:

1. **Presentación:** las vistas, estilos y controladores JavaScript muestran la interfaz y realizan peticiones al servidor.
2. **Lógica:** los endpoints PHP validan la solicitud, aplican las reglas del sistema y devuelven JSON.
3. **Datos:** MariaDB almacena usuarios, pacientes, citas, expedientes, pagos y el resto de las entidades.

El flujo general es: `interfaz → petición HTTP → endpoint PHP → base de datos → respuesta JSON → actualización de la interfaz`.

## Requisitos

- XAMPP con Apache, PHP 8.2 o una versión compatible y MariaDB/MySQL.
- Navegador web moderno.
- Git, únicamente si se desea clonar el repositorio.
- Conexión a internet para cargar las librerías del frontend alojadas en CDN.

## Instalación local

1. Clona el repositorio dentro de la carpeta `htdocs` de XAMPP:

   ```bash
   git clone https://github.com/FabiRamiro/Farmacia.git
   ```

2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.

3. Abre `http://localhost/phpmyadmin`, crea una base de datos llamada `db_simi` con codificación `utf8mb4` e importa el archivo [`assets/db/db_Simi.sql`](assets/db/db_Simi.sql).

4. La conexión incluida utiliza los valores predeterminados de XAMPP:

   ```text
   servidor: localhost
   usuario: root
   contraseña: vacía
   base de datos: db_simi
   ```

   Si tu entorno usa otros datos, configura las variables `DB_HOST`, `DB_USER`, `DB_PASSWORD` y `DB_NAME`, o ajusta [`config/database.php`](config/database.php).

5. Abre la aplicación en el navegador:

   ```text
   http://localhost/Farmacia/
   ```

6. Para la demostración inicial puedes utilizar:

   ```text
   Usuario: admin
   Contraseña: admin123
   ```

   Esta cuenta existe solo para facilitar la evaluación local. En un despliegue real se debe cambiar o eliminar inmediatamente.

## Estructura del proyecto

```text
Farmacia/
├── assets/
│   ├── css/             # Estilos generales y por módulo
│   ├── db/              # Esquema y datos mínimos de demostración
│   ├── img/             # Recursos gráficos de la aplicación
│   └── js/              # Controladores y utilidades del frontend
├── config/              # Conexión a la base de datos
├── imagenes/            # Capturas utilizadas en la documentación
├── php/                 # Endpoints organizados por módulo
├── views/               # Pantallas y componentes reutilizables
└── index.html            # Pantalla de acceso y registro
```

## Capturas

### Panel administrativo

![Dashboard administrativo](imagenes/admin_dashboard_1764468974580.png)

### Gestión de agenda

![Agenda administrativa](imagenes/admin_agenda_1764469038304.png)

### Expedientes del médico

![Expedientes clínicos](imagenes/doctor_expedientes_1764469214365.png)

## Documentación

- [Manual técnico](manual_tecnico.pdf): arquitectura, base de datos, módulos y endpoints.
- [Manual de usuario](manual_usuario.pdf): instrucciones de acceso y uso de las funciones principales.
- [Modelo entidad-relación](Modelo%20ER.pdf): representación gráfica de las tablas y sus relaciones.
- [Videos demostrativos](https://www.youtube.com/playlist?list=PLv8NIj5RCNQ0Zgks0mBrmWGBVK3BKND7s): recorrido en video por el proyecto.

## Aspectos que reforcé con este proyecto

- Separación de responsabilidades entre interfaz, servidor y base de datos.
- Modelado de una base de datos relacional con llaves primarias y foráneas.
- Consumo de endpoints PHP mediante JavaScript asíncrono.
- Manejo de sesiones, contraseñas con hash y permisos por usuario.
- Construcción de módulos CRUD y validación de formularios.
- Diseño de una interfaz responsiva y reutilización de componentes.

## Mejoras futuras

- Migrar todas las consultas restantes a sentencias preparadas.
- Incorporar protección CSRF y una política CORS más restrictiva.
- Agregar pruebas automatizadas para los endpoints y las reglas de negocio.
- Separar la configuración por ambientes mediante un archivo `.env`.
- Reemplazar los recursos de marca utilizados con fines académicos por una identidad visual propia.

## Autor

**Osvaldo Fabian Ramiro Balboa**<br>
Estudiante de Ingeniería en Tecnologías de la Información e Innovación Digital.

---

Los nombres y logotipos de terceros pertenecen a sus respectivos propietarios. Su uso en este repositorio es únicamente académico y no implica afiliación, patrocinio ni uso comercial.
