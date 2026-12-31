<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';

// Cette page doit rester accessible avant l'authentification.
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Méthode non autorisée.');
}

if (is_post()) {
    check_csrf();
}

if ($me !== null) {
    go(!empty($_SESSION['rotation']) ? 'admin/compte.php' : 'admin/index.php');
}

$name = '';
$errors = [];

if (is_post()) {
    $name = trim(value($_POST, 'nom'));
    $password = value($_POST, 'mot_de_passe');

    // auth.php applique le blocage après cinq échecs et vérifie le hachage.
    $account = login_attempt($name, $password);

    if ($account !== false) {
        if (!session_regenerate_id(true)) {
            http_response_code(500);
            exit('La connexion ne peut pas aboutir. Veuillez réessayer.');
        }

        $_SESSION = [
            'admin_id' => (int) $account['id'],
            'last'     => time(),
            'stamp'    => hash('sha256', $account['mot_de_passe_hash']),
            'csrf'     => bin2hex(random_bytes(32)),
            'rotation' => $password === 'Admin@1234',
        ];

        go($_SESSION['rotation'] ? 'admin/compte.php' : 'admin/index.php');
    }

    $errors[] = 'Connexion impossible. Vérifiez vos identifiants ou réessayez dans 15 minutes.';
}

$title = 'Connexion administrateur';
$public = true;
require dirname(__DIR__) . '/header.php';
?>
<div class="auth-content">
    <div class="eyebrow">Espace privé</div>
    <h1>Connexion administrateur</h1>
    <p>Identifiez-vous pour administrer votre inventaire.</p>
</div>

<?php errors_html($errors); ?>

<form method="post" action="<?= h(url('admin/login.php')) ?>">
    <?= csrf_field() ?>

    <label class="field" for="nom">
        <span>Nom d’utilisateur</span>
        <input class="control" id="nom" name="nom" type="text"
               value="<?= h($name) ?>" maxlength="50" required
               autocomplete="username" autocapitalize="none" spellcheck="false" autofocus>
    </label>

    <label class="field" for="mot_de_passe">
        <span>Mot de passe</span>
        <input class="control" id="mot_de_passe" name="mot_de_passe" type="password"
               maxlength="72" required autocomplete="current-password">
    </label>

    <button class="btn btn-main btn-block" type="submit">
        Se connecter <i class="bi bi-arrow-right" aria-hidden="true"></i>
    </button>
</form>

<a class="back-link" style="margin-top:16px" href="<?= h(url('index.php')) ?>">
    <i class="bi bi-arrow-left" aria-hidden="true"></i> Retour à l’inventaire public
</a>

<?php require dirname(__DIR__) . '/footer.php'; ?>
