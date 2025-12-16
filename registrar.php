<?php
	require_once('codigos/conexion.inc');
	if(isset($_POST['txtUsua']) && isset($_POST['txtContra']) && isset($_POST['txtNomb']) && isset($_POST['txtEmail'])){
		$username = trim($_POST['txtUsua']);
		$password = trim($_POST['txtContra']);
		$nombre = trim($_POST['txtNomb']);
		$email = trim($_POST['txtEmail']);

		// Hash del password usando password_hash
		$password_hash = password_hash($password, PASSWORD_DEFAULT);

		// Crear la instrucción para registrar el usuario en mybox2_db
		$AuxSql = "INSERT INTO usuarios(username, password, email) VALUES(?, ?, ?)";

		try{
			$stmt = mysqli_prepare($conex, $AuxSql);
			mysqli_stmt_bind_param($stmt, "sss", $username, $password_hash, $email);
			$Regis = mysqli_stmt_execute($stmt);

			if($Regis == false){
                throw new Exception('Error al registrar el usuario: ' . mysqli_error($conex));
            }else {
                session_start();
                $_SESSION["autenticado"] = "SI";
                $_SESSION["nombre"] = $email;
                $_SESSION["usuario"] = $username;
                header("location: carpetas.php");
                exit();
            }
		}catch (Exception $e) {
    		echo 'Excepción capturada: ',  $e->getMessage(), "\n";
		}finally{
			unset($_POST['txtUsua']);
	        unset($_POST['txtContra']);
			unset($_POST['txtNomb']);
	   		unset($_POST['txtEmail']);
		}
	}//fin del if principal
?>
<!doctype html>
<html>
<head>
	<?php include_once('partes/encabe.inc'); ?>
    <title>Registrarse al Sitio</title>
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
		<div class="panel panel-primary datos3">
			<div class="panel-heading">
				<strong>Datos Generales</strong>
			</div>
			<div class="panel-body">
				<form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">
			    	<fieldset>
			    		<label>Usuario:</label><input type="text" name="txtUsua" size="22" maxlength="15" required /><br>
			    		<label>Contrase&ntilde;a:</label><input type="password" name="txtContra" size="22" maxlength="15" required /><br>
			    		<label>Nombre Completo:</label><input type="text" name="txtNomb" size="40" maxlength="30" required /><br>
			    		<label>Correo Electrónico:</label><input type="text" name="txtEmail" size="55" maxlength="50" required /><br>
			    	</fieldset>
			      	<input type="submit" value="Aceptar" />
				</form>
			</div>
		</div>
    </main>

    <footer class="row">

    </footer>
	<?php include_once('partes/final.inc'); ?>
</body>
</html>
