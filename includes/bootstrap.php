<?php
	declare(strict_types=1);
	
	// Load classes before starting the session.
	require_once __DIR__ . '/../vendor/autoload.php';
	
	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}
	
	$useEmulator = (getenv('APP_ENV') === 'local');
	if ($useEmulator) {
		ini_set('display_errors', '1');
		error_reporting(E_ALL);
	}
	
	use Kreait\Firebase\Factory;
	
	$clePathEnvironment = __DIR__ . '/../cle-firebase.json';
	putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $clePathEnvironment);
	
	try {
		if ($useEmulator) {
			$firebaseFactory = require __DIR__ . '/firebase_local.php';
		} else {
			$clePath = __DIR__ . '/../cle-firebase.json';
			if (!file_exists($clePath)) {
				throw new \Exception("cle Firebase introuvable : $clePath");
			}
			putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $clePath);
			$firebaseFactory = (new Factory)->withServiceAccount($clePath);
		}
		$firebaseFactory = $firebaseFactory->withFirestoreClientConfig(['transport' => 'rest']);
		$firebaseAuth = $firebaseFactory->createAuth();
		$firebaseDb = $firebaseFactory->createFirestore()->database();
	} catch (\Throwable $e) {
		die('Fatal: Erreur d’initialisation Firebase :: ' . $e->getMessage());
	}
	
	function e(string $value): string {
		return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
	}
	
	function formatPrice(float $price): string {
		return number_format($price, 0, ',', ' ') . ' FCFA';
	}
	
	function etatCommande(string $statut): array {
		$etats = [
			'en_attente' => ['Initiée', 33, 'secondary'],
			'en_cours' => ['En cours de confection', 66, 'warning'],
			'termine' => ['Terminée', 100, 'success'],
		];
		return $etats[$statut] ?? $etats['en_attente'];
	}
	
	function currentUser(): ?array {
		return $_SESSION['user'] ?? null;
	}

    /** Allow only same-site return paths for post-login and onboarding redirects. */
    function safeLocalRedirect(string $target): string {
        if ($target === '' || preg_match('/[\r\n\\\\]/', $target) || str_starts_with($target, '//')
            || parse_url($target, PHP_URL_SCHEME) !== null || parse_url($target, PHP_URL_HOST) !== null) {
            return 'index.php';
        }
        return $target;
    }
	
	/** Require a role; incomplete new tailor profiles may browse but not use tailor-only tools. */
	function requireRole(string $role): array {
		$user = $_SESSION['user'] ?? null;
		if ($user === null || ($user['type'] ?? '') !== $role) {
			header('Location: index.php');
			exit;
		}

        if ($role === 'tailleur') {
            $complete = $user['profile_complete'] ?? null;
            if ($complete === null) {
                // Refresh older active sessions so recently-upgraded incomplete accounts are gated too.
                try {
                    global $firebaseDb;
                    $snapshot = $firebaseDb->collection('users')->document((string) $user['uid'])->snapshot();
                    $profile = $snapshot->exists() ? $snapshot->data() : [];
                    $complete = (bool) ($profile['profile_complete'] ?? true);
                } catch (\\Throwable $e) {
                    $complete = true; // do not lock out legacy users during a temporary Firebase outage
                }
                $_SESSION['user']['profile_complete'] = $complete;
            }
            if (!$complete) {
                $return = safeLocalRedirect((string) ($_SERVER['REQUEST_URI'] ?? 'index.php'));
                header('Location: tailor_onboarding.php?return=' . rawurlencode($return));
                exit;
            }
        }
		return $user;
	}
	
	function requireLogin(): array {
		$user = $_SESSION['user'] ?? null;
		if ($user === null) {
			header('Location: index.php');
			exit;
		}
		return $user;
	}

	function csrfToken(): string {
		if (empty($_SESSION['csrf'])) {
			$_SESSION['csrf'] = bin2hex(random_bytes(16));
		}
		return $_SESSION['csrf'];
	}
	
	function csrfValid(): bool {
		return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''));
	}
	
	function flash(string $type, string $message): void {
		$_SESSION['flash'] = [$type, $message];
	}
	
	function takeFlash(): ?array {
		$f = $_SESSION['flash'] ?? null;
		unset($_SESSION['flash']);
		return $f;
	}
?>
