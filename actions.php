<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Actualizar Perfil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['nombre']);
    $new_pic = trim($_POST['imagen_perfil']);
    
    $update_stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, imagen_perfil = ? WHERE idus = ?");
    $update_stmt->execute([$new_name, $new_pic, $user_id]);
    
    $_SESSION['user_name'] = $new_name;
    header("Location: reds.html");
    exit();
}

// Nueva Publicación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_post'])) {
    $desc = trim($_POST['descripcion']);
    $img_url = trim($_POST['url_imagen']);
    
    if (!empty($desc) || !empty($img_url)) {
        $post_stmt = $pdo->prepare("INSERT INTO publicaciones (idus, descripcion, url_imagen) VALUES (?, ?, ?)");
        $post_stmt->execute([$user_id, $desc, $img_url]);
    }
    header("Location: reds.html");
    exit();
}

// Nuevo Comentario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_comment'])) {
    $post_id = $_POST['id_publicacion'];
    $content = trim($_POST['contenido']);
    
    if (!empty($content)) {
        $comment_stmt = $pdo->prepare("INSERT INTO comentarios (id_publicacion, idus, contenido) VALUES (?, ?, ?)");
        $comment_stmt->execute([$post_id, $user_id, $content]);
    }
    header("Location: reds.html");
    exit();
}

// Si se accede directamente sin POST válido
header("Location: reds.html");
exit();
?>
