<?php
session_start();
require "config/db.php";

$erreurs = [];
$succes = false;

// Si le formulaire a été soumis (méthode POST)
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. Récupération des données envoyées par le formulaire
    $nom            = trim($_POST["nom"] ?? "");
    $prenom         = trim($_POST["prenom"] ?? "");
    $email          = trim($_POST["email"] ?? "");
    $motDePasse     = $_POST["mot_de_passe"] ?? "";
    $confirmation   = $_POST["confirmation"] ?? "";
    $telephone      = trim($_POST["telephone"] ?? "");
    $dateNaissance  = $_POST["date_naissance"] ?? null;
    $sexe           = $_POST["sexe"] ?? null;
    $ville          = trim($_POST["ville"] ?? "");
    $region         = trim($_POST["region"] ?? "");

    // 2. Validation des champs obligatoires
    if ($nom === "" || $prenom === "" || $email === "" || $motDePasse === "") {
        $erreurs[] = "Merci de remplir tous les champs obligatoires.";
    }

    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email n'est pas valide.";
    }

    if (strlen($motDePasse) < 6) {
        $erreurs[] = "Le mot de passe doit contenir au moins 6 caractères.";
    }

    if ($motDePasse !== $confirmation) {
        $erreurs[] = "Les deux mots de passe ne correspondent pas.";
    }

    // 3. Vérifier que l'email n'est pas déjà utilisé
    if (empty($erreurs)) {
        $stmt = $pdo->prepare("SELECT id_patient FROM patient WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erreurs[] = "Cet email est déjà associé à un compte.";
        }
    }

    // 4. Si tout est valide, on enregistre le patient
    if (empty($erreurs)) {
        // On ne stocke JAMAIS le mot de passe en clair : password_hash() le transforme
        // en une chaîne hashée (bcrypt), impossible à retrouver même en cas de fuite de données.
        $motDePasseHash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "INSERT INTO patient (nom_p, prenom_p, email, mot_de_passe, telephone, date_naissance, sexe, ville, region)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $nom, $prenom, $email, $motDePasseHash, $telephone, $dateNaissance ?: null,
            $sexe ?: null, $ville ?: null, $region ?: null
        ]);

        $succes = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inscription — E-Rendez-vous</title>
<link rel="stylesheet" href="style1.css">
</head>
<body>

<header>
  <a href="index1.html" class="brand">
    <div class="crest">⚕</div>
    E-Rendez-vous — CHU
  </a>
  <nav>
    <a href="index1.html">Accueil</a>
    <a href="connexion.php">Se connecter</a>
  </nav>
</header>

<div class="form-wrapper">
  <h1>Créer un compte patient</h1>
  <p class="subtitle">Inscrivez-vous pour pouvoir réserver un rendez-vous.</p>

  <?php if ($succes): ?>
    <div class="alert alert-success">
      Votre compte a bien été créé ! Vous pouvez maintenant
      <a href="connexion.php">vous connecter</a>.
    </div>
  <?php else: ?>

    <?php if (!empty($erreurs)): ?>
      <div class="alert alert-error">
        <?php foreach ($erreurs as $e): ?>
          <?= htmlspecialchars($e) ?><br>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="inscription.php">

      <div class="field-row-2">
        <div class="field">
          <label for="nom">Nom *</label>
          <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
        </div>
        <div class="field">
          <label for="prenom">Prénom *</label>
          <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required>
        </div>
      </div>

      <div class="field">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>

      <div class="field-row-2">
        <div class="field">
          <label for="mot_de_passe">Mot de passe *</label>
          <input type="password" id="mot_de_passe" name="mot_de_passe" required>
        </div>
        <div class="field">
          <label for="confirmation">Confirmer le mot de passe *</label>
          <input type="password" id="confirmation" name="confirmation" required>
        </div>
      </div>

      <div class="field">
        <label for="telephone">Téléphone</label>
        <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
      </div>

      <div class="field">
        <label for="date_naissance">Date de naissance</label>
        <input type="date" id="date_naissance" name="date_naissance" value="<?= htmlspecialchars($_POST['date_naissance'] ?? '') ?>">
      </div>

      <div class="field">
        <label for="sexe">Sexe</label>
        <select id="sexe" name="sexe">
          <option value="">Sélectionner...</option>
          <option value="M" <?= ($_POST['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>Homme</option>
          <option value="F" <?= ($_POST['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>Femme</option>
        </select>
      </div>

      <div class="field-row-2">
        <div class="field">
          <label for="ville">Ville</label>
          <input type="text" id="ville" name="ville" value="<?= htmlspecialchars($_POST['ville'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="region">Région</label>
          <input type="text" id="region" name="region" value="<?= htmlspecialchars($_POST['region'] ?? '') ?>">
        </div>
      </div>

      <button type="submit" class="btn-submit">Créer mon compte</button>
    </form>

    <div class="form-footer">
      Déjà un compte ? <a href="connexion.php">Se connecter</a>
    </div>

  <?php endif; ?>
</div>

</body>
</html>