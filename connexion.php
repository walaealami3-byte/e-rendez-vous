<?php
session_start();
require "config/db.php";

// Si le patient est déjà connecté, on le renvoie directement vers la réservation
if (isset($_SESSION["id_patient"])) {
    header("Location: dashboard_patient.php");
    exit;
}

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email      = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["mot_de_passe"] ?? "";

    if ($email === "" || $motDePasse === "") {
        $erreur = "Merci de remplir tous les champs.";
    } else {
        // On cherche le patient par email
        $stmt = $pdo->prepare("SELECT * FROM patient WHERE email = ?");
        $stmt->execute([$email]);
        $patient = $stmt->fetch();

        // password_verify() compare le mot de passe tapé avec le hash stocké en base
        // (on ne peut jamais "décoder" un hash, on peut seulement vérifier une correspondance)
        if ($patient && password_verify($motDePasse, $patient["mot_de_passe"])) {
            // Connexion réussie : on démarre la session du patient
            $_SESSION["id_patient"] = $patient["id_patient"];
            $_SESSION["nom_patient"] = $patient["prenom_p"] . " " . $patient["nom_p"];

            header("Location: dashboard_patient.php");
            exit;
        } else {
            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — E-Rendez-vous</title>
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
    <a href="inscription.php">Créer un compte</a>
  </nav>
</header>

<div class="form-wrapper">
  <h1>Se connecter</h1>
  <p class="subtitle">Connectez-vous pour réserver ou consulter vos rendez-vous.</p>

  <?php if ($erreur): ?>
    <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
  <?php endif; ?>

  <form method="POST" action="connexion.php">
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </div>

    <div class="field">
      <label for="mot_de_passe">Mot de passe</label>
      <input type="password" id="mot_de_passe" name="mot_de_passe" required>
    </div>

    <button type="submit" class="btn-submit">Se connecter</button>
  </form>

  <div class="form-footer">
    Pas encore de compte ? <a href="inscription.php">S'inscrire</a>
  </div>
</div>

</body>
</html>