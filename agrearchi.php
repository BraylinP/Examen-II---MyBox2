<?php
    //Inicio la sesión
    session_start();
    require_once('codigos/conexion.inc');

    //Utiliza los datos de sesion comprueba que el usuario este autenticado
    if ($_SESSION["autenticado"] != "SI") {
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
	$id_carpeta = isset($_GET['id_carpeta']) ? intval($_GET['id_carpeta']) : NULL;

	$error = '';
	$Accion_Formulario = $_SERVER['PHP_SELF'];
    if ((isset($_POST["OC_Aceptar"])) && ($_POST["OC_Aceptar"] == "frmArchi")) {
		// Verificar que se haya subido un archivo y comentario
		if(isset($_FILES['txtArchi']) && $_FILES['txtArchi']['error'] == 0) {

			// Obtener comentario (máximo 50 caracteres)
			$comentario = isset($_POST['txtComentario']) ? trim($_POST['txtComentario']) : '';
			if(strlen($comentario) > 50) {
				$comentario = substr($comentario, 0, 50);
			}

			if(empty($comentario)) {
				$error = 'El comentario es obligatorio (hasta 50 caracteres).';
			} else {
				$nombre_archivo = $_FILES['txtArchi']['name'];
				$tamano_bytes = $_FILES['txtArchi']['size'];
				$archivo_temporal = $_FILES['txtArchi']['tmp_name'];
				$tipo_mime = $_FILES['txtArchi']['type'];

				// VALIDACIÓN: Máximo 20MB (20 * 1024 * 1024 bytes)
				$tamano_maximo = 20 * 1024 * 1024; // 20 MB en bytes

				if($tamano_bytes > $tamano_maximo) {
					$tamano_mb = round($tamano_bytes / (1024 * 1024), 2);
					$error = "El archivo es demasiado grande ($tamano_mb MB). El tamaño máximo permitido es 20 MB.";
				} else {
					// Limpiar nombre de archivo
					$nombre_archivo = str_replace(' ','_', $nombre_archivo);

					// Obtener extensión
					$extension = strtolower(pathinfo($nombre_archivo, PATHINFO_EXTENSION));

					// Leer contenido del archivo en binario
					$contenido_archivo = file_get_contents($archivo_temporal);

					// Calcular tamaño en MB
					$tamano_mb = $tamano_bytes / 1048576;

					// Insertar en la base de datos
					$sql_insert = "INSERT INTO archivos (id_usuario, id_carpeta, nombre_archivo, comentario, tipo_documento, extension, tamano_bytes, tamano_mb, contenido_archivo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

					$stmt_insert = mysqli_prepare($conex, $sql_insert);
					mysqli_stmt_bind_param($stmt_insert, "iissssidb",
						$id_usuario,
						$id_carpeta,
						$nombre_archivo,
						$comentario,
						$tipo_mime,
						$extension,
						$tamano_bytes,
						$tamano_mb,
						$contenido_archivo
					);

					// Para BLOB, necesitamos usar send_long_data
					mysqli_stmt_send_long_data($stmt_insert, 8, $contenido_archivo);

					if(mysqli_stmt_execute($stmt_insert)) {
						header("Location: carpetas.php" . ($id_carpeta ? "?id_carpeta=" . $id_carpeta : ""));
						exit();
					} else {
						$error = 'No se pudo guardar el archivo en la base de datos: ' . mysqli_error($conex);
					}
				}
			}
		} else {
			$error = 'Error al subir el archivo. Por favor intente nuevamente.';
		}
   }
?>
<!doctype html>
<html>
<head>
	<?php include_once('partes/encabe.inc'); ?>
    <title>Agregar archivos.</title>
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
		<div class="panel panel-primary datos1">
			<div class="panel-heading">
				<strong>Subir Archivo</strong>
			</div>
			<div class="panel-body">
				<?php if($error != '') { ?>
					<div class="alert alert-danger">
						<strong>Error:</strong> <?php echo $error; ?>
					</div>
				<?php } ?>

				<div class="alert alert-info">
					<strong>Límite de tamaño:</strong> El archivo no debe exceder los 20 MB.
				</div>

				<form action="<?php echo $Accion_Formulario . ($id_carpeta ? '?id_carpeta=' . $id_carpeta : ''); ?>" method="post" enctype="multipart/form-data" name="frmArchi" onsubmit="return validarArchivo();">
					<fieldset>
						<div class="form-group">
           					<label><strong>Comentario (máximo 50 caracteres):</strong></label>
							<input name="txtComentario" type="text" class="form-control" id="txtComentario" maxlength="50" placeholder="Describe brevemente el archivo" required />
							<small class="form-text text-muted">Obligatorio - máximo 50 caracteres</small>
						</div>
						<div class="form-group">
           					<label><strong>Seleccionar Archivo (máximo 20 MB):</strong></label>
							<input name="txtArchi" type="file" id="txtArchi" class="form-control" required />
							<small class="form-text text-muted">Tamaño máximo permitido: 20 MB</small>
						</div>
						<div class="form-group">
           					<input type="submit" name="Submit" value="Cargar Archivo" class="btn btn-primary" />
							<a href="carpetas.php<?php echo $id_carpeta ? '?id_carpeta=' . $id_carpeta : ''; ?>" class="btn btn-default">Cancelar</a>
						</div>
         			</fieldset>
         			<input type="hidden" name="OC_Aceptar" value="frmArchi" />
      			</form>
			</div>
		</div>

		<script>
		function validarArchivo() {
			var archivo = document.getElementById('txtArchi');
			if(archivo.files.length > 0) {
				var tamano = archivo.files[0].size;
				var tamanoMB = tamano / (1024 * 1024);
				if(tamanoMB > 20) {
					alert('El archivo es demasiado grande (' + tamanoMB.toFixed(2) + ' MB). El tamaño máximo permitido es 20 MB.');
					return false;
				}
			}
			return true;
		}
		</script>
    </main>

    <footer class="row">

    </footer>
	<?php include_once('partes/final.inc'); ?>
</body>
</html>
