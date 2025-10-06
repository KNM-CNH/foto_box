<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_name'])) {
    header('Location: index.php');
    exit();
}

$album_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($album_id <= 0 && $album_id !== -1) { // -1 is for the special "no album" stream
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
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($album_name); ?> - Foto/Video App</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header>
        <h1><a href="index.php" style="text-decoration: none; color: inherit;">Foto/Video App</a></h1>
        <div class="user-info">
            <span>Hallo, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
            <a href="albums.php" class="nav-link">Zurück zur Albenübersicht</a>
        </div>
    </header>

    <main>
        <div class="stream-container" data-album-id="<?php echo $album_id; ?>">
            <h2><?php echo htmlspecialchars($album_name); ?></h2>
            <?php if (!empty($album_description)): ?>
                <p><?php echo htmlspecialchars($album_description); ?></p>
            <?php endif; ?>
            <div id="media-stream">
                <p>Lade Medien...</p>
            </div>
            <div class="load-more-container">
                <button id="load-more-btn" style="display: none;">Mehr laden</button>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Foto/Video App</p>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>