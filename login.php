<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        echo "<script>alert('Por favor, completa todos los campos.'); window.location.href='index.html';</script>";
        exit();
    }

    $stmt = $pdo->prepare("SELECT idus, nombre, contra FROM usuarios WHERE correo = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['contra'])) {
        $_SESSION['user_id'] = $user['idus'];
        $_SESSION['user_name'] = $user['nombre'];
        header("Location: home.php"); // Redirigir a la página principal (que crearemos o ya existe)
        exit();
    } else {
        echo "<script>alert('Correo o contraseña incorrectos.'); window.location.href='index.html';</script>";
    }
}
?>
