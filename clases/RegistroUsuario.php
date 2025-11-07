<?php
require_once 'SanitizarEntrada.php';
require_once 'vendor/autoload.php';

use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

class RegistroUsuario {
    private $id;
    private $Nombre;
    private $Apellido;
    private $Usuario;
    private $Correo;
    private $contrasena;
    private $hashGenerado;
    private $secret_2fa;
    private $pdo;
    private $tabla;
    private $FechaSistema;

    public function __construct($datos, $pdo, &$arrMensaje) {
        $this->pdo = $pdo;
        $this->tabla = "usuarios";
        $this->FechaSistema = date("Y-m-d H:i:s");

        // --- Sanitización y validación de datos ---
        if (isset($datos["nombre"]))
            $this->Nombre = SanitizarEntrada::CadTitulo($datos["nombre"]);
        else $arrMensaje[] = "No trajo datos la Columna Nombre";

        if (isset($datos["apellido"]))
            $this->Apellido = SanitizarEntrada::CadTitulo($datos["apellido"]);
        else $arrMensaje[] = "No trajo datos la Columna Apellido";


        if (isset($datos["email"]))
            $this->Correo = SanitizarEntrada::limpiarEspacios($datos["email"]);
        else $arrMensaje[] = "No trajo datos la Columna email";

        // Usuario = correo electrónico
        $this->Usuario = $this->Correo;

        if (isset($datos["clave"]))
            $this->contrasena = SanitizarEntrada::limpiarEspacios($datos["clave"]);
        else $arrMensaje[] = "No trajo datos la Columna clave";

        // Generar hash seguro
        // Opciones recomendadas (puedes ajustar el cost según tu servidor)
$options = ['cost' => 13];

// $this->contrasena ya proviene de SanitizarEntrada::limpiarEspacios($_POST['clave'])
$this->hashGenerado = password_hash($this->contrasena, PASSWORD_BCRYPT, $options);


        // Generar secret 2FA
        $g = new GoogleAuthenticator();
        $this->secret_2fa = $g->generateSecret();
    }

    public function registrarUsuario(&$arrMensaje) {
        try {
            $sql = "INSERT INTO {$this->tabla} 
                    (Nombre, Apellido, Usuario, Correo, HashMagic, secret_2fa, FechaSistema) 
                    VALUES (:Nombre, :Apellido, :Usuario, :Correo, :HashMagic, :secret_2fa, :FechaSistema)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(":Nombre", $this->Nombre);
            $stmt->bindParam(":Apellido", $this->Apellido);
            $stmt->bindParam(":Usuario", $this->Usuario);
            $stmt->bindParam(":Correo", $this->Correo);
            $stmt->bindParam(":HashMagic", $this->hashGenerado);
            $stmt->bindParam(":secret_2fa", $this->secret_2fa);
            $stmt->bindParam(":FechaSistema", $this->FechaSistema);
            $stmt->execute();

            $this->id = $this->pdo->lastInsertId();

            // Generar URL QR para Google Authenticator
            $nombreApp = "CompanyInfo";
            $qrCodeUrl = GoogleQrUrl::generate(
                $this->Correo,       // usuario
                $this->secret_2fa,   // secret
                $nombreApp           // nombre de la app
            );

            $arrMensaje["success"] = true;
            $arrMensaje["qr"] = $qrCodeUrl;
            $arrMensaje["secret"] = $this->secret_2fa;
            return true;

        } catch (PDOException $e) {
            $arrMensaje["error"] = "Error al registrar usuario: " . $e->getMessage();
            return false;
        }
    }
}
?>
