<?php
session_start();
require "config/db.php";

if (isset($_SESSION["id_medecin"])) {
    header("Location: dashboard-med.php");
    exit;
}

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email      = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["mot_de_passe"] ?? "";

    if ($email === "" || $motDePasse === "") {
        $erreur = "Merci de remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM medecin WHERE email = ?");
        $stmt->execute([$email]);
        $medecin = $stmt->fetch();

        if ($medecin && password_verify($motDePasse, $medecin["mot_de_passe"])) {
            $_SESSION["id_medecin"]   = $medecin["id_medecin"];
            $_SESSION["nom_medecin"]  = "Dr. " . $medecin["prenom_m"] . " " . $medecin["nom_m"];

            header("Location: dashboard-med.php");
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
<title>Espace médecin — Connexion</title>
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
    <a href="connexion.php">Espace patient</a>
  </nav>
</header>

<div class="form-wrapper">
  <h1>Espace médecin</h1>
  <p class="subtitle">Connectez-vous pour consulter vos rendez-vous.</p>

  <?php if ($erreur): ?>
    <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
  <?php endif; ?>

  <form method="POST" action="connexion-med.php">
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
</div>

</body>
</html>