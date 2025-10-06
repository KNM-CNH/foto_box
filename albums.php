<?php
$page_title = 'Alben verwalten';
include 'includes/header.php';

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
                $feedback = ['type' => 'danger', 'message' => 'Fehler beim Erstellen des Albums: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $feedback = ['type' => 'warning', 'message' => 'Albumname darf nicht leer sein.'];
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

<h1 class="mb-4">Alben verwalten</h1>

<?php if (!empty($feedback)): ?>
    <div class="alert alert-<?php echo $feedback['type']; ?>" role="alert">
        <?php echo $feedback['message']; ?>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Create New Album Form -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3>Neues Album erstellen</h3>
            </div>
            <div class="card-body">
                <form action="albums.php" method="post">
                    <div class="mb-3">
                        <label for="album_name" class="form-label">Name des Albums</label>
                        <input type="text" id="album_name" name="album_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="album_description" class="form-label">Beschreibung</label>
                        <textarea id="album_description" name="album_description" class="form-control" rows="3"></textarea>
                    </div>
                    <button type="submit" name="create_album" class="btn btn-primary">Album erstellen</button>
                </form>
            </div>
        </div>
    </div>

    <!-- List of Existing Albums -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3>Vorhandene Alben</h3>
            </div>
            <div class="list-group list-group-flush">
                 <a href="album_view.php?id=-1" class="list-group-item list-group-item-action">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1">Allgemeiner Stream</h5>
                    </div>
                    <p class="mb-1">Medien, die keinem Album zugewiesen sind.</p>
                </a>
                <?php if (empty($albums)): ?>
                    <div class="list-group-item">
                        <p class="mb-0 text-muted">Noch keine benutzerdefinierten Alben erstellt.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($albums as $album): ?>
                        <a href="album_view.php?id=<?php echo $album['id']; ?>" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h5 class="mb-1"><?php echo htmlspecialchars($album['name']); ?></h5>
                                <small class="text-muted"><?php echo date('d.m.Y', strtotime($album['created_at'])); ?></small>
                            </div>
                            <p class="mb-1"><?php echo htmlspecialchars($album['description']); ?></p>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>