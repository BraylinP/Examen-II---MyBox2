<?php
	//Inicio la sesión
	session_start();
	require_once('codigos/conexion.inc');

	//Utiliza los datos de sesion comprueba que el usuario este autenticado
	if($_SESSION["autenticado"] != "SI") {
		header("Location: index.php");
		exit(); //fin del scrip
	}

	// Obtener ID del usuario desde la BD
	$username = $_SESSION["usuario"];
	$sql_usuario = "SELECT id_usuario FROM usuarios WHERE username = ?";
	$stmt = mysqli_prepare($conex, $sql_usuario);
	mysqli_stmt_bind_param($stmt, "s", $username);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
	$usuario_data = mysqli_fetch_assoc($result);
	$id_usuario = $usuario_data['id_usuario'];

	// Obtener carpeta actual (ID de carpeta)
	$id_carpeta_actual = isset($_GET['id_carpeta']) ? intval($_GET['id_carpeta']) : NULL;

	// Función para obtener el icono según la extensión
	function obtenerIcono($nombre_archivo, $es_directorio) {
		if($es_directorio) {
			return '📁'; // Icono de carpeta
		}

		$extension = strtolower(pathinfo($nombre_archivo, PATHINFO_EXTENSION));

		switch($extension) {
			case 'pdf':
				return '📄';
			case 'doc':
			case 'docx':
				return '📝';
			case 'xls':
			case 'xlsx':
				return '📊';
			case 'ppt':
			case 'pptx':
				return '📽️';
			case 'jpg':
			case 'jpeg':
			case 'png':
			case 'gif':
			case 'bmp':
				return '🖼️';
			case 'mp3':
			case 'wav':
			case 'ogg':
				return '🎵';
			case 'mp4':
			case 'avi':
			case 'mkv':
				return '🎬';
			case 'zip':
			case 'rar':
			case '7z':
				return '📦';
			case 'txt':
				return '📃';
			default:
				return '📎';
		}
	}

	// Función para convertir bytes a MB
	function bytesToMB($bytes) {
		return round($bytes / (1024 * 1024), 2);
	}

	// Función para obtener la ruta de navegación (breadcrumb)
	function obtenerBreadcrumb($conex, $id_carpeta) {
		$ruta = array();
		$carpeta_id = $id_carpeta;

		while($carpeta_id != NULL) {
			$sql = "SELECT id_carpeta, nombre_carpeta, id_carpeta_padre FROM carpetas WHERE id_carpeta = ?";
			$stmt = mysqli_prepare($conex, $sql);
			mysqli_stmt_bind_param($stmt, "i", $carpeta_id);
			mysqli_stmt_execute($stmt);
			$result = mysqli_stmt_get_result($stmt);
			$carpeta = mysqli_fetch_assoc($result);

			if($carpeta) {
				array_unshift($ruta, $carpeta);
				$carpeta_id = $carpeta['id_carpeta_padre'];
			} else {
				break;
			}
		}

		return $ruta;
	}

	// Obtener tipo de documento legible
	function obtenerTipoDocumento($extension, $tipo_mime) {
		$extension = strtolower($extension);
		switch($extension) {
			case 'pdf':
				return 'PDF';
			case 'doc':
			case 'docx':
				return 'Word';
			case 'xls':
			case 'xlsx':
				return 'Excel';
			case 'ppt':
			case 'pptx':
				return 'PowerPoint';
			case 'jpg':
			case 'jpeg':
			case 'png':
			case 'gif':
			case 'bmp':
				return 'Imagen';
			case 'mp3':
			case 'wav':
			case 'ogg':
				return 'Audio';
			case 'mp4':
			case 'avi':
			case 'mkv':
				return 'Video';
			case 'zip':
			case 'rar':
			case '7z':
				return 'Archivo comprimido';
			case 'txt':
				return 'Texto';
			default:
				return strtoupper($extension);
		}
	}
?>
<!doctype html>
<html>
<head>
	<?php include_once('partes/encabe.inc'); ?>
    <title>Ingreso al Sitio</title>
</head>
<body class="container cuerpo">
	<header class="row">
        <div class="row">
        	<div class="col-lg-6 col-sm-6">
        		<img  src="imagenes/encabe.png" alt="logo institucional" width="100%">
            </div>
        </div>
        <div class="row">
            <?php include_once('partes/menu.inc'); ?>
        </div>
        <br />
    </header>

    <main class="row">
		<div class="panel panel-primary">
			<div class="panel-heading">
				<strong>Mi Cajón de Archivos - myBox</strong>
			</div>
			<div class="panel-body">
				<?php
					// Mostrar breadcrumb de navegación
					echo '<div style="margin-bottom: 15px;">';
					echo '<strong>Ubicación: </strong>';
					echo '<a href="carpetas.php">🏠 Inicio</a>';

					if($id_carpeta_actual != NULL) {
						$breadcrumb = obtenerBreadcrumb($conex, $id_carpeta_actual);
						foreach($breadcrumb as $carpeta_bc) {
							echo ' / <a href="carpetas.php?id_carpeta=' . $carpeta_bc['id_carpeta'] . '">' . htmlspecialchars($carpeta_bc['nombre_carpeta']) . '</a>';
						}
					}
					echo '</div>';

					// Botones de acción
					echo '<div style="margin-bottom: 15px;">';
					echo '<a href="agrearchi.php' . ($id_carpeta_actual ? '?id_carpeta=' . $id_carpeta_actual : '') . '" class="btn btn-primary">📤 Subir Archivo</a> ';
					echo '<a href="codigos/crearcarpeta.php' . ($id_carpeta_actual ? '?id_carpeta=' . $id_carpeta_actual : '') . '" class="btn btn-success">📁 Nueva Carpeta</a> ';
					echo '<a href="compartir.php' . ($id_carpeta_actual ? '?id_carpeta=' . $id_carpeta_actual : '') . '" class="btn btn-info">🔗 Compartir</a>';
					echo '</div>';

					// Obtener carpetas de la ubicación actual
					$sql_carpetas = "SELECT id_carpeta, nombre_carpeta, fecha_creacion FROM carpetas WHERE id_usuario = ? AND " .
					                ($id_carpeta_actual ? "id_carpeta_padre = ?" : "id_carpeta_padre IS NULL") .
					                " ORDER BY nombre_carpeta";

					$stmt_carpetas = mysqli_prepare($conex, $sql_carpetas);
					if($id_carpeta_actual) {
						mysqli_stmt_bind_param($stmt_carpetas, "ii", $id_usuario, $id_carpeta_actual);
					} else {
						mysqli_stmt_bind_param($stmt_carpetas, "i", $id_usuario);
					}
					mysqli_stmt_execute($stmt_carpetas);
					$result_carpetas = mysqli_stmt_get_result($stmt_carpetas);

					// Obtener archivos de la ubicación actual
					$sql_archivos = "SELECT id_archivo, nombre_archivo, comentario, tipo_documento, extension, tamano_mb, fecha_almacenamiento FROM archivos WHERE id_usuario = ? AND " .
					                ($id_carpeta_actual ? "id_carpeta = ?" : "id_carpeta IS NULL") .
					                " ORDER BY nombre_archivo";

					$stmt_archivos = mysqli_prepare($conex, $sql_archivos);
					if($id_carpeta_actual) {
						mysqli_stmt_bind_param($stmt_archivos, "ii", $id_usuario, $id_carpeta_actual);
					} else {
						mysqli_stmt_bind_param($stmt_archivos, "i", $id_usuario);
					}
					mysqli_stmt_execute($stmt_archivos);
					$result_archivos = mysqli_stmt_get_result($stmt_archivos);

					$conta = mysqli_num_rows($result_carpetas) + mysqli_num_rows($result_archivos);

					echo '<table class="table table-striped table-hover">';
					echo '<thead>';
					echo '<tr>';
						echo '<th width="5%">Tipo</th>';
						echo '<th width="25%">Nombre</th>';
						echo '<th width="20%">Comentario</th>';
						echo '<th width="10%">Tipo Doc</th>';
						echo '<th width="8%">Tamaño (MB)</th>';
						echo '<th width="15%">Fecha</th>';
						echo '<th width="12%">Acciones</th>';
					echo '</tr>';
					echo '</thead>';
					echo '<tbody>';

					// Mostrar carpetas primero
					while($carpeta = mysqli_fetch_assoc($result_carpetas)) {
						echo '<tr>';
						echo '<td style="font-size: 24px;">' . obtenerIcono('', true) . '</td>';
						echo '<td><a href="carpetas.php?id_carpeta=' . $carpeta['id_carpeta'] . '"><strong>' . htmlspecialchars($carpeta['nombre_carpeta']) . '</strong></a></td>';
						echo '<td>--</td>';
						echo '<td>Carpeta</td>';
						echo '<td>--</td>';
						echo '<td>'.date("d/m/Y H:i", strtotime($carpeta['fecha_creacion'])).'</td>';
						echo '<td>';
						echo '<a href="codigos/borrar.php?id_carpeta=' . $carpeta['id_carpeta'] . '&id_carpeta_padre=' . ($id_carpeta_actual ? $id_carpeta_actual : '') . '" onclick="return confirmarBorrado(\'' . htmlspecialchars($carpeta['nombre_carpeta']) . '\', true);" class="btn btn-danger btn-sm">🗑️ Borrar</a>';
						echo '</td>';
						echo '</tr>';
					}

					// Luego mostrar archivos
					while($archivo = mysqli_fetch_assoc($result_archivos)) {
						$tipo_doc = obtenerTipoDocumento($archivo['extension'], $archivo['tipo_documento']);

						echo '<tr>';
						echo '<td style="font-size: 24px;">' . obtenerIcono($archivo['nombre_archivo'], false) . '</td>';
						echo '<td><a href="abrArchi.php?id_archivo=' . $archivo['id_archivo'] . '">' . htmlspecialchars($archivo['nombre_archivo']) . '</a></td>';
						echo '<td>' . htmlspecialchars($archivo['comentario']) . '</td>';
						echo '<td>' . htmlspecialchars($tipo_doc) . '</td>';
						echo '<td>' . number_format($archivo['tamano_mb'], 2) . '</td>';
						echo '<td>'.date("d/m/Y H:i", strtotime($archivo['fecha_almacenamiento'])).'</td>';
						echo '<td>';
						echo '<a href="codigos/borrar.php?id_archivo=' . $archivo['id_archivo'] . '&id_carpeta_padre=' . ($id_carpeta_actual ? $id_carpeta_actual : '') . '" onclick="return confirmarBorrado(\'' . htmlspecialchars($archivo['nombre_archivo']) . '\', false);" class="btn btn-danger btn-sm">🗑️ Borrar</a>';
						echo '</td>';
						echo '</tr>';
					}

					echo '</tbody>';
					echo '</table>';

					if($conta == 0)
						echo '<div class="alert alert-info">La carpeta está vacía</div>';
				?>
			</div>
		</div>

		<script>
		function confirmarBorrado(nombre, esCarpeta) {
			var tipo = esCarpeta ? 'carpeta' : 'archivo';
			return confirm('¿Está seguro que desea eliminar ' + (esCarpeta ? 'la carpeta' : 'el archivo') + ' "' + nombre + '"?');
		}
		</script>
    </main>

    <footer class="row">

    </footer>
	<?php include_once('partes/final.inc'); ?>
</body>
</html>
