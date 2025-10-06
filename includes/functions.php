<?php
// This file will contain helper functions for the application.

function sanitize_input($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

// More functions will be added as needed.
?>