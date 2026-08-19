<?php
// Iniciar la sesión para guardar los datos del usuario
session_start();

// Traer el archivo de conexión a la base de datos
require_once '../config/conexion.php';

// Verificar que los datos lleguen por el método POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = strtolower(trim($_POST['email']));
    $password_ingresada = $_POST['password'];

    try {
        // Preparamos la consulta para evitar Inyección SQL
        $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE email = :email AND estado = 'Activo'");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        $usuario = $stmt->fetch();
        
        

        // Validamos si el usuario existe y si la contraseña es correcta
        // Nota: En un sistema real debes usar password_verify(), aquí simulamos texto plano para iniciar
        if ($usuario && $password_ingresada === $usuario['password']) {
            
            // Guardamos datos clave en variables de sesión
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['email'] = $usuario['email'];
            $_SESSION['rol_id'] = $usuario['rol_id'];  
            

            // Redireccionamos dependiendo del rol
            if ($_SESSION['rol_id'] == 1) {
                // Es el Jefe (Administrador) -> Va al Dashboard comercial
                header("Location: ../views/dashboard_jefes.php");
                exit();
            } else if ($_SESSION['rol_id'] == 2) {
                // Es Operario -> Va directo a la tabla de trabajos a imprimir
                header("Location: ../views/tabla_trabajos.php");
                exit();
            }

        } else {
            // Si falla, lo regresamos al login con un error en la URL
            header("Location: ../views/login.php?error=credenciales");
            exit();
        }

    } catch (PDOException $e) {
        die("Error en el sistema: " . $e->getMessage());
    }
} else {
    // Si alguien intenta entrar directo a este archivo, lo expulsamos
    header("Location: ../views/login.php");
    exit();
}
?>