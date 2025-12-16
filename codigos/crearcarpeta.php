<?php
	//Inicio la sesión
	session_start();
	require_once('conexion.inc');

	//Utiliza los datos de sesion comprueba que el usuario este autenticado
	if ($_SESSION["autenticado"] != "SI") {
		header("Location: ../index.php");
		exit(); //fin del script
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

	// Obtener carpeta padre actual (ID de carpeta)
	$id_carpeta_padre = isset($_GET['id_carpeta']) ? intval($_GET['id_carpeta']) : NULL;

	$Accion_Formulario = $_SERVER['PHP_SELF'];
	if ((isset($_POST["OC_Aceptar"])) && ($_POST["OC_Aceptar"] == "frmCarpeta")) {
		$nombre_carpeta = trim($_POST['txtNombreCarpeta']);

		// depurar nombre de carpeta
		$nombre_carpeta = str_replace(['..', '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $nombre_carpeta);
		$nombre_carpeta = str_replace(' ', '_', $nombre_carpeta);

		if($nombre_carpeta != '') {
			// Verificar que no exista ya una carpeta con ese nombre en la misma ubicación
			$sql_verificar = "SELECT COUNT(*) as total FROM carpetas WHERE id_usuario = ? AND nombre_carpeta = ? AND " .
			                 ($id_carpeta_padre ? "id_carpeta_padre = ?" : "id_carpeta_padre IS NULL");

			$stmt_verificar = mysqli_prepare($conex, $sql_verificar);
			if($id_carpeta_padre) {
				mysqli_stmt_bind_param($stmt_verificar, "isi", $id_usuario, $nombre_carpeta, $id_carpeta_padre);
			} else {
				mysqli_stmt_bind_param($stmt_verificar, "is", $id_usuario, $nombre_carpeta);
			}
			mysqli_stmt_execute($stmt_verificar);
			$result_verificar = mysqli_stmt_get_result($stmt_verificar);
			$row = mysqli_fetch_assoc($result_verificar);

			if($row['total'] == 0) {
				// Obtener ruta completa del padre si existe
				$ruta_completa = '/' . $nombre_carpeta;
				if($id_carpeta_padre) {
					$sql_padre = "SELECT ruta_completa FROM carpetas WHERE id_carpeta = ?";
					$stmt_padre = mysqli_prepare($conex, $sql_padre);
					mysqli_stmt_bind_param($stmt_padre, "i", $id_carpeta_padre);
					mysqli_stmt_execute($stmt_padre);
					$result_padre = mysqli_stmt_get_result($stmt_padre);
					$padre = mysqli_fetch_assoc($result_padre);
					if($padre) {
						$ruta_completa = $padre['ruta_completa'] . '/' . $nombre_carpeta;
					}
				}

				// Insertar carpeta en la bd
				$sql_insert = "INSERT INTO carpetas (id_usuario, nombre_carpeta, id_carpeta_padre, ruta_completa) VALUES (?, ?, ?, ?)";
				$stmt_insert = mysqli_prepare($conex, $sql_insert);
				mysqli_stmt_bind_param($stmt_insert, "isis", $id_usuario, $nombre_carpeta, $id_carpeta_padre, $ruta_completa);

				if(mysqli_stmt_execute($stmt_insert)) {
					header("Location: ../carpetas.php" . ($id_carpeta_padre ? "?id_carpeta=" . $id_carpeta_padre : ""));
					exit();
				} else {
					$error = 'ERROR: NO se pudo crear la carpeta en la base de datos: ' . mysqli_error($conex);
				}
			} else {
				$error = 'ERROR: Ya existe una carpeta con ese nombre.';
			}
		} else {
			$error = 'ERROR: Debe proporcionar un nombre válido para la carpeta.';
		}
	}
?>
<!doctype html>
<html>
<head>
	<?php include_once('../partes/encabe.inc'); ?>
	<title>Crear Carpeta</title>
</head>
<body class="container cuerpo">
	<header class="row">
		<div class="row">
			<div class="col-lg-6 col-sm-6">
				<img  src="../imagenes/encabe.png" alt="logo institucional" width="100%">
			</div>
		</div>
		<div class="row">
			<?php include_once('../partes/menu.inc'); ?>
		</div>
		<br />
	</header>

	<main class="row">
		<div class="panel panel-primary datos1">
			<div class="panel-heading">
				<strong>Crear Nueva Carpeta</strong>
			</div>
			<div class="panel-body">
				<?php if(isset($error)) { ?>
					<div class="alert alert-danger"><?php echo $error; ?></div>
				<?php } ?>

				<form action="<?php echo $Accion_Formulario . ($id_carpeta_padre ? '?id_carpeta=' . $id_carpeta_padre : ''); ?>" method="post" name="frmCarpeta">
					<fieldset>
						<div class="form-group">
							<label><strong>Nombre de la Carpeta:</strong></label>
							<input name="txtNombreCarpeta" type="text" class="form-control" id="txtNombreCarpeta" size="60" placeholder="Ej: Mis_Documentos" required />
						</div>
						<div class="form-group">
							<input type="submit" name="Submit" value="Crear Carpeta" class="btn btn-success" />
							<a href="../carpetas.php<?php echo $id_carpeta_padre ? '?id_carpeta=' . $id_carpeta_padre : ''; ?>" class="btn btn-default">Cancelar</a>
						</div>
					</fieldset>
					<input type="hidden" name="OC_Aceptar" value="frmCarpeta" />
				</form>
			</div>
		</div>
	</main>

	<footer class="row">

	</footer>
	<?php include_once('../partes/final.inc'); ?>
</body>
</html>
