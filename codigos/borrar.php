<?php
	session_start();
	require_once('conexion.inc');

	// Verifica que el usuario esté autenticado
	if($_SESSION["autenticado"] != "SI") {
		header("Location: ../index.php");
		exit();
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

	// Obtener parámetros
	$id_archivo = isset($_GET['id_archivo']) ? intval($_GET['id_archivo']) : 0;
	$id_carpeta = isset($_GET['id_carpeta']) ? intval($_GET['id_carpeta']) : 0;
	$id_carpeta_padre = isset($_GET['id_carpeta_padre']) ? intval($_GET['id_carpeta_padre']) : NULL;

	echo "<!DOCTYPE html>";
	echo "<html>";
	echo "<head>";
	echo "<meta charset='UTF-8'>";
	echo "<title>Eliminar elemento</title>";
	echo "<link rel='stylesheet' href='https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css'>";
	echo "</head>";
	echo "<body class='container' style='margin-top: 50px;'>";

	$exito = false;
	$mensaje = "";

	if($id_archivo > 0) {
		// Eliminar archivo
		$sql_delete = "DELETE FROM archivos WHERE id_archivo = ? AND id_usuario = ?";
		$stmt_delete = mysqli_prepare($conex, $sql_delete);
		mysqli_stmt_bind_param($stmt_delete, "ii", $id_archivo, $id_usuario);

		if(mysqli_stmt_execute($stmt_delete)) {
			if(mysqli_stmt_affected_rows($stmt_delete) > 0) {
				$exito = true;
				$mensaje = "El archivo ha sido eliminado exitosamente.";
			} else {
				$mensaje = "El archivo no existe o no tiene permisos para eliminarlo.";
			}
		} else {
			$mensaje = "NO se pudo eliminar el archivo: " . mysqli_error($conex);
		}
	} else if($id_carpeta > 0) {
		// Eliminar carpeta (CASCADE eliminará subcarpetas y archivos automáticamente)
		$sql_delete = "DELETE FROM carpetas WHERE id_carpeta = ? AND id_usuario = ?";
		$stmt_delete = mysqli_prepare($conex, $sql_delete);
		mysqli_stmt_bind_param($stmt_delete, "ii", $id_carpeta, $id_usuario);

		if(mysqli_stmt_execute($stmt_delete)) {
			if(mysqli_stmt_affected_rows($stmt_delete) > 0) {
				$exito = true;
				$mensaje = "La carpeta ha sido eliminada exitosamente.";
			} else {
				$mensaje = "La carpeta no existe o no tiene permisos para eliminarla.";
			}
		} else {
			$mensaje = "NO se pudo eliminar la carpeta: " . mysqli_error($conex);
		}
	} else {
		$mensaje = "No se especificó ningún elemento para eliminar.";
	}

	if($exito) {
		echo "<div class='alert alert-success'><strong>Éxito:</strong> " . $mensaje . "</div>";
	} else {
		echo "<div class='alert alert-danger'><strong>Error:</strong> " . $mensaje . "</div>";
	}

	// Retornar a carpetas.php
	$redireccion_url = "../carpetas.php" . ($id_carpeta_padre ? "?id_carpeta=" . $id_carpeta_padre : "");

	echo "<script language='JavaScript'>";
	echo "setTimeout(function() { location.href='" . $redireccion_url . "'; }, 2000);";
	echo "</script>";

	echo "<p><a href='" . $redireccion_url . "' class='btn btn-primary'>Volver a Mis Archivos</a></p>";
	echo "</body>";
	echo "</html>";
?>
