<?php
require_once 'includes/session.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && jetonValide()) {
    $_SESSION = [];
    session_destroy();
}
rediriger('connexion.php');
