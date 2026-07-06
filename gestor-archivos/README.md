# Módulo de Gestión de Archivos con Seguridad y POO en PHP

## 1. Descripción del sistema

Este proyecto es un módulo web que permite **subir**, **listar** y **eliminar**
archivos (PDF, JPG, PNG) desde el navegador. Toda la lógica de negocio está
encapsulada en una clase PHP (`GestorArchivos`), siguiendo el paradigma de
Programación Orientada a Objetos (POO). El sistema aplica múltiples medidas de
seguridad para evitar los riesgos típicos del manejo de archivos en la web
(subida de archivos maliciosos, path traversal, colisión de nombres, etc.).

**Estructura del proyecto:**

```
gestor-archivos/
├── index.php            → Formulario de subida + listado de archivos
├── subir.php             → Procesa la subida (usa GestorArchivos)
├── eliminar.php          → Procesa la eliminación (usa GestorArchivos)
├── GestorArchivos.php    → Clase PHP con toda la lógica
├── style.css             → Estilos de la interfaz
├── README.md             → Este archivo
└── uploads/              → Carpeta protegida donde se guardan los archivos
    ├── .htaccess         → Bloquea la ejecución de scripts subidos
    └── index.php         → Bloquea el listado directo del directorio
```

## 2. Instrucciones de uso

1. Copia la carpeta `gestor-archivos` a tu servidor local (XAMPP, WAMP,
   Laragon, etc.) dentro de la carpeta pública (`htdocs`, `www`).
2. Asegúrate de que la carpeta `uploads/` tenga permisos de escritura.
3. Abre en el navegador: `http://localhost/gestor-archivos/index.php`.
4. Para **subir** un archivo: selecciona un PDF, JPG o PNG (máximo 5 MB) y
   presiona "Subir archivo".
5. Para **descargar** un archivo: usa el botón "Descargar" en la tabla.
6. Para **eliminar** un archivo: presiona "Eliminar" y confirma la acción.

## 3. Explicación breve de la clase utilizada

La clase `GestorArchivos` recibe en su constructor la ruta de la carpeta
donde se guardarán los archivos y expone tres métodos principales:

- **`subir($archivo)`**: valida el archivo recibido desde `$_FILES` (tamaño,
  extensión y tipo MIME real), lo renombra de forma única y lo guarda en el
  directorio protegido. Devuelve un arreglo con el resultado (`success` y
  `message`).
- **`listar()`**: recorre el directorio de archivos y devuelve un arreglo con
  el nombre original, tamaño formateado (KB/MB) y fecha de subida de cada
  archivo, listo para mostrarse en la interfaz.
- **`eliminar($nombre)`**: valida que el nombre recibido no intente escapar
  del directorio permitido (protección contra *path traversal*) y elimina el
  archivo de forma segura.

Los scripts `index.php`, `subir.php` y `eliminar.php` únicamente instancian
la clase y muestran/redirigen según el resultado; **no contienen lógica de
negocio propia**, todo pasa por la clase.

## 4. Medidas de seguridad aplicadas

| Medida | ¿Dónde se aplica? |
|---|---|
| **Validación de extensión** (`pdf`, `jpg`, `jpeg`, `png`) | `GestorArchivos::subir()` |
| **Validación del tipo MIME real** con `finfo_file()` (no se confía en el MIME enviado por el navegador) | `GestorArchivos::subir()` |
| **Límite de tamaño** (5 MB) | `GestorArchivos::subir()` |
| **Renombrado único del archivo** (`uniqid()` + nombre sanitizado) para evitar colisiones y ocultar el nombre original en el sistema de archivos | `GestorArchivos::subir()` |
| **Sanitización del nombre original** (solo letras, números, guiones y puntos) | `GestorArchivos::sanitizarNombre()` |
| **Prevención de path traversal** al eliminar: se usa `basename()` y se compara la ruta real (`realpath()`) contra el directorio permitido | `GestorArchivos::eliminar()` |
| **Bloqueo de ejecución de archivos subidos** mediante `.htaccess` (deniega `.php`, `.pl`, `.py`, etc. dentro de `uploads/`) y `chmod 0644` al guardar | `uploads/.htaccess` |
| **Bloqueo de listado del directorio** de subidas (`Options -Indexes` + `uploads/index.php`) | `uploads/` |
| **Protección CSRF** en el formulario de eliminación mediante un token de sesión validado con `hash_equals()` | `index.php` / `eliminar.php` |
| **Validación del método HTTP** (solo se aceptan peticiones `POST` en `subir.php` y `eliminar.php`) | `subir.php` / `eliminar.php` |
| **Escape de salida** con `htmlspecialchars()` en todo dato mostrado en pantalla, para evitar XSS | `index.php` |

## 5. Video de presentación

Grabar un video de 2 a 4 minutos mostrando:
1. Subida de un archivo.
2. Listado de archivos (nombre, tamaño, fecha).
3. Eliminación de un archivo.
4. Explicación verbal de las medidas de seguridad de la tabla anterior.
5. Un breve recorrido por el código de la clase `GestorArchivos`.
