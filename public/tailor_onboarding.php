<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = requireLogin();
if (($user['type'] ?? '') !== 'tailleur') {
    header('Location: index.php');
    exit;
}

$redirect = safeLocalRedirect((string) ($_POST['return'] ?? $_GET['return'] ?? 'index.php'));
$errors = [];
$profile = [];

try {
    $snapshot = $firebaseDb->collection('users')->document((string) $user['uid'])->snapshot();
    if ($snapshot->exists()) {
        $profile = $snapshot->data();
    }
} catch (\Throwable $e) {
    $errors[] = 'Impossible de charger votre profil pour le moment. Veuillez réessayer.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim((string) ($_POST['pseudo'] ?? ''));
    $telephone = preg_replace('/[^0-9]/', '', (string) ($_POST['telephone'] ?? ''));
    if (str_starts_with($telephone, '237')) {
        $telephone = substr($telephone, 3);
    }
    $localisation = trim((string) ($_POST['localisation'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));

    if (!csrfValid()) {
        $errors[] = 'Votre session a expiré. Rechargez la page puis réessayez.';
    }
    if ($pseudo === '' || mb_strlen($pseudo) > 80) {
        $errors[] = 'Indiquez un nom d’atelier ou un nom affiché (80 caractères maximum).';
    }
    if (!preg_match('/^[0-9]{9}$/', $telephone)) {
        $errors[] = 'Entrez un numéro camerounais valide de 9 chiffres.';
    }
    if ($localisation === '' || mb_strlen($localisation) > 120) {
        $errors[] = 'Indiquez votre ville ou votre localisation (120 caractères maximum).';
    }
    if ($description === '' || mb_strlen($description) > 2000) {
        $errors[] = 'Présentez votre atelier en quelques mots (2 000 caractères maximum).';
    }

    if ($errors === []) {
        try {
            $firebaseDb->collection('users')->document((string) $user['uid'])->set([
                'pseudo' => $pseudo,
                'telephone' => '+237' . $telephone,
                'localisation' => $localisation,
                'description' => $description,
                'profile_complete' => true,
                'profile_completed_at' => new DateTime(),
            ], ['merge' => true]);

            $_SESSION['user']['pseudo'] = $pseudo;
            $_SESSION['user']['profile_complete'] = true;
            header('Location: ' . $redirect);
            exit;
        } catch (\Throwable $e) {
            $errors[] = 'Impossible d’enregistrer votre profil. Veuillez réessayer.';
        }
    }

    $profile = array_merge($profile, [
        'pseudo' => $pseudo,
        'telephone' => '+237' . $telephone,
        'localisation' => $localisation,
        'description' => $description,
    ]);
}

$pageTitle = 'Profil tailleur - Tailor Platform';
require __DIR__ . '/../includes/header.php';
?>
<section class="tailor-onboarding container py-5" aria-labelledby="tailorOnboardingTitle">
    <div class="tailor-onboarding-card">
        <p class="login-separator">Votre atelier</p>
        <h1 id="tailorOnboardingTitle">Complétez votre profil de tailleur</h1>
        <p>Ces informations sont nécessaires pour publier des modèles et accéder aux outils réservés aux tailleurs. Vous pouvez continuer à utiliser les autres parties du site et revenir compléter ce profil plus tard.</p>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form method="POST" class="login-form" action="tailor_onboarding.php">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="return" value="<?= e($redirect) ?>">
            <div class="login-field"><label for="tailorPseudo">Nom affiché / nom de l’atelier</label><div class="login-input-group"><input id="tailorPseudo" name="pseudo" maxlength="80" autocomplete="name" required value="<?= e((string) ($profile['pseudo'] ?? $user['pseudo'] ?? '')) ?>"></div></div>
            <div class="login-field"><label for="tailorPhone">Téléphone</label><div class="login-input-group"><span aria-hidden="true">+237</span><input id="tailorPhone" name="telephone" type="tel" inputmode="numeric" pattern="(?:\+?237)?[0-9 ]{9,12}" required value="<?= e(preg_replace('/^\+237/', '', (string) ($profile['telephone'] ?? ''))) ?>" placeholder="690 000 000"></div></div>
            <div class="login-field"><label for="tailorLocation">Ville / localisation</label><div class="login-input-group"><input id="tailorLocation" name="localisation" maxlength="120" autocomplete="address-level2" required value="<?= e((string) ($profile['localisation'] ?? '')) ?>"></div></div>
            <div class="login-field"><label for="tailorDescription">À propos de votre atelier</label><textarea class="form-control" id="tailorDescription" name="description" maxlength="2000" rows="5" required><?= e((string) ($profile['description'] ?? '')) ?></textarea></div>
            <button type="submit" class="login-submit">Enregistrer mon profil tailleur</button>
        </form>
        <p class="login-register"><a href="<?= e($redirect) ?>">Continuer sur le site et compléter plus tard</a></p>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
