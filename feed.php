<?php
session_start();
require 'db.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// Obtener datos del usuario actual
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE idus = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

// Manejar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['nombre']);
    $new_pic = trim($_POST['imagen_perfil']);
    
    $update_stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, imagen_perfil = ? WHERE idus = ?");
    $update_stmt->execute([$new_name, $new_pic, $user_id]);
    
    $_SESSION['user_name'] = $new_name;
    header("Location: feed.php");
    exit();
}

// Manejar nueva publicación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_post'])) {
    $desc = trim($_POST['descripcion']);
    $img_url = trim($_POST['url_imagen']);
    
    if (!empty($desc) || !empty($img_url)) {
        $post_stmt = $pdo->prepare("INSERT INTO publicaciones (idus, descripcion, url_imagen) VALUES (?, ?, ?)");
        $post_stmt->execute([$user_id, $desc, $img_url]);
        header("Location: feed.php");
        exit();
    }
}

// Manejar nuevo comentario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_comment'])) {
    $post_id = $_POST['id_publicacion'];
    $content = trim($_POST['contenido']);
    
    if (!empty($content)) {
        $comment_stmt = $pdo->prepare("INSERT INTO comentarios (id_publicacion, idus, contenido) VALUES (?, ?, ?)");
        $comment_stmt->execute([$post_id, $user_id, $content]);
        header("Location: feed.php");
        exit();
    }
}

// Obtener publicaciones (con datos del autor)
$posts_query = "
    SELECT p.*, u.nombre as autor_nombre, u.imagen_perfil as autor_foto 
    FROM publicaciones p 
    JOIN usuarios u ON p.idus = u.idus 
    ORDER BY p.fecha_publicacion DESC
";
$posts = $pdo->query($posts_query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facebook Clone</title>
    <link rel="stylesheet" href="feed.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-left">
            <a href="feed.php" class="logo"><i class="fab fa-facebook"></i></a>
            <div class="nav-search">
                <i class="fas fa-search" style="color: #65676b; margin-right: 8px;"></i>
                <input type="text" placeholder="Buscar en Facebook">
            </div>
        </div>
        
        <div class="nav-right">
            <div class="user-menu" onclick="openModal('profileModal')">
                <img src="<?php echo !empty($current_user['imagen_perfil']) ? htmlspecialchars($current_user['imagen_perfil']) : 'https://via.placeholder.com/40'; ?>" alt="User" class="user-avatar">
                <strong><?php echo htmlspecialchars($current_user['nombre']); ?></strong>
            </div>
            <a href="logout.php" class="nav-icon" title="Cerrar Sesión">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-container">
        <div class="feed">
            
            <!-- Create Post Box -->
            <div class="create-post">
                <div class="cp-top">
                    <img src="<?php echo !empty($current_user['imagen_perfil']) ? htmlspecialchars($current_user['imagen_perfil']) : 'https://via.placeholder.com/40'; ?>" class="user-avatar">
                    <div class="cp-input" onclick="openModal('postModal')">
                        ¿Qué estás pensando, <?php echo htmlspecialchars($current_user['nombre']); ?>?
                    </div>
                </div>
                <div class="cp-bottom">
                    <div class="cp-btn" onclick="openModal('postModal')"><i class="fas fa-video" style="color: #f02849;"></i> Video en vivo</div>
                    <div class="cp-btn" onclick="openModal('postModal')"><i class="fas fa-images" style="color: #45bd62;"></i> Foto/Video</div>
                    <div class="cp-btn" onclick="openModal('postModal')"><i class="far fa-smile" style="color: #f7b928;"></i> Sentimiento</div>
                </div>
            </div>

            <!-- Posts Stream -->
            <?php foreach ($posts as $post): ?>
            <div class="post">
                <div class="post-header">
                    <img src="<?php echo !empty($post['autor_foto']) ? htmlspecialchars($post['autor_foto']) : 'https://via.placeholder.com/40'; ?>" class="user-avatar">
                    <div class="post-info">
                        <h3><?php echo htmlspecialchars($post['autor_nombre']); ?></h3>
                        <span><?php echo date('d M \a \l\a\s H:i', strtotime($post['fecha_publicacion'])); ?> <i class="fas fa-globe-americas"></i></span>
                    </div>
                </div>
                
                <div class="post-content">
                    <p><?php echo nl2br(htmlspecialchars($post['descripcion'])); ?></p>
                </div>
                
                <?php if (!empty($post['url_imagen'])): ?>
                    <img src="<?php echo htmlspecialchars($post['url_imagen']); ?>" class="post-image">
                <?php endif; ?>

                <div class="post-stats">
                    <i class="fas fa-thumbs-up" style="color: #1877f2;"></i> A algunas personas les gusta esto
                </div>

                <div class="post-actions">
                    <div class="action-btn"><i class="far fa-thumbs-up"></i> Me gusta</div>
                    <div class="action-btn"><i class="far fa-comment-alt"></i> Comentar</div>
                    <div class="action-btn"><i class="fas fa-share"></i> Compartir</div>
                </div>

                <!-- Comments -->
                <div class="comments-section">
                    <?php
                    $stmt_comments = $pdo->prepare("
                        SELECT c.*, u.nombre, u.imagen_perfil 
                        FROM comentarios c 
                        JOIN usuarios u ON c.idus = u.idus 
                        WHERE c.id_publicacion = ? 
                        ORDER BY c.fecha_comentario ASC
                    ");
                    $stmt_comments->execute([$post['id_publicacion']]);
                    $comments = $stmt_comments->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment">
                            <img src="<?php echo !empty($comment['imagen_perfil']) ? htmlspecialchars($comment['imagen_perfil']) : 'https://via.placeholder.com/32'; ?>" class="user-avatar" style="width: 32px; height: 32px;">
                            <div class="comment-bubble">
                                <div class="comment-author"><?php echo htmlspecialchars($comment['nombre']); ?></div>
                                <div class="comment-text"><?php echo htmlspecialchars($comment['contenido']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <form action="feed.php" method="POST" class="comment-input-area">
                        <input type="hidden" name="new_comment" value="1">
                        <input type="hidden" name="id_publicacion" value="<?php echo $post['id_publicacion']; ?>">
                        <img src="<?php echo !empty($current_user['imagen_perfil']) ? htmlspecialchars($current_user['imagen_perfil']) : 'https://via.placeholder.com/32'; ?>" class="user-avatar" style="width: 32px; height: 32px;">
                        <input type="text" name="contenido" placeholder="Escribe un comentario..." required>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>

        </div>
    </div>

    <!-- Modal Edit Profile -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('profileModal')">&times;</span>
            <h2>Editar Perfil</h2>
            <form action="feed.php" method="POST">
                <input type="hidden" name="update_profile" value="1">
                <div class="form-group">
                    <label>Nombre Completo</label>
                    <input type="text" name="nombre" value="<?php echo htmlspecialchars($current_user['nombre']); ?>" required>
                </div>
                <div class="form-group">
                    <label>URL de Foto de Perfil</label>
                    <input type="text" name="imagen_perfil" value="<?php echo htmlspecialchars($current_user['imagen_perfil']); ?>" placeholder="https://ejemplo.com/foto.jpg">
                </div>
                <button type="submit" class="btn-primary">Guardar Cambios</button>
            </form>
        </div>
    </div>

    <!-- Modal Create Post -->
    <div id="postModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('postModal')">&times;</span>
            <h2>Crear Publicación</h2>
            <form action="feed.php" method="POST">
                <input type="hidden" name="new_post" value="1">
                <div class="form-group">
                    <textarea name="descripcion" rows="4" placeholder="¿Qué estás pensando?" style="resize: none;"></textarea>
                </div>
                <div class="form-group">
                    <label>URL de Imagen (Opcional)</label>
                    <input type="text" name="url_imagen" placeholder="https://...">
                </div>
                <button type="submit" class="btn-primary">Publicar</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = "none";
            }
        }
    </script>
</body>
</html>
