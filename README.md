# 📚 Manual de Instalación y Configuración - APPUTIL (Saint Patrick School)

Este documento contiene las instrucciones y especificaciones técnicas para desplegar la aplicación Web de **Gestión de Recepción de Útiles Escolares** de la institución **Saint Patrick School**.

---

## 📁 Estructura Real del Proyecto

```text
APPUTIL/
├── assets/
│   ├── css/
│   │   ├── index.css
│   │   └── login.css
│   ├── img/
│   │   └── logo.png
│   └── js/
│       └── index.js
├── config/
│   ├── database.php          # Conexión PDO a MySQL/MariaDB
│   ├── session.php           # Autenticación, control de accesos y contraseñas
│   └── upload.php           # Procesamiento de formularios y acciones del sistema
├── vendor/                   # Dependencias de Composer (PHPSpreadsheet, etc.)
├── views/
│   ├── 404.php              # Página personalizada de error 404
│   ├── dashboard.php        # Métricas, gráficos (Chart.js) y listado de recepciones
│   ├── detalle.php          # Control individual y detalle de entrega de útiles
│   ├── listas.php           # Gestión y configuración de listas escolares por curso
│   ├── login.php            # Inicio de sesión de usuarios
│   ├── obtener_comprobante.php # Generación de recibos/comprobantes de entrega
│   ├── perfil.php           # Mi perfil y cambio de contraseña
│   ├── registro.php         # Formulario de registro y recepción de útiles
│   └── usuarios.php         # Gestión CRUD de usuarios y roles
├── .htaccess                # Redirecciones y URLs amigables
├── composer.json            # Configuración de dependencias de Composer
├── composer.lock            # Registro de versiones fijas de paquetes
├── index.php                # Enrutador principal del sistema
├── README.md                # Documentación del proyecto
├── schema.sql               # Script DDL original de la base de datos
└── schema_v2.sql            # Script DDL actualizado de la base de datos
```

## 1. ⚙️ Requisitos del Sistema
* **Servidor Web:** Apache 2.4+ con módulo `mod_rewrite` activo (XAMPP, WAMP, Laragon o servidor Linux).
* **PHP:** Versión 8.0 o superior.
* **Gestor de Dependencias:** [Composer](https://getcomposer.org/) (utilizado para la lectura e importación de libros de Excel).
* **Base de Datos:** MySQL 5.7+ / 8.0+ o MariaDB 10.4+.
* **Extensiones PHP Requeridas:** `pdo_mysql`, `openssl`, `mbstring`, `gd`, `zip` y `fileinfo`[cite: 9].

---

## 2. 🗄️ Estructura de la Base de Datos (`saint_patrick_school`)

El sistema opera sobre el esquema relacional definido en **`schema_v2.sql`**:

* **`roles`**: Niveles de acceso del sistema (`admin`, `teacher`).
* **`usuarios`**: Personal administrativo y docente con contraseñas encriptadas mediante BCRYPT (`password_hash`).
* **`cursos`**: Grados o niveles educativos institucionales ordenados de forma secuencial.
* **`padres`**: Datos de contacto del representante legal/tutor.
* **`estudiantes`**: Alumnos vinculados a su respectivo curso y representante.
* **`items_catalogo`**: Catálogo unificado de materiales y útiles.
* **`listas_curso`**: Plantillas de requerimientos de útiles definidos por cada grado escolar[cite: 8].
* **`recepcion_listas`**: Cabecera de la entrega (registra `usuario_recepciona_id`, fecha y estado general)[cite: 8].
* **`detalle_recepcion`**: Desglose de ítems entregados y faltantes por estudiante[cite: 8].

---

## 3. 🚀 Instrucciones de Instalación y Despliegue

### Paso 1: Ubicación e Instalación de Dependencias
1. Copia la carpeta `APPUTIL` dentro del directorio público de tu servidor web (ej. `C:/xampp/htdocs/APPUTIL/`).
2. Si requieres regenerar el *autoloader* o actualizar paquetes de Composer, ejecuta desde la consola en la raíz del proyecto:
   ```bash
   composer install

### Paso 2: Importación de la Base de Datos
1. Inicia tu servicio de MySQL / MariaDB.
2. Crea la base de datos e importa el script **`schema_v2.sql`**:
   ```bash
   mysql -u usuario -p < schema_v2.sql

### Paso 3: Configuración de Conexión
Asegúrate de que las credenciales en `config/database.php` correspondan a tu entorno local:
```PHP
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'saint_patrick_school');
   define('DB_USER', 'root');
   define('DB_PASS', '');
```
---
## 4. 🔑 Cuentas y Accesos de Prueba

El script de la base de datos crea por defecto dos cuentas de acceso iniciales:

| Rol | Correo Electrónico | Contraseña por Defecto |
| :--- | :--- | :--- |
| **Administrador** | `admin@saintpatrick.edu.ec` | `admin` |
| **Profesor Guía** | `teacher@saintpatrick.edu.ec` | `teacher` |

---

## 5. 🛠️ Configuración Recomendada de PHP (`php.ini`)

Para permitir el procesamiento del archivo de listas de útiles (`BD_listas_26-27.xlsm` / `.xlsx`), es indispensable activar las extensiones necesarias en PHP:

1. Abre el **XAMPP Control Panel**.
2. En la línea de Apache, haz clic en el botón **Config** y selecciona **`php.ini`**.
3. Busca las siguientes líneas y asegúrate de quitar el punto y coma `;` al inicio para activarlas:
   ```ini
   extension=gd
   extension=zip
   extension=fileinfo
   extension=pdo_mysql
   extension=mbstring

## 6. Gestión de Errores 404
* La redirección está controlada mediante el archivo `.htaccess` mediante la regla `ErrorDocument 404 /404.php`.
* Si un usuario intenta acceder a una ruta inexistente, el sistema lo redirigirá a la plantilla personalizada `404.php`.
* La página `404.php` detecta automáticamente si el usuario tiene una sesión activa para adaptar el botón de retorno directamente al **Dashboard** o al **Login**.

---

## 7. Modificación del Diseño de la Página 404
Para editar el contenido de la página 404:
1. Abra `404.php`.
2. Modifique las variables superiores `$school_name`, `$logo_path` o los mensajes de texto dentro del contenedor HTML.

---
