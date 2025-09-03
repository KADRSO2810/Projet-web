<?php
// login.php
session_start();
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/UserC.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location:sign-in.html');
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['mot_de_passe'] ?? '';

try {
    $controller = new UserC();
    $redirectTo = $controller->loginUser($email, $password); // toute la logique est dans le controller
    header("Location: $redirectTo");
    exit;
} catch (Exception $e) {
    // Renvoie vers la page de login avec message
    $msg = urlencode($e->getMessage());
    header("Location:sign-in.html?err=$msg");
    exit;
}
