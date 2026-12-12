<?php
session_start();
require "config/db.php";

if (isset($_SESSION["id_secretaire"])) {
    header("Location: dashboard-secret.php");
    exit;
}

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email      = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["mot_de_passe"] ?? "";

    if ($email === "" || $motDePasse === "") {
        $erreur = "Merci de remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM secretaire WHERE email = ?");
        $stmt->execute([$email]);
        $secretaire = $stmt->fetch();

        if ($secretaire && password_verify($motDePasse, $secretaire["mot_de_passe"])) {
            $_SESSION["id_secretaire"]  = $secretaire["id_secretaire"];
            $_SESSION["nom_secretaire"] = $secretaire["prenom_s"] . " " . $secretaire["nom_s"];

            header("Location: dashboard-secret.php");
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
<title>Espace secrétaire — Connexion</title>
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
  <h1>Espace secrétaire</h1>
  <p class="subtitle">Connectez-vous pour gérer les demandes de rendez-vous.</p>

  <?php if ($erreur): ?>
    <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
  <?php endif; ?>

  <form method="POST" action="connexion-secret.php">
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