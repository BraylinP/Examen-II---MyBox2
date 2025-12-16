<?php
	//Inicio la sesión
	session_start();
	require_once('codigos/conexion.inc');

	//Utiliza los datos de sesion comprueba que el usuario este autenticado
	if ($_SESSION["autenticado"] != "SI") {
		header("Location: index.php");
		exit(); //fin del script
	}

	// Obtener ID del archivo
	$id_archivo = isset($_GET['id_archivo']) ? intval($_GET['id_archivo']) : 0;

	if($id_archivo == 0) {
		die("Archivo no especificado.");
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

	// Obtener el archivo de la BD (verificar que pertenece al usuario)
	$sql_archivo = "SELECT nombre_archivo, tipo_documento, extension, tamano_bytes, contenido_archivo FROM archivos WHERE id_archivo = ? AND id_usuario = ?";
	$stmt_archivo = mysqli_prepare($conex, $sql_archivo);
	mysqli_stmt_bind_param($stmt_archivo, "ii", $id_archivo, $id_usuario);
	mysqli_stmt_execute($stmt_archivo);
	$result_archivo = mysqli_stmt_get_result($stmt_archivo);

	if(mysqli_num_rows($result_archivo) == 0) {
		die("El archivo no existe o no tiene permisos para acceder.");
	}

	$archivo = mysqli_fetch_assoc($result_archivo);

	$nombre_archivo = $archivo['nombre_archivo'];
	$tipo_mime = $archivo['tipo_documento'];
	$extension = strtolower($archivo['extension']);
	$tamano_bytes = $archivo['tamano_bytes'];
	$contenido_archivo = $archivo['contenido_archivo'];

	// Lista de extensiones que se mostrarán en el navegador: pdf, jpg, png, gif, bmp
	$extensiones_visualizar = array('pdf', 'jpg', 'jpeg', 'png', 'gif', 'bmp');

	// Si es PDF o imagen, mostrar en el navegador
	if(in_array($extension, $extensiones_visualizar)) {
		header("Content-type: " . $tipo_mime);
		header("Content-Disposition: inline; filename=\"" . $nombre_archivo . "\"");
		header("Content-length: " . $tamano_bytes);
		echo $contenido_archivo;
	} else {
		// Para otras extensiones, forzar descarga
		header("Content-Disposition: attachment; filename=\"" . $nombre_archivo . "\"");
		header("Content-type: " . $tipo_mime);
		header("Content-length: " . $tamano_bytes);
		echo $contenido_archivo;
	}
?>
