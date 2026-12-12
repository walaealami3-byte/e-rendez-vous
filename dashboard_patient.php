<?php
session_start();
require "config/db.php";

if (!isset($_SESSION["id_patient"])) {
    header("Location: connexion.php");
    exit;
}

$idPatient  = $_SESSION["id_patient"];
$nomPatient = $_SESSION["nom_patient"];

// Compte les RDV du patient, par statut
$stmt = $pdo->prepare("SELECT statut_rdv, COUNT(*) AS nb FROM rendez_vous WHERE id_patient = ? GROUP BY statut_rdv");
$stmt->execute([$idPatient]);
$compteurs = ["en_attente" => 0, "valide" => 0, "change" => 0];
foreach ($stmt->fetchAll() as $row) {
    $compteurs[$row["statut_rdv"]] = (int) $row["nb"];
}
$total = array_sum($compteurs);

// Les 3 prochains RDV (les plus récents/à venir)
$stmt = $pdo->prepare(
    "SELECT rv.*, m.nom_m, m.prenom_m
     FROM rendez_vous rv
     JOIN medecin m ON m.id_medecin = rv.id_medecin
     WHERE rv.id_patient = ?
     ORDER BY rv.date_reserve DESC, rv.heure_reserve DESC
     LIMIT 3"
);
$stmt->execute([$idPatient]);
$derniersRdv = $stmt->fetchAll();

function badgeStatut($statut) {
    $labels = [
        "en_attente" => ["En attente", "#e8a33d"],
        "valide"     => ["Confirmé", "#1e8a4c"],
        "change"     => ["Date changée", "#2d6da3"],
    ];
    [$label, $couleur] = $labels[$statut] ?? [$statut, "#888"];
    return "<span style='background:$couleur; color:white; padding:4px 10px; border-radius:12px; font-size:12px; font-weight:600; white-space:nowrap;'>$label</span>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tableau de bord — E-Rendez-vous</title>
<link rel="stylesheet" href="style1.css">
<style>
  .dash-wrap { max-width: 1000px; margin: 40px auto; padding: 0 20px; }

  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 18px;
    margin-bottom: 34px;
  }
  .stat-card {
    background: white; border: 1px solid var(--border); border-radius: 10px;
    padding: 22px 24px;
  }
  .stat-card .num { font-size: 30px; font-weight: 800; color: var(--blue-dark); }
  .stat-card .label { font-size: 13.5px; color: var(--gray-text); margin-top: 4px; }
  .stat-card.total .num { color: var(--navy); }
  .stat-card.attente .num { color: #e8a33d; }
  .stat-card.confirme .num { color: #1e8a4c; }
  .stat-card.change .num { color: #2d6da3; }

  .section-title { font-size: 16px; color: var(--navy); margin-bottom: 14px; font-weight: 600; }

  .action-cards { display: flex; gap: 16px; margin-bottom: 36px; flex-wrap: wrap; }
  .action-card {
    flex: 1; min-width: 220px;
    background: var(--blue-dark); color: white; border-radius: 10px;
    padding: 22px; text-decoration: none;
  }
  .action-card.secondary { background: white; color: var(--navy); border: 1px solid var(--border); }
  .action-card b { display: block; font-size: 15px; margin-bottom: 4px; }
  .action-card span { font-size: 13px; opacity: 0.85; }

  .rdv-card {
    background: white; border: 1px solid var(--border); border-radius: 10px;
    padding: 16px 20px; margin-bottom: 12px;
    display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;
  }
  .rdv-card .rdv-info b { display:block; font-size: 14.5px; color: var(--navy); }
  .rdv-card .rdv-info span { font-size: 13px; color: var(--gray-text); }

  .empty-state {
    text-align: center; padding: 40px 20px; color: var(--gray-text);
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

  <div class="stats-grid">
    <div class="stat-card total">
      <div class="num"><?= $total ?></div>
      <div class="label">Rendez-vous au total</div>
    </div>
    <div class="stat-card attente">
      <div class="num"><?= $compteurs['en_attente'] ?></div>
      <div class="label">En attente</div>
    </div>
    <div class="stat-card confirme">
      <div class="num"><?= $compteurs['valide'] ?></div>
      <div class="label">Confirmés</div>
    </div>
    <div class="stat-card change">
      <div class="num"><?= $compteurs['change'] ?></div>
      <div class="label">Date changée</div>
    </div>
  </div>

  <div class="action-cards">
    <a href="reserverRDV.php" class="action-card">
      <b>+ Réserver un rendez-vous</b>
      <span>Choisissez un département, un médecin et un créneau</span>
    </a>
    <a href="mes_rendezvous.php" class="action-card secondary">
      <b>Voir tous mes rendez-vous</b>
      <span>Consultez l'historique complet et leur statut</span>
    </a>
  </div>

  <div class="section-title">Derniers rendez-vous</div>

  <?php if (empty($derniersRdv)): ?>
    <div class="empty-state">
      Vous n'avez pas encore de rendez-vous. <a href="reserverRDV.php">Réservez-en un maintenant</a>.
    </div>
  <?php else: ?>
    <?php foreach ($derniersRdv as $rdv): ?>
      <div class="rdv-card">
        <div class="rdv-info">
          <b>Dr. <?= htmlspecialchars($rdv['prenom_m'] . " " . $rdv['nom_m']) ?></b>
          <span><?= date("d/m/Y", strtotime($rdv['date_reserve'])) ?> à <?= substr($rdv['heure_reserve'], 0, 5) ?></span>
        </div>
        <?= badgeStatut($rdv['statut_rdv']) ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

</div>

</body>
</html>