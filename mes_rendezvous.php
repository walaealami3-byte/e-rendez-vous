<?php
session_start();
require "config/db.php";

if (!isset($_SESSION["id_patient"])) {
    header("Location: connexion.php");
    exit;
}

$idPatient = $_SESSION["id_patient"];
$nomPatient = $_SESSION["nom_patient"];

// Récupère tous les RDV du patient, avec les infos du médecin
$stmt = $pdo->prepare(
    "SELECT rv.*, m.nom_m, m.prenom_m
     FROM rendez_vous rv
     JOIN medecin m ON m.id_medecin = rv.id_medecin
     WHERE rv.id_patient = ?
     ORDER BY rv.date_reserve DESC, rv.heure_reserve DESC"
);
$stmt->execute([$idPatient]);
$rdvs = $stmt->fetchAll();

function badgeStatut($statut) {
    $labels = [
        "en_attente" => ["En attente de confirmation", "#e8a33d"],
        "valide"     => ["Confirmé", "#1e8a4c"],
        "change"     => ["Nouvelle date proposée", "#2d6da3"],
    ];
    [$label, $couleur] = $labels[$statut] ?? [$statut, "#888"];
    return "<span style='background:$couleur; color:white; padding:5px 12px; border-radius:12px; font-size:12.5px; font-weight:600; white-space:nowrap;'>$label</span>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mes rendez-vous — E-Rendez-vous</title>
<link rel="stylesheet" href="style1.css">
<style>
  .dash-wrap { max-width: 900px; margin: 40px auto; padding: 0 20px; }
  .dash-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
  .dash-header h1 { font-size: 22px; color: var(--navy); }
  .btn-nouveau {
    background: var(--blue-dark); color: white; padding: 10px 20px;
    border-radius: 6px; font-size: 13.5px; font-weight: 600; text-decoration: none;
  }

  .rdv-card {
    background: white; border: 1px solid var(--border); border-radius: 10px;
    padding: 20px 24px; margin-bottom: 16px;
  }
  .rdv-top { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 14px; }
  .rdv-info b { display: block; font-size: 15.5px; margin-bottom: 6px; color: var(--navy); }
  .rdv-info .sub { color: var(--gray-text); font-size: 13.5px; }

  .note-changement {
    margin-top: 12px; padding-top: 12px; border-top: 1px dashed var(--border);
    font-size: 13.5px; color: #2d6da3;
  }

  .empty-state {
    text-align: center; padding: 60px 20px; color: var(--gray-text);
    background: white; border: 1px solid var(--border); border-radius: 8px;
  }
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

  <p style="font-size:22px; color:var(--navy); margin-bottom:26px;">
    Bonjour, <b><?= htmlspecialchars(mb_strtoupper($nomPatient, 'UTF-8')) ?></b> 👋
  </p>

  <div class="dash-header">
    <h1>Mes rendez-vous</h1>
    <a href="reserverRDV.php" class="btn-nouveau">+ Nouveau rendez-vous</a>
  </div>

  <?php if (empty($rdvs)): ?>
    <div class="empty-state">
      Vous n'avez pas encore de rendez-vous. <a href="reserverRDV.php">Réservez-en un maintenant</a>.
    </div>
  <?php else: ?>

    <?php foreach ($rdvs as $rdv): ?>
      <div class="rdv-card">
        <div class="rdv-top">
          <div class="rdv-info">
            <b>Dr. <?= htmlspecialchars($rdv['prenom_m'] . " " . $rdv['nom_m']) ?></b>
            <span class="sub">
              Date demandée : <?= date("d/m/Y", strtotime($rdv['date_reserve'])) ?>
              à <?= substr($rdv['heure_reserve'], 0, 5) ?>
            </span>
          </div>
          <div><?= badgeStatut($rdv['statut_rdv']) ?></div>
        </div>

        <?php if ($rdv['statut_rdv'] === 'change'): ?>
          <div class="note-changement">
            ⓘ La secrétaire a proposé une nouvelle date :
            <strong>
              <?= date("d/m/Y", strtotime($rdv['date_validee'])) ?> à <?= substr($rdv['heure_reserve'], 0, 5) ?>
            </strong>
          </div>
        <?php elseif ($rdv['statut_rdv'] === 'valide'): ?>
          <div class="note-changement" style="color:#1e8a4c;">
            ✓ Votre rendez-vous est confirmé pour le <?= date("d/m/Y", strtotime($rdv['date_validee'])) ?>.
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

  <?php endif; ?>
</div>

</body>
</html>