<?php
// core/Auth.php
require_once __DIR__ . '/../config/db.php';

class Auth {
    public static function login($email, $password) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            unset($user['password_hash']);
            $_SESSION['user'] = $user;
            return true;
        }
        return false;
    }

    public static function register($name, $email, $password) {
        global $pdo;
        // Check trùng email
        $check = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $check->execute([':email' => $email]);
        if ($check->fetch()) return false;

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)");
        $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':hash'  => $hash
        ]);
        return true;
    }

    public static function logout() {
        unset($_SESSION['user']);
        session_destroy();
    }
}
