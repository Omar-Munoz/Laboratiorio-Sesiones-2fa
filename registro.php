<?php
require_once 'clases/RegistroUsuario.php';
require_once 'clases/mysql.inc.php';
session_start();

// Mostrar errores (solo durante pruebas)
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pdo = (new mod_db())->getConexion();
$arrMensaje = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $registro = new RegistroUsuario($_POST, $pdo, $arrMensaje);

    if ($registro->registrarUsuario($arrMensaje)) {
        // Guardamos datos en sesión para mostrarlos luego
        $_SESSION['qr'] = $arrMensaje['qr'];
        $_SESSION['secret'] = $arrMensaje['secret'];
        $_SESSION['correo'] = $_POST['email'];

        // Redirigir a página de QR
        header('Location: mostrar_qr.php');
        exit();
    } else {
        echo "<p style='color:red;'>Error: {$arrMensaje['error']}</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Registro de Usuario</title>
<link rel="stylesheet" href="css/cmxform.css" type="text/css" />
<link rel="stylesheet" href="Estilos/Techmania.css" type="text/css" />
<link rel="stylesheet" href="Estilos/general.css" type="text/css">
<style>
form { margin-top:20px; }
input, select { margin-bottom:10px; }
.btn-volver { background:#777; color:white; border:none; padding:5px 10px; border-radius:4px; cursor:pointer;}
.btn-volver:hover { background:#555; }
</style>
</head>
<body>
<div align="center">
<h2>Registro de Nuevo Usuario</h2>
<form method="post" action="">
  <label>Nombre:</label><br>
  <input type="text" name="nombre" required><br>
  <label>Apellido:</label><br>
  <input type="text" name="apellido" required><br>
  <label>Correo electrónico:</label><br>
  <input type="email" name="email" required><br>
  <label>Contraseña:</label><br>
  <input type="password" name="clave" required><br><br>
  <button type="submit">Registrar</button>
  <br><br>
  <button type="button" class="btn-volver" onclick="location.href='login.php'">Volver al Login</button>
</form>
</div>
</body>
</html>
