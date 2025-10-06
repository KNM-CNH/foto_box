<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if user name is not set
if (!isset($_SESSION['user_name'])) {
    header('Location: index.php');
    exit();
}

$conn = get_db_connection_with_db();
$feedback = [];

// Handle POST requests for creating/editing albums
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_album'])) {
        $album_name = sanitize_input($_POST['album_name']);
        $album_description = sanitize_input($_POST['album_description']);
        if (!empty($album_name)) {
            $stmt = $conn->prepare("INSERT INTO albums (name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $album_name, $album_description);
            if ($stmt->execute()) {
                // PRG Pattern: Redirect after successful POST
                header("Location: albums.php?created=success");
                exit();
            } else {
                $feedback = ['type' => 'error', 'message' => 'Fehler beim Erstellen des Albums: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $feedback = ['type' => 'error', 'message' => 'Albumname darf nicht leer sein.'];
        }
    }
}

// Show feedback message from redirect
if (isset($_GET['created']) && $_GET['created'] === 'success') {
    $feedback = ['type' => 'success', 'message' => 'Album erfolgreich erstellt.'];
}


// Fetch all albums to display
$albums = [];
$result = $conn->query("SELECT * FROM albums ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $albums[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alben verwalten - Foto/Video App</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <header>
        <h1><a href="index.php" style="text-decoration: none; color: inherit;">Foto/Video App</a></h1>
        <div class="user-info">
            <span>Hallo, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
            <a href="logout.php">Namen ändern</a>
        </div>
    </header>

    <main>
        <div class="album-management">
            <h2>Alben verwalten</h2>

            <?php if (!empty($feedback)): ?>
                <div class="feedback <?php echo $feedback['type']; ?>">
                    <?php echo $feedback['message']; ?>
                </div>
            <?php endif; ?>

            <!-- Create New Album Form -->
            <div class="create-album-form">
                <h3>Neues Album erstellen</h3>
                <form action="albums.php" method="post">
                    <input type="text" name="album_name" placeholder="Name des Albums" required>
                    <textarea name="album_description" placeholder="Beschreibung (optional)"></textarea>
                    <button type="submit" name="create_album">Album erstellen</button>
                </form>
            </div>

            <!-- List of Existing Albums -->
            <div class="album-list">
                <h3>Vorhandene Alben</h3>
                <ul>
                    <li>
                        <a href="album_view.php?id=-1" class="album-link">
                            <div>
                                <strong>Allgemeiner Stream</strong>
                                <p>Medien, die keinem Album zugewiesen sind.</p>
                            </div>
                        </a>
                    </li>
                    <?php if (empty($albums)): ?>
                        <p>Noch keine benutzerdefinierten Alben erstellt.</p>
                    <?php else: ?>
                        <?php foreach ($albums as $album): ?>
                            <li>
                                <a href="album_view.php?id=<?php echo $album['id']; ?>" class="album-link">
                                    <div>
                                        <strong><?php echo htmlspecialchars($album['name']); ?></strong>
                                        <p><?php echo htmlspecialchars($album['description']); ?></p>
                                    </div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Foto/Video App</p>
    </footer>

</body>
</html>