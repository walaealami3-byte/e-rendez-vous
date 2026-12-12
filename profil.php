<?php
session_start();
require "config/db.php";

if (!isset($_SESSION["id_patient"])) {
    header("Location: connexion.php");
    exit;
}

$idPatient = $_SESSION["id_patient"];
$erreurs = [];
$succes = false;

// --- Traitement de la modification du profil ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom            = trim($_POST["nom"] ?? "");
    $prenom         = trim($_POST["prenom"] ?? "");
    $email          = trim($_POST["email"] ?? "");
    $telephone      = trim($_POST["telephone"] ?? "");
    $dateNaissance  = $_POST["date_naissance"] ?? null;
    $sexe           = $_POST["sexe"] ?? null;
    $ville          = trim($_POST["ville"] ?? "");
    $region         = trim($_POST["region"] ?? "");

    if ($nom === "" || $prenom === "" || $email === "") {
        $erreurs[] = "Le nom, le prénom et l'email sont obligatoires.";
    }
    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email n'est pas valide.";
    }

    // Vérifie que l'email n'est pas déjà utilisé par un AUTRE compte
    if (empty($erreurs)) {
        $stmt = $pdo->prepare("SELECT id_patient FROM patient WHERE email = ? AND id_patient != ?");
        $stmt->execute([$email, $idPatient]);
        if ($stmt->fetch()) {
            $erreurs[] = "Cet email est déjà utilisé par un autre compte.";
        }
    }

    if (empty($erreurs)) {
        $stmt = $pdo->prepare(
            "UPDATE patient
             SET nom_p = ?, prenom_p = ?, email = ?, telephone = ?, date_naissance = ?, sexe = ?, ville = ?, region = ?
             WHERE id_patient = ?"
        );
        $stmt->execute([
            $nom, $prenom, $email, $telephone ?: null, $dateNaissance ?: null,
            $sexe ?: null, $ville ?: null, $region ?: null, $idPatient
        ]);

        // On met à jour le nom affiché dans la session (utilisé dans les messages "Bonjour, X")
        $_SESSION["nom_patient"] = $prenom . " " . $nom;

        $succes = true;
    }
}

$stmt = $pdo->prepare("SELECT * FROM patient WHERE id_patient = ?");
$stmt->execute([$idPatient]);
$patient = $stmt->fetch();

$labelsSexe = ["M" => "Homme", "F" => "Femme"];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon profil — E-Rendez-vous</title>
<link rel="stylesheet" href="style1.css">
<style>
  .dash-wrap { max-width: 700px; margin: 40px auto; padding: 0 20px; }
  .dash-header h1 { font-size: 22px; color: var(--navy); margin-bottom: 24px; }

  .profil-card {
    background: white; border: 1px solid var(--border); border-radius: 10px;
    padding: 30px 34px;
  }

  .profil-avatar {
    width: 64px; height: 64px; border-radius: 50%;
    background: var(--blue-light); color: var(--blue-dark);
    display: flex; align-items: center; justify-content: center;
    font-size: 26px; font-weight: 700; margin-bottom: 20px;
  }

  .profil-row {
    display: flex; justify-content: space-between;
    padding: 12px 0; border-bottom: 1px solid var(--border);
    font-size: 14.5px;
  }
  .profil-row:last-child { border-bottom: none; }
  .profil-row span:first-child { color: var(--gray-text); }
  .profil-row span:last-child { font-weight: 600; color: var(--navy); }

  .dash-header { display: flex; justify-content: space-between; align-items: center; }
  .btn-modifier {
    background: var(--blue-dark); color: white; border: none;
    padding: 10px 20px; border-radius: 6px; font-size: 13.5px; font-weight: 600; cursor: pointer;
  }
  .btn-annuler {
    background: white; color: var(--navy); border: 1px solid var(--border);
    padding: 10px 20px; border-radius: 6px; font-size: 13.5px; font-weight: 600; cursor: pointer;
  }

  .edit-form { display: none; }
  .edit-form.visible { display: block; }
  .profil-card.hidden { display: none; }

  .field { margin-bottom: 16px; }
  .field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--navy); }
  .field input, .field select {
    width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 6px; font-size: 14px;
  }
  .field-row-2 { display: flex; gap: 14px; }
  .field-row-2 .field { flex: 1; }
  .form-actions { display: flex; gap: 10px; margin-top: 20px; }
</style>
</head>
<body>

<header>
  <a href="index1.html" class="brand">
    <div class="crest">⚕</div>
    E-Rendez-vous — CHU
  </a>
  <nav>
    <a href="index1.html">Accueil</a>
    <a href="dashboard_patient.php">Tableau de bord</a>
    <a href="reserverRDV.php">Réserver un rendez-vous</a>
    <a href="mes_rendezvous.php">Mes rendez-vous</a>
    <a href="profil.php" style="display:flex; align-items:center; gap:6px;">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Mon profil
    </a>
    <a href="deconnexion.php">Déconnexion</a>
  </nav>
</header>

<div class="dash-wrap">
  <div class="dash-header">
    <h1>Mon profil</h1>
    <button type="button" class="btn-modifier" id="btn-toggle-edit">Modifier mes informations</button>
  </div>

  <?php if ($succes): ?>
    <div class="alert alert-success">Vos informations ont bien été mises à jour.</div>
  <?php endif; ?>

  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-error">
      <?php foreach ($erreurs as $e): ?>
        <?= htmlspecialchars($e) ?><br>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Mode consultation -->
  <div class="profil-card" id="vue-consultation">
    <div class="profil-avatar">
      <?= htmlspecialchars(mb_strtoupper(mb_substr($patient['prenom_p'], 0, 1) . mb_substr($patient['nom_p'], 0, 1), 'UTF-8')) ?>
    </div>

    <div class="profil-row"><span>Nom</span><span><?= htmlspecialchars($patient['nom_p']) ?></span></div>
    <div class="profil-row"><span>Prénom</span><span><?= htmlspecialchars($patient['prenom_p']) ?></span></div>
    <div class="profil-row"><span>Email</span><span><?= htmlspecialchars($patient['email']) ?></span></div>
    <div class="profil-row"><span>Téléphone</span><span><?= htmlspecialchars($patient['telephone'] ?: '—') ?></span></div>
    <div class="profil-row"><span>Date de naissance</span><span><?= $patient['date_naissance'] ? date("d/m/Y", strtotime($patient['date_naissance'])) : '—' ?></span></div>
    <div class="profil-row"><span>Sexe</span><span><?= $labelsSexe[$patient['sexe']] ?? '—' ?></span></div>
    <div class="profil-row"><span>Ville</span><span><?= htmlspecialchars($patient['ville'] ?: '—') ?></span></div>
    <div class="profil-row"><span>Région</span><span><?= htmlspecialchars($patient['region'] ?: '—') ?></span></div>
    <div class="profil-row"><span>Membre depuis</span><span><?= date("d/m/Y", strtotime($patient['date_inscription'])) ?></span></div>
  </div>

  <!-- Mode édition -->
  <div class="profil-card edit-form" id="vue-edition">
    <form method="POST" action="profil.php">

      <div class="field-row-2">
        <div class="field">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($patient['nom_p']) ?>" required>
        </div>
        <div class="field">
          <label for="prenom">Prénom</label>
          <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($patient['prenom_p']) ?>" required>
        </div>
      </div>

      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($patient['email']) ?>" required>
      </div>

      <div class="field">
        <label for="telephone">Téléphone</label>
        <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($patient['telephone'] ?? '') ?>">
      </div>

      <div class="field">
        <label for="date_naissance">Date de naissance</label>
        <input type="date" id="date_naissance" name="date_naissance" value="<?= htmlspecialchars($patient['date_naissance'] ?? '') ?>">
      </div>

      <div class="field">
        <label for="sexe">Sexe</label>
        <select id="sexe" name="sexe">
          <option value="">Sélectionner...</option>
          <option value="M" <?= $patient['sexe'] === 'M' ? 'selected' : '' ?>>Homme</option>
          <option value="F" <?= $patient['sexe'] === 'F' ? 'selected' : '' ?>>Femme</option>
        </select>
      </div>

      <div class="field-row-2">
        <div class="field">
          <label for="ville">Ville</label>
          <input type="text" id="ville" name="ville" value="<?= htmlspecialchars($patient['ville'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="region">Région</label>
          <input type="text" id="region" name="region" value="<?= htmlspecialchars($patient['region'] ?? '') ?>">
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-modifier">Enregistrer les modifications</button>
        <button type="button" class="btn-annuler" id="btn-annuler-edit">Annuler</button>
      </div>
    </form>
  </div>

</div>

<script>
  const btnToggle = document.getElementById("btn-toggle-edit");
  const btnAnnuler = document.getElementById("btn-annuler-edit");
  const vueConsultation = document.getElementById("vue-consultation");
  const vueEdition = document.getElementById("vue-edition");

  function activerEdition() {
    vueConsultation.classList.add("hidden");
    vueEdition.classList.add("visible");
    btnToggle.style.display = "none";
  }
  function annulerEdition() {
    vueConsultation.classList.remove("hidden");
    vueEdition.classList.remove("visible");
    btnToggle.style.display = "inline-block";
  }

  btnToggle.addEventListener("click", activerEdition);
  btnAnnuler.addEventListener("click", annulerEdition);

  <?php if (!empty($erreurs)): ?>
    // Si le formulaire a été soumis avec des erreurs, on rouvre directement le mode édition
    activerEdition();
  <?php endif; ?>
</script>

</body>
</html>