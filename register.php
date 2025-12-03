<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($nombre) || empty($email) || empty($password)) {
        echo "<script>alert('Por favor, completa todos los campos.'); window.location.href='index.html';</script>";
        exit();
    }

    // Verificar si el correo ya existe
    $stmt = $pdo->prepare("SELECT idus FROM usuarios WHERE correo = ?");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        echo "<script>alert('El correo ya está registrado.'); window.location.href='index.html';</script>";
        exit();
    }

    // Hash de la contraseña
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    // Insertar usuario
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, correo, contra) VALUES (?, ?, ?)");
    if ($stmt->execute([$nombre, $email, $passwordHash])) {
        // Obtener el ID del usuario recién creado
        $newUserId = $pdo->lastInsertId();
        
        // Iniciar sesión automáticamente
        $_SESSION['user_id'] = $newUserId;
        $_SESSION['user_name'] = $nombre;
        
        // Redirigir al muro
        header("Location: reds.html?v=" . time());
        exit();
    } else {
        echo "<script>alert('Error al registrar. Inténtalo de nuevo.'); window.location.href='index.html';</script>";
    }
}
?>
