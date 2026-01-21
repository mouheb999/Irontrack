<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prenom = trim($_POST['prenom']);
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm-password'];

    if ($password !== $confirm) {
        die('Passwords do not match.');
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare('INSERT INTO users (firstname, lastname, email, password) VALUES (?, ?, ?, ?)');
    try {
        $stmt->execute([$prenom, $nom, $email, $hashed_password]);
        header('Location: ../login.html?registered=1');
        exit;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            die('Email already exists.');
        }
        die('Registration error: ' . $e->getMessage());
    }
}
?>