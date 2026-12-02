<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed');
}

$redirect = safeLocalRedirect((string) ($_POST['redirect'] ?? 'index.php'));

try {
    if (!csrfValid()) {
        throw new RuntimeException('Invalid sign-in request. Please try again.');
    }

    $idToken = trim((string) ($_POST['id_token'] ?? ''));
    if ($idToken === '' || strlen($idToken) > 16384) {
        throw new RuntimeException('Google sign-in could not be verified. Please try again.');
    }

    // Verify the Firebase ID token server-side; never trust browser profile fields.
    $verifiedToken = $firebaseAuth->verifyIdToken($idToken);
    $claims = $verifiedToken->claims();
    $uid = (string) $claims->get('sub');
    $email = (string) $claims->get('email', '');
    $displayName = trim((string) $claims->get('name', ''));
    if ($uid === '' || $email === '') {
        throw new RuntimeException('Google did not provide a usable account.');
    }

    $roleFlow = (string) ($_POST['role_flow'] ?? 'login');
    $requestedRole = (string) ($_POST['role'] ?? 'client');
    $isRegistrationChoice = $roleFlow === 'registration';
    $requestedRole = $isRegistrationChoice && $requestedRole === 'tailleur' ? 'tailleur' : 'client';

    $userRef = $firebaseDb->collection('users')->document($uid);
    $profileSnapshot = $userRef->snapshot();
    if (!$profileSnapshot->exists()) {
        $pseudo = $displayName !== '' ? $displayName : (string) strstr($email, '@', true);
        $profile = [
            'uid' => $uid,
            'pseudo' => $pseudo,
            'localisation' => '',
            'description' => '',
            'email' => $email,
            'telephone' => '',
            'type' => $requestedRole,
            'photo_profil' => '',
            'photo_couverture' => '',
            'profile_complete' => $requestedRole !== 'tailleur',
            'auth_provider' => 'google.com',
            'created_at' => new DateTime(),
        ];
        $userRef->set($profile, ['merge' => true]);
    } else {
        $profile = $profileSnapshot->data();
        // A deliberate "Continue as a tailor" choice during registration upgrades a client.
        // Normal sign-ins never change an existing role. Tailor completion remains pending.
        if ($isRegistrationChoice && $requestedRole === 'tailleur' && ($profile['type'] ?? 'client') !== 'tailleur') {
            $profile['type'] = 'tailleur';
            $profile['profile_complete'] = false;
            $profile['tailor_profile_started_at'] = new DateTime();
            $userRef->set([
                'type' => 'tailleur',
                'profile_complete' => false,
                'tailor_profile_started_at' => $profile['tailor_profile_started_at'],
            ], ['merge' => true]);
        }
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'uid' => $uid,
        'email' => (string) ($profile['email'] ?? $email),
        'pseudo' => (string) ($profile['pseudo'] ?? $displayName),
        'type' => (string) ($profile['type'] ?? 'client'),
        'profile_complete' => (bool) ($profile['profile_complete'] ?? true),
    ];

    if ($_SESSION['user']['type'] === 'tailleur' && !$_SESSION['user']['profile_complete']) {
        header('Location: tailor_onboarding.php?return=' . rawurlencode($redirect));
        exit;
    }

    header('Location: ' . $redirect);
    exit;
} catch (\Throwable $e) {
    $_SESSION['login_error'] = 'Google sign-in failed. Please try again or use email and password.';
    header('Location: ' . $redirect);
    exit;
}
