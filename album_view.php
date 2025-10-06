<?php
include 'includes/db_connect_and_session.php';

// Redirect if user name is not set
if (!isset($_SESSION['user_name'])) {
    header('Location: index.php');
    exit();
}

$album_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($album_id === 0) {
    header('Location: albums.php');
    exit();
}

$conn = get_db_connection_with_db();
$album_name = "Allgemeiner Stream";
$album_description = "Medien, die keinem Album zugewiesen sind.";

if ($album_id !== -1) {
    $stmt = $conn->prepare("SELECT name, description FROM albums WHERE id = ?");
    $stmt->bind_param("i", $album_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $album = $result->fetch_assoc();
    $stmt->close();

    if (!$album) {
        header('Location: albums.php');
        exit();
    }
    $album_name = $album['name'];
    $album_description = $album['description'];
}
$conn->close();

$page_title = htmlspecialchars($album_name);
include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1><?php echo htmlspecialchars($album_name); ?></h1>
        <?php if (!empty($album_description)): ?>
            <p class="lead text-muted"><?php echo htmlspecialchars($album_description); ?></p>
        <?php endif; ?>
    </div>
    <a href="albums.php" class="btn btn-outline-secondary">Zurück zur Albenübersicht</a>
</div>


<div class="stream-container" data-album-id="<?php echo $album_id; ?>">
    <div id="media-stream" class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        <!-- Media items will be loaded here via JS -->
        <p>Lade Medien...</p>
    </div>
    <div class="text-center mt-4">
        <button id="load-more-btn" class="btn btn-outline-primary" style="display: none;">Mehr laden</button>
    </div>
</div>


<?php include 'includes/footer.php'; ?>