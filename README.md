# Manual de Instalación y Configuración - Saint Patrick School

Este documento contiene las instrucciones para desplegar la aplicación Web de Gestión de Listas de Útiles de la institución **Saint Patrick School**.

---

## Esetructura

saint-patrick-utiles/
├── assets/
│   ├── favicon.ico
│   └── img/            # Logos (JPG, PNG, SVG)
├── config/
│   ├── database.php
│   ├── session.php
│   └── upload.php
├── css/
│   └── styles/
│       └── index.css
├── js/
│   └── index.js
├── views/
│   ├── 404.php
│   ├── login.php
│   ├── dashboard.php
│   ├── usuarios.php
│   ├── registro_entrega.php
│   └── detalle_entrega.php
├── .htaccess
├── index.php
└── manual.md

## 1. Requisitos del Sistema
* **Servidor Web:** Apache / Nginx (XAMPP, WAMP, Laragon o servidor Linux).
* **PHP:** Versión 8.0 o superior.
* **Gestor de Dependencias:** Composer (para la lectura y procesamiento de libros de Excel).
* **Base de Datos:** MySQL / MariaDB versión 5.7+ o 8.0+.
* **Extensiones PHP Requeridas:** `pdo_mysql`, `openssl`, `mbstring`, `gd` (o `gd2`), `zip` y `fileinfo`.

---

## 2. Instrucciones de Instalación

1. **Clonar/Copiar Archivos:**
   Coloque la carpeta del proyecto en el directorio raíz de su servidor web (ej. `htdocs/saint-patrick/`).

2. **Configuración de Base de Datos:**
   * Inicie su gestor de MySQL (phpMyAdmin, DBeaver, CLI).
   * Importe el archivo `schema.sql` suministrado.
   ```bash
   mysql -u usuario -p < schema.sql

## 3. Estructura de Recurso de Imágenes y Logotipos
Todos los activos visuales de la institución deben colocarse en el directorio `assets/img/`:
* `favicon.ico`: Icono de pestaña del navegador.
* `logo.svg` / `logo.png` / `logo.jpg`: Logotipo oficial utilizado en el formulario de acceso, la barra de navegación y la página de error 404.

---

## 4. Gestión de Errores 404
* La redirección está controlada mediante el archivo `.htaccess` mediante la regla `ErrorDocument 404 /404.php`.
* Si un usuario intenta acceder a una ruta inexistente, el sistema lo redirigirá a la plantilla personalizada `404.php`.
* La página `404.php` detecta automáticamente si el usuario tiene una sesión activa para adaptar el botón de retorno directamente al **Dashboard** o al **Login**.

---

## 5. Modificación del Diseño de la Página 404
Para editar el contenido de la página 404:
1. Abra `404.php`.
2. Modifique las variables superiores `$school_name`, `$logo_path` o los mensajes de texto dentro del contenedor HTML.

---

## 6. Configuración del Entorno PHP (XAMPP)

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