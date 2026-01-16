<?php
if (!isset($_SESSION)) session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['user']['statut'] !== "approuve") {
    session_destroy();
    header("Location: login.php?error=non_approuve");
    exit;
}
?>
