<?php

require_once __DIR__ . '/../database/db.php';

class User{

    public static function register ($first_name, $last_name, $email, $password){
        $pdo = db();

        $statement = $pdo->prepare("SELECT id FROM users WHERE email = ?");

        if ($statement->fetch()){
            return false;
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $statement = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)");

        $statement->execute([
            $first_name,
            $last_name, 
            $email,
            $password_hash
        ]);

        return true;
    }

    public static function login($email, $password){
        $pdo = db();

        $statement = $pdo->prepare("SELECT * FROM users WHERE email = ?");

        $statement->execute([$email]);

        $user = $statement->fetch();

        if (!$user){
            return false;
        }

        if (!password_verify($password, $user['password_hash'])){
            return false;
        }

        return $user['id'];
    }
}