<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Handle name submission
if (isset($_POST['name']) && !empty(trim($_POST['name']))) {
    $_SESSION['user_name'] = trim($_POST['name']);
    // To prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : null;

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foto/Video Upload App</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header>
        <h1>Foto/Video Upload App</h1>
        <div class="user-info">
            <?php if ($user_name): ?>
                <span>Hallo, <?php echo htmlspecialchars($user_name); ?>!</span>
                <a href="albums.php" class="nav-link">Alben verwalten</a>
                <a href="logout.php" class="nav-link">Namen ändern</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <?php if (!$user_name): ?>
            <div class="name-prompt">
                <h2>Bitte gib deinen Namen ein</h2>
                <form action="index.php" method="post">
                    <input type="text" name="name" placeholder="Dein Name" required>
                    <button type="submit">Speichern</button>
                </form>
            </div>
        <?php else: ?>
            <div class="upload-container">
                <h2>Medien hochladen</h2>
                <div id="drop-area">
                    <form class="upload-form" action="upload.php" method="post" enctype="multipart/form-data">
                        <p>Dateien hierher ziehen oder klicken, um sie auszuwählen.</p>
                        <input type="file" id="file-input" name="media[]" multiple>
                    </form>
                    <div id="progress-bar-container" style="display: none;">
                        <div id="progress-bar"></div>
                    </div>
                </div>
            </div>

            <div class="stream-container">
                <h2>Globaler Stream</h2>
                <div id="media-stream">
                    <!-- Media items will be loaded here via PHP/JS -->
                    <p>Lade Medien...</p>
                </div>
                <div class="load-more-container">
                    <button id="load-more-btn" style="display: none;">Mehr laden</button>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Foto/Video App</p>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>