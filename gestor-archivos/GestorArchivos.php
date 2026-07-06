<?php
/**
 * Clase encargada de administrar los archivos que se suben al sistema.
 * Aquí se encuentran las funciones para subir, listar y eliminar archivos,
 * aplicando las validaciones necesarias para mejorar la seguridad.
 */
class GestorArchivos
{
    /** Directorio donde se guardarán los archivos. */
    private $directorio;

    /** Extensiones de archivos que el sistema permite subir. */
    private $extensionesPermitidas = ['pdf', 'jpg', 'jpeg', 'png'];

    /** Tipos MIME permitidos para verificar que el archivo sea válido. */
    private $mimesPermitidos = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];

    /** Tamaño máximo permitido para cada archivo (5 MB). */
    private $tamanoMaximo = 5242880;

    /**
     * Constructor de la clase.
     * Crea el directorio si todavía no existe y guarda su ruta.
     */
    public function __construct($directorio)
    {
        // Verifica si la carpeta existe; en caso contrario la crea.
        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }

        // Guarda la ruta del directorio para utilizarla en los demás métodos.
        $this->directorio = rtrim(realpath($directorio), DIRECTORY_SEPARATOR);
    }

    /**
     * Permite subir un archivo validando que cumpla con los requisitos establecidos.
     *
     * @param array $archivo Archivo recibido desde el formulario.
     * @return array Resultado de la operación.
     */
    public function subir($archivo)
    {
        // Comprueba que el archivo se haya cargado correctamente.
        if (!isset($archivo['error']) || $archivo['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'No se seleccionó ningún archivo válido o ocurrió un error en la subida.'];
        }

        // Verifica que el tamaño del archivo no supere el límite permitido.
        if ($archivo['size'] > $this->tamanoMaximo) {
            return ['success' => false, 'message' => 'El archivo supera el tamaño máximo permitido (5 MB).'];
        }

        // Obtiene el nombre y la extensión del archivo para validarlos.
        $nombreOriginal = basename($archivo['name']);
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

        if (!in_array($extension, $this->extensionesPermitidas, true)) {
            return ['success' => false, 'message' => 'Extensión no permitida. Solo se aceptan: ' . implode(', ', $this->extensionesPermitidas) . '.'];
        }

        // Verifica el tipo MIME real del archivo.
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeReal = finfo_file($finfo, $archivo['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeReal, $this->mimesPermitidos, true)) {
            return ['success' => false, 'message' => 'El tipo de archivo detectado (' . htmlspecialchars($mimeReal) . ') no está permitido.'];
        }

        // Genera un nombre seguro para evitar conflictos entre archivos.
        $nombreSanitizado = $this->sanitizarNombre($nombreOriginal);
        $nombreFinal = uniqid('', false) . '_' . $nombreSanitizado;
        $rutaDestino = $this->directorio . DIRECTORY_SEPARATOR . $nombreFinal;

        // Guarda el archivo en el directorio correspondiente.
        if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
            return ['success' => false, 'message' => 'No se pudo guardar el archivo en el servidor.'];
        }

        // Asigna permisos de lectura y escritura adecuados al archivo.
        chmod($rutaDestino, 0644);

        return ['success' => true, 'message' => 'Archivo "' . htmlspecialchars($nombreOriginal) . '" subido correctamente.'];
    }

    /**
     * Obtiene la lista de archivos almacenados.
     *
     * @return array Información de los archivos.
     */
    public function listar()
    {
        $archivos = [];
        $items = scandir($this->directorio);

        // Recorre todos los elementos encontrados en el directorio.
        foreach ($items as $item) {

            $rutaCompleta = $this->directorio . DIRECTORY_SEPARATOR . $item;

            // Ignora carpetas y archivos que no deben mostrarse.
            if (!is_file($rutaCompleta) || $item[0] === '.' || $item === 'index.php') {
                continue;
            }

            // Separa el identificador del nombre original para mostrarlo al usuario.
            $partes = explode('_', $item, 2);
            $nombreMostrado = isset($partes[1]) ? $partes[1] : $item;

            $archivos[] = [
                'nombre_guardado' => $item,
                'nombre_mostrado' => $nombreMostrado,
                'tamano'          => $this->formatearTamano(filesize($rutaCompleta)),
                'fecha'           => date('d/m/Y H:i', filemtime($rutaCompleta)),
            ];
        }

        // Ordena los archivos del más reciente al más antiguo.
        $directorio = $this->directorio;

        usort($archivos, function ($a, $b) use ($directorio) {
            return filemtime($directorio . DIRECTORY_SEPARATOR . $b['nombre_guardado'])
                 - filemtime($directorio . DIRECTORY_SEPARATOR . $a['nombre_guardado']);
        });

        return $archivos;
    }

    /**
     * Elimina un archivo del sistema verificando que la ruta sea válida.
     *
     * @param string $nombre Nombre del archivo.
     * @return array Resultado de la operación.
     */
    public function eliminar($nombre)
    {
        // Obtiene únicamente el nombre del archivo.
        $nombreSeguro = basename($nombre);

        if ($nombreSeguro === '' || $nombreSeguro !== $nombre) {
            return ['success' => false, 'message' => 'Nombre de archivo no válido.'];
        }

        $rutaCandidata = $this->directorio . DIRECTORY_SEPARATOR . $nombreSeguro;
        $rutaReal = realpath($rutaCandidata);

        // Verifica que el archivo pertenezca al directorio permitido.
        if ($rutaReal === false || strpos($rutaReal, $this->directorio) !== 0) {
            return ['success' => false, 'message' => 'Acceso denegado: ruta de archivo no permitida.'];
        }

        // Comprueba que el archivo exista antes de eliminarlo.
        if (!is_file($rutaReal)) {
            return ['success' => false, 'message' => 'El archivo no existe.'];
        }

        // Elimina el archivo del servidor.
        if (!unlink($rutaReal)) {
            return ['success' => false, 'message' => 'No se pudo eliminar el archivo.'];
        }

        return ['success' => true, 'message' => 'Archivo eliminado correctamente.'];
    }

    /**
     * Limpia el nombre del archivo eliminando caracteres no permitidos.
     */
    private function sanitizarNombre($nombre)
    {
        $nombre = str_replace(' ', '_', $nombre);
        $nombre = preg_replace('/[^A-Za-z0-9_\-.]/', '', $nombre);

        // Si el nombre queda vacío, asigna uno por defecto.
        return $nombre === '' ? 'archivo' : substr($nombre, 0, 100);
    }

    /**
     * Convierte el tamaño del archivo a un formato más fácil de leer.
     */
    private function formatearTamano($bytes)
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' bytes';
    }
}