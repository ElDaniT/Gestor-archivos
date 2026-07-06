<?php
session_start();
require_once __DIR__ . '/GestorArchivos.php';

$gestor  = new GestorArchivos(__DIR__ . '/uploads');
$archivos = $gestor->listar();


$mensaje     = $_SESSION['mensaje']      ?? null;
$tipoMensaje = $_SESSION['tipo_mensaje'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Devuelve el badge HTML según la extensión del archivo.
 */
function badgeTipo(string $nombre): string {
    $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    $clases = ['pdf' => 'badge-pdf', 'jpg' => 'badge-jpg', 'jpeg' => 'badge-jpeg', 'png' => 'badge-png'];
    $clase  = $clases[$ext] ?? 'badge-pdf';
    return '<span class="file-type-badge ' . $clase . '">' . htmlspecialchars(strtoupper($ext)) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Módulo web para subir, listar y eliminar archivos de forma segura usando PHP orientado a objetos.">
    <title>Gestor de Archivos — POO PHP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <span class="header-icon">📁</span>
        <h1>Módulo de Gestión de Archivos</h1>
        <p>Subida, listado y eliminación segura de archivos &mdash; POO en PHP</p>
    </header>

    <nav>
        <a href="#subir">⬆️ Subir archivo</a>
        <a href="#listado">📋 Ver archivos</a>
    </nav>

    <main>

        <?php if ($mensaje): ?>
            <p class="mensaje mensaje-<?php echo htmlspecialchars($tipoMensaje); ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </p>
        <?php endif; ?>

        <!-- ── SECCIÓN: SUBIR ─────────────────────────────────────── -->
        <section id="subir">
            <h2>⬆Subir un archivo nuevo</h2>

            <form action="subir.php" method="POST" enctype="multipart/form-data"
                  class="form-upload" id="form-subir">

                <div>
                    <label for="archivo">Selecciona o arrastra un archivo:</label>

                    <!-- Zona visual de carga -->
                    <div class="file-drop-zone" id="drop-zone" onclick="document.getElementById('archivo').click()">
                        <span class="drop-icon">☁️</span>
                        <span class="drop-text">Haz clic o arrastra aquí tu archivo</span>
                        <span class="drop-hint">PDF, JPG o PNG · Máximo 5 MB</span>
                    </div>

                    <!-- Input real (oculto) -->
                    <input type="file" id="archivo" name="archivo"
                           accept=".pdf,.jpg,.jpeg,.png" required>

                    <!-- Nombre del archivo seleccionado -->
                    <p id="file-name-display"></p>
                </div>

                <button type="submit" class="btn btn-primario" id="btn-subir">
                    ⬆️ Subir archivo
                </button>
            </form>
        </section>

        <!-- ── SECCIÓN: LISTADO ───────────────────────────────────── -->
        <section id="listado">
            <h2>Archivos subidos</h2>

            <?php if (empty($archivos)): ?>
                <div class="empty-state">
                    <span class="empty-icon">🗂️</span>
                    <p>Aún no hay archivos subidos. ¡Sube el primero!</p>
                </div>

            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Nombre</th>
                                <th>Tamaño</th>
                                <th>Fecha de subida</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($archivos as $archivo): ?>
                                <tr>
                                    <td><?php echo badgeTipo($archivo['nombre_mostrado']); ?></td>
                                    <td><?php echo htmlspecialchars($archivo['nombre_mostrado']); ?></td>
                                    <td><?php echo htmlspecialchars($archivo['tamano']); ?></td>
                                    <td><?php echo htmlspecialchars($archivo['fecha']); ?></td>
                                    <td class="acciones">
                                        <a class="btn btn-descargar"
                                           href="uploads/<?php echo urlencode($archivo['nombre_guardado']); ?>"
                                           download="<?php echo htmlspecialchars($archivo['nombre_mostrado']); ?>">
                                            ⬇️ Descargar
                                        </a>
                                        <form action="eliminar.php" method="POST"
                                              onsubmit="return confirm('¿Seguro que deseas eliminar «<?php echo htmlspecialchars($archivo['nombre_mostrado'], ENT_QUOTES); ?>»?');">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="nombre"
                                                   value="<?php echo htmlspecialchars($archivo['nombre_guardado']); ?>">
                                            <button type="submit" class="btn btn-eliminar">
                                                🗑️ Eliminar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <footer>
        <p>Actividad de Aprendizaje Práctico-Experimental &mdash; Seguridad y vulnerabilidades &mdash; POO en PHP</p>
    </footer>

    <script>
    // ── Zona de drop de archivos
    const dropZone   = document.getElementById('drop-zone');
    const fileInput  = document.getElementById('archivo');
    const fileNameEl = document.getElementById('file-name-display');
    const btnSubir   = document.getElementById('btn-subir');

    // Mostrar nombre al elegir archivo
    fileInput.addEventListener('change', function () {
        if (this.files.length > 0) {
            fileNameEl.textContent = '📎 ' + this.files[0].name;
            dropZone.style.borderColor = '#6c63ff';
        } else {
            fileNameEl.textContent = '';
        }
    });

    // Drag & drop visual
    ['dragenter', 'dragover'].forEach(event => {
        dropZone.addEventListener(event, e => {
            e.preventDefault();
            dropZone.classList.add('drag-over');
        });
    });

    ['dragleave', 'drop'].forEach(event => {
        dropZone.addEventListener(event, e => {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
        });
    });

    dropZone.addEventListener('drop', e => {
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            fileNameEl.textContent = '📎 ' + files[0].name;
            dropZone.style.borderColor = '#6c63ff';
        }
    });

    // Estado de carga al enviar 
    document.getElementById('form-subir').addEventListener('submit', function () {
        btnSubir.textContent = '⏳ Subiendo…';
        btnSubir.disabled = true;
    });

    // ── Auto-scroll al mensaje flash 
    const msg = document.querySelector('.mensaje');
    if (msg) {
        msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    </script>

</body>
</html>
