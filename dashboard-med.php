<?php
session_start();
require "config/db.php";

if (!isset($_SESSION["id_medecin"])) {
    header("Location: connexion-med.php");
    exit;
}

$idMedecin = $_SESSION["id_medecin"];

// On récupère tous les RDV de ce médecin, avec les infos du patient associé
$stmt = $pdo->prepare(
    "SELECT rv.*, p.nom_p, p.prenom_p, p.telephone, p.email AS email_patient
     FROM rendez_vous rv
     JOIN patient p ON p.id_patient = rv.id_patient
     WHERE rv.id_medecin = ?
     ORDER BY rv.date_reserve ASC, rv.heure_reserve ASC"
);
$stmt->execute([$idMedecin]);
$rdvs = $stmt->fetchAll();

// Petite fonction pour afficher joliment le statut
function badgeStatut($statut) {
    $labels = [
        "en_attente" => ["En attente", "#e8a33d"],
        "valide"     => ["Validé", "#1e8a4c"],
        "change"     => ["Date changée", "#2d6da3"],
    ];
    [$label, $couleur] = $labels[$statut] ?? [$statut, "#888"];
    return "<span style='background:$couleur; color:white; padding:4px 10px; border-radius:12px; font-size:12.5px; font-weight:600;'>$label</span>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mes rendez-vous — Espace médecin</title>
<link rel="stylesheet" href="style1.css">
<style>
  .dash-wrap { max-width: 1000px; margin: 40px auto; padding: 0 20px; }
  .dash-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
  .dash-header h1 { font-size: 22px; color: var(--navy); }

  table.rdv-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border: 1px solid var(--border);
    border-radius: 8px;
    overflow: hidden;
  }
  table.rdv-table th {
    background: var(--blue-light);
    text-align: left;
    padding: 12px 16px;
    font-size: 13px;
    color: var(--navy);
    border-bottom: 1px solid var(--border);
  }
  table.rdv-table td {
    padding: 12px 16px;
    font-size: 14px;
    border-bottom: 1px solid var(--border);
    color: var(--navy);
  }
  table.rdv-table tr:last-child td { border-bottom: none; }

  .empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--gray-text);
    background: white;
    border: 1px solid var(--border);
    border-radius: 8px;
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
    <span style="color:#d7e6f2;"><?= htmlspecialchars($_SESSION["nom_medecin"]) ?></span>
    <a href="deconnexion.php">Déconnexion</a>
  </nav>
</header>

<div class="dash-wrap">
  <div class="dash-header">
    <h1>Mes rendez-vous</h1>
  </div>

  <?php if (empty($rdvs)): ?>
    <div class="empty-state">Vous n'avez aucun rendez-vous pour le moment.</div>
  <?php else: ?>
    <table class="rdv-table">
      <tr>
        <th>Patient</th>
        <th>Contact</th>
        <th>Date demandée</th>
        <th>Heure</th>
        <th>Date validée</th>
        <th>Statut</th>
      </tr>
      <?php foreach ($rdvs as $rdv): ?>
        <tr>
          <td><?= htmlspecialchars($rdv['prenom_p'] . " " . $rdv['nom_p']) ?></td>
          <td>
            <?= htmlspecialchars($rdv['email_patient']) ?><br>
            <span style="color:var(--gray-text); font-size:12.5px;"><?= htmlspecialchars($rdv['telephone']) ?></span>
          </td>
          <td><?= date("d/m/Y", strtotime($rdv['date_reserve'])) ?></td>
          <td><?= substr($rdv['heure_reserve'], 0, 5) ?></td>
          <td><?= $rdv['date_validee'] ? date("d/m/Y", strtotime($rdv['date_validee'])) : "—" ?></td>
          <td><?= badgeStatut($rdv['statut_rdv']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

</body>
</html>