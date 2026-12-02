<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed');
}

$redirect = (string) ($_POST['redirect'] ?? 'index.php');
if (
    $redirect === ''
    || preg_match('/[\r\n\\\\]/', $redirect)
    || str_starts_with($redirect, '//')
    || parse_url($redirect, PHP_URL_SCHEME) !== null
    || parse_url($redirect, PHP_URL_HOST) !== null
) {
    $redirect = 'index.php';
}

try {
    if (!csrfValid()) {
        throw new RuntimeException('Invalid sign-in request. Please try again.');
    }

    $idToken = trim((string) ($_POST['id_token'] ?? ''));
    if ($idToken === '' || strlen($idToken) > 16384) {
        throw new RuntimeException('Google sign-in could not be verified. Please try again.');
    }

    // Verify the Firebase ID token with the Admin SDK; never trust browser profile fields.
    $verifiedToken = $firebaseAuth->verifyIdToken($idToken);
    $claims = $verifiedToken->claims();
    $uid = (string) $claims->get('sub');
    $email = (string) $claims->get('email', '');
    $displayName = trim((string) $claims->get('name', ''));

    if ($uid === '' || $email === '') {
        throw new RuntimeException('Google did not provide a usable account.');
    }

    $requestedRole = (string) ($_POST['role'] ?? 'client');
    $requestedRole = in_array($requestedRole, ['client', 'tailleur'], true) ? $requestedRole : 'client';

    $userRef = $firebaseDb->collection('users')->document($uid);
    $profileSnapshot = $userRef->snapshot();
    if (!$profileSnapshot->exists()) {
        $pseudo = $displayName !== '' ? $displayName : (string) strstr($email, '@', true);
        $userRef->set([
            'uid' => $uid,
            'pseudo' => $pseudo,
            'localisation' => '',
            'description' => '',
            'email' => $email,
            'telephone' => '',
            'type' => $requestedRole,
            'photo_profil' => '',
            'photo_couverture' => '',
            'profile_complete' => false,
            'auth_provider' => 'google.com',
            'created_at' => new DateTime(),
        ], ['merge' => true]);
        $profile = [
            'pseudo' => $pseudo,
            'type' => $requestedRole,
            'telephone' => '',
        ];
    } else {
        // Existing account roles and profile data always take precedence over a submitted role.
        $profile = $profileSnapshot->data();
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'uid' => $uid,
        'email' => (string) ($profile['email'] ?? $email),
        'pseudo' => (string) ($profile['pseudo'] ?? $displayName),
        'type' => (string) ($profile['type'] ?? 'client'),
    ];

    header('Location: ' . $redirect);
    exit;
} catch (\Throwable $e) {
    // Keep details and tokens out of the response/session logs.
    $_SESSION['login_error'] = 'Google sign-in failed. Please try again or use email and password.';
    header('Location: ' . $redirect);
    exit;
}
