<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Obtener usuario actual
$stmt = $pdo->prepare("SELECT idus, nombre, imagen_perfil FROM usuarios WHERE idus = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener publicaciones
$posts_query = "
    SELECT p.*, u.nombre as autor_nombre, u.imagen_perfil as autor_foto 
    FROM publicaciones p 
    JOIN usuarios u ON p.idus = u.idus 
    ORDER BY p.fecha_publicacion DESC
";
$posts = $pdo->query($posts_query)->fetchAll(PDO::FETCH_ASSOC);

// Obtener comentarios para cada publicación
foreach ($posts as &$post) {
    $stmt_comments = $pdo->prepare("
        SELECT c.*, u.nombre, u.imagen_perfil 
        FROM comentarios c 
        JOIN usuarios u ON c.idus = u.idus 
        WHERE c.id_publicacion = ? 
        ORDER BY c.fecha_comentario ASC
    ");
    $stmt_comments->execute([$post['id_publicacion']]);
    $post['comentarios'] = $stmt_comments->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode(['user' => $current_user, 'posts' => $posts]);
?>
