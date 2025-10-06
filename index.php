<?php
$page_title = 'Startseite';
include 'includes/header.php';

// Handle name submission
if (isset($_POST['name']) && !empty(trim($_POST['name']))) {
    $_SESSION['user_name'] = trim($_POST['name']);
    header("Location: index.php");
    exit();
}
?>

<?php if (!$user_name): ?>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card mt-5">
                <div class="card-body text-center">
                    <h2 class="card-title">Bitte gib deinen Namen ein</h2>
                    <p class="card-text text-muted">Dieser Name wird für deine Uploads verwendet.</p>
                    <form action="index.php" method="post" class="p-3">
                        <div class="mb-3">
                            <input type="text" name="name" class="form-control form-control-lg" placeholder="Dein Name" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">Speichern</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Upload Section -->
    <div class="card mb-4">
        <div class="card-header">
            <h2 class="h5 mb-0">Medien hochladen</h2>
        </div>
        <div class="card-body">
            <div id="drop-area" class="text-center p-5 border-2 border-dashed rounded">
                <p class="mb-0">Dateien hierher ziehen oder klicken, um sie auszuwählen.</p>
                <input type="file" id="file-input" name="media[]" multiple class="d-none">
            </div>
            <div id="progress-bar-container" class="mt-3" style="display: none;">
                <div class="progress">
                    <div id="progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stream Section -->
    <div class="stream-container" data-album-id="">
        <h2 class="mb-4">Globaler Stream</h2>
        <div id="media-stream" class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            <!-- Media items will be loaded here via JS -->
            <p>Lade Medien...</p>
        </div>
        <div class="text-center mt-4">
            <button id="load-more-btn" class="btn btn-outline-primary" style="display: none;">Mehr laden</button>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>