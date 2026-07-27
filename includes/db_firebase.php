<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../vendor/autoload.php';

use Kreait\Firebase\Factory;

function normalizeAmountToUsd($amount, $currency = 'USD') {
    $amount = floatval($amount);
    if ($currency === 'CDF' || $currency === 'FC') {
        return $amount / 2800;
    }
    return $amount;
}

$serviceAccountPath = __DIR__ . '/secret-key.json';

if (!file_exists($serviceAccountPath)) {
    die("<div class='alert alert-danger m-3'>Erreur : Le fichier 'secret-key.json' est introuvable dans le dossier includes/.</div>");
}

try {
    $factory = (new Factory)
        ->withServiceAccount($serviceAccountPath)
        ->withDatabaseUri('https://gosen-young-people-default-rtdb.firebaseio.com/')
        ->withDefaultStorageBucket('gosen-young-people.appspot.com');

    $database = $factory->createDatabase();
    
    $storage = $factory->createStorage();
    $bucket = $storage->getBucket();

    $firestore = null;

    try {
        $firestore = $factory->createFirestore()->database();
    } catch (Throwable $e) {
        $firestore = null;
    }

    if (!isset($_SESSION['user'])) {
        $rememberUserId = $_COOKIE['remember_user_id'] ?? '';
        $rememberToken = $_COOKIE['remember_token'] ?? '';

        if (!empty($rememberUserId) && !empty($rememberToken)) {
            try {
                $rememberSnapshot = $database->getReference('utilisateurs/' . $rememberUserId)->getSnapshot();
                if ($rememberSnapshot->exists()) {
                    $rememberUser = $rememberSnapshot->getValue();
                    if (!empty($rememberUser['remember_token']) && password_verify($rememberToken, $rememberUser['remember_token'])) {
                        $_SESSION['user'] = [
                            'nom' => $rememberUser['nom'] ?? '',
                            'email' => $rememberUser['email'] ?? '',
                            'role' => $rememberUser['role'] ?? 'participant',
                            'status' => $rememberUser['status'] ?? 'accepte',
                            'profile_image_url' => $rememberUser['profile_image_url'] ?? ''
                        ];
                    }
                }
            } catch (Throwable $e) {
            }
        }
    }
} catch (Exception $e) {
    die('Erreur critique de connexion Firebase : ' . $e->getMessage());
}