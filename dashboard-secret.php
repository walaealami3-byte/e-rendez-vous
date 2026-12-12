<?php
session_start();
require "config/db.php";
require_once 'fonctions_creneau.php';

if (!isset($_SESSION["id_secretaire"])) {
    header("Location: connexion-secret.php");
    exit;
}

$idSecretaire = $_SESSION["id_secretaire"];

// Créneaux horaires proposés
$CRENEAUX_JOUR = ["08:30","09:00","09:30","10:00","10:30","11:00","11:30",
                  "13:00","13:30","14:00","14:30","15:00","15:30","16:00"];

/**
 * Créneaux occupés pour un médecin (hors RDV en cours de traitement)
 */
function creneauxOccupes($pdo, $idMedecin, $idRdvAExclure) {
    $stmt = $pdo->prepare(
        "SELECT
            CASE WHEN statut_rdv = 'en_attente' THEN date_reserve ELSE date_validee END AS date_eff,
            heure_reserve
         FROM rendez_vous
         WHERE id_medecin = ? AND id_rdv != ?"
    );
    $stmt->execute([$idMedecin, $idRdvAExclure]);

    $occupes = [];
    foreach ($stmt->fetchAll() as $row) {
        $occupes[$row['date_eff']][] = substr($row['heure_reserve'], 0, 5);
    }
    return $occupes;
}

/** Premier créneau libre pour un médecin, à partir de demain */
function prochainCreneauLibre($pdo, $idMedecin, $idRdvAExclure, $creneauxJour) {
    $occupes = creneauxOccupes($pdo, $idMedecin, $idRdvAExclure);

    $date = new DateTime("tomorrow");
    for ($i = 0; $i < 60; $i++) {
        $jourSemaine = (int) $date->format("w");
        if ($jourSemaine !== 0) {
            $dateStr = $date->format("Y-m-d");
            foreach ($creneauxJour as $heure) {
                if (empty($occupes[$dateStr]) || !in_array($heure, $occupes[$dateStr])) {
                    return ["date" => $dateStr, "heure" => $heure];
                }
            }
        }
        $date->modify("+1 day");
    }
    return null;
}

// =====================================================
// LISTE DES MÉDECINS (avec spécialité et département)
// =====================================================
$medecinsListe = $pdo->query(
    "SELECT m.id_medecin, m.nom_m, m.prenom_m,
            s.nom_specialite  AS specialite,
            d.nom_departement AS departement
     FROM medecin m
     LEFT JOIN specialite  s ON s.id_specialite  = m.id_specialite
     LEFT JOIN departement d ON d.id_departement = s.id_departement
     ORDER BY m.nom_m, m.prenom_m"
)->fetchAll(PDO::FETCH_ASSOC);

// --- Traitement des actions ---
$suggestionIdRdv = null;
$suggestionDate  = "";
$suggestionHeure = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $idRdv  = $_POST["id_rdv"] ?? "";

    /* ============ VALIDER ============ */
    if ($action === "valider" && $idRdv !== "") {
        $stmtRdv = $pdo->prepare(
            "SELECT id_medecin, date_reserve, heure_reserve
             FROM rendez_vous WHERE id_rdv = ?"
        );
        $stmtRdv->execute([$idRdv]);
        $rdvActuel = $stmtRdv->fetch(PDO::FETCH_ASSOC);

        if ($rdvActuel && creneauDejaConfirme(
                $pdo,
                (int) $rdvActuel['id_medecin'],
                $rdvActuel['date_reserve'],
                substr($rdvActuel['heure_reserve'], 0, 5),
                (int) $idRdv
            )) {
            $_SESSION['erreur'] = "Ce créneau est déjà réservé pour ce médecin. Proposez un autre créneau.";
            header("Location: dashboard-secret.php");
            exit;
        }

        $stmt = $pdo->prepare(
            "UPDATE rendez_vous
             SET statut_rdv = 'valide', date_validee = date_reserve, id_secretaire = ?
             WHERE id_rdv = ? AND statut_rdv = 'en_attente'"
        );
        $stmt->execute([$idSecretaire, $idRdv]);

        $stmtInfo = $pdo->prepare(
            "SELECT p.prenom_p, p.nom_p, m.prenom_m, m.nom_m,
                    rv.date_validee, rv.heure_reserve
             FROM rendez_vous rv
             JOIN patient p ON p.id_patient = rv.id_patient
             JOIN medecin m ON m.id_medecin = rv.id_medecin
             WHERE rv.id_rdv = ?"
        );
        $stmtInfo->execute([$idRdv]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        if ($info) {
            $_SESSION['succes'] = [
                'type'    => 'validation',
                'patient' => $info['prenom_p'] . ' ' . $info['nom_p'],
                'medecin' => 'Dr. ' . $info['prenom_m'] . ' ' . $info['nom_m'],
                'date'    => $info['date_validee'],
                'heure'   => substr($info['heure_reserve'], 0, 5),
            ];
        }

        header("Location: dashboard-secret.php");
        exit;
    }

    /* ============ CHANGER LA DATE ============ */
    if ($action === "changer" && $idRdv !== "") {
        $nouvelleDate  = $_POST["nouvelle_date"] ?? "";
        $nouvelleHeure = $_POST["nouvelle_heure"] ?? "";

        if ($nouvelleDate !== "" && $nouvelleHeure !== "") {
            $stmtMed = $pdo->prepare("SELECT id_medecin FROM rendez_vous WHERE id_rdv = ?");
            $stmtMed->execute([$idRdv]);
            $idMedecinRdv = (int) $stmtMed->fetchColumn();

            if ($idMedecinRdv && creneauDejaConfirme(
                    $pdo, $idMedecinRdv, $nouvelleDate,
                    substr($nouvelleHeure, 0, 5), (int) $idRdv
                )) {
                $_SESSION['erreur'] = "Ce nouveau créneau est déjà pris pour ce médecin. Choisissez-en un autre.";
                header("Location: dashboard-secret.php");
                exit;
            }

            $stmt = $pdo->prepare(
                "UPDATE rendez_vous
                 SET statut_rdv = 'change', date_validee = ?, heure_reserve = ?, id_secretaire = ?
                 WHERE id_rdv = ? AND statut_rdv = 'en_attente'"
            );
            $stmt->execute([$nouvelleDate, $nouvelleHeure, $idSecretaire, $idRdv]);

            $stmtInfo = $pdo->prepare(
                "SELECT p.prenom_p, p.nom_p, m.prenom_m, m.nom_m
                 FROM rendez_vous rv
                 JOIN patient p ON p.id_patient = rv.id_patient
                 JOIN medecin m ON m.id_medecin = rv.id_medecin
                 WHERE rv.id_rdv = ?"
            );
            $stmtInfo->execute([$idRdv]);
            $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

            if ($info) {
                $_SESSION['succes'] = [
                    'type'    => 'changement',
                    'patient' => $info['prenom_p'] . ' ' . $info['nom_p'],
                    'medecin' => 'Dr. ' . $info['prenom_m'] . ' ' . $info['nom_m'],
                    'date'    => $nouvelleDate,
                    'heure'   => substr($nouvelleHeure, 0, 5),
                ];
            }
        }
        header("Location: dashboard-secret.php");
        exit;
    }

    /* ============ SUGGÉRER ============ */
    if ($action === "suggerer" && $idRdv !== "") {
        $stmtMed = $pdo->prepare("SELECT id_medecin FROM rendez_vous WHERE id_rdv = ?");
        $stmtMed->execute([$idRdv]);
        $idMedecinRdv = $stmtMed->fetchColumn();

        $suggestion = prochainCreneauLibre($pdo, $idMedecinRdv, $idRdv, $CRENEAUX_JOUR);
        if ($suggestion) {
            $suggestionIdRdv = (int) $idRdv;
            $suggestionDate  = $suggestion["date"];
            $suggestionHeure = $suggestion["heure"];
        }
    }
}

// =====================================================
// LISTE DES RENDEZ-VOUS
// =====================================================
$stmt = $pdo->query(
    "SELECT rv.*, p.nom_p, p.prenom_p, p.email AS email_patient, p.telephone,
            m.nom_m, m.prenom_m,
            s.nom_specialite  AS specialite,
            d.nom_departement AS departement
     FROM rendez_vous rv
     JOIN patient p ON p.id_patient = rv.id_patient
     JOIN medecin m ON m.id_medecin = rv.id_medecin
     LEFT JOIN specialite  s ON s.id_specialite  = m.id_specialite
     LEFT JOIN departement d ON d.id_departement = s.id_departement
     ORDER BY (rv.statut_rdv = 'en_attente') DESC, rv.date_reserve ASC, rv.heure_reserve ASC"
);
$rdvs = $stmt->fetchAll();

function badgeStatut($statut) {
    $labels = [
        "en_attente" => ["En attente", "#e8a33d"],
        "valide"     => ["Validé", "#1e8a4c"],
        "change"     => ["Date changée", "#2d6da3"],
    ];
    [$label, $couleur] = $labels[$statut] ?? [$statut, "#888"];
    return "<span style='background:$couleur; color:white; padding:4px 10px; border-radius:12px; font-size:12.5px; font-weight:600; white-space:nowrap;'>$label</span>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tableau de bord — Espace secrétaire</title>
<link rel="stylesheet" href="style1.css">
<style>
  .dash-wrap { max-width: 1100px; margin: 40px auto; padding: 0 20px; }
  .dash-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
  .dash-header h1 { font-size: 22px; color: var(--navy); }

  .rdv-card {
    background: white; border: 1px solid var(--border);
    border-radius: 10px; padding: 20px 24px; margin-bottom: 16px;
  }
  .rdv-card.pending { border-left: 4px solid #e8a33d; }

  .rdv-top {
    display: flex; justify-content: space-between; align-items: flex-start;
    flex-wrap: wrap; gap: 14px; margin-bottom: 14px;
  }

  .rdv-info { font-size: 14px; color: var(--navy); }
  .rdv-info b { display: block; font-size: 15px; margin-bottom: 4px; }
  .rdv-info .sub { color: var(--gray-text); font-size: 13px; }

  .med-badges { margin-top: 6px; display: flex; gap: 6px; flex-wrap: wrap; }
  .med-badge {
    display: inline-block; padding: 3px 10px; border-radius: 10px;
    font-size: 11.5px; font-weight: 600; white-space: nowrap;
  }
  .med-badge.spec { background: #e6f0fa; color: #1c4c73; border: 1px solid #c3dcf2; }
  .med-badge.dept { background: #f3e9f9; color: #5a2d82; border: 1px solid #ddc4ee; }

  .rdv-actions {
    display: flex; gap: 10px; flex-wrap: wrap; align-items: center;
    border-top: 1px solid var(--border); padding-top: 14px; margin-top: 6px;
  }

  button.btn-valider {
    background: #1e8a4c; color: white; border: none;
    padding: 9px 18px; border-radius: 6px; font-size: 13.5px; font-weight: 600; cursor: pointer;
  }
  button.btn-changer {
    background: #2d6da3; color: white; border: none;
    padding: 9px 18px; border-radius: 6px; font-size: 13.5px; font-weight: 600; cursor: pointer;
  }
  button.btn-suggerer {
    background: white; color: #2d6da3; border: 1px solid #2d6da3;
    padding: 9px 18px; border-radius: 6px; font-size: 13.5px; font-weight: 600; cursor: pointer;
  }
  .changer-form {
    display: none; flex-direction: column; gap: 10px;
    margin-top: 10px; padding-top: 10px;
    border-top: 1px dashed var(--border); width: 100%;
  }
  .changer-form.visible { display: flex; }
  .changer-form-row { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
  .apercu-date { font-size: 12.5px; color: #2d6da3; font-weight: 600; min-height: 18px; }
  .changer-form input[type="date"] {
    padding: 8px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 13.5px;
  }

  /* 🕐 Boutons de créneaux horaires */
  .heures-grid {
    display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px;
  }
  .heure-btn {
    background: white;
    border: 1px solid #d9dde3;
    color: var(--navy);
    padding: 12px 18px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.15s;
    min-width: 78px;
  }
  .heure-btn:hover {
    border-color: #6b5dd3;
    color: #6b5dd3;
  }
  .heure-btn.selected {
    background: #6b5dd3;
    color: white;
    border-color: #6b5dd3;
    font-weight: 600;
  }
  .heure-btn.occupe {
    opacity: 0.45;
    cursor: not-allowed;
    text-decoration: line-through;
    background: #f5f5f5;
  }
  .heure-label {
    font-size: 13.5px;
    color: var(--gray-text);
    margin-bottom: 6px;
    font-weight: 600;
  }

  .occupes-box {
    background: #fdf3e7; border: 1px solid #f0d9b5; border-radius: 6px;
    padding: 10px 14px; font-size: 12.5px; color: #7a5a1e;
  }
  .occupes-box b { color: #5c4315; }

  .suggestion-note {
    background: #e6f0fa; border: 1px solid #c3dcf2; border-radius: 6px;
    padding: 10px 14px; font-size: 12.5px; color: #1c4c73;
  }

  .empty-state {
    text-align: center; padding: 60px 20px; color: var(--gray-text);
    background: white; border: 1px solid var(--border); border-radius: 8px;
  }

  .alert-erreur {
    background: #f8d7da; color: #721c24;
    padding: 12px 16px; border-radius: 6px; border: 1px solid #f5c6cb;
    margin-bottom: 18px; font-size: 14px;
  }

  /* Modale */
  .modal-overlay {
    position: fixed; inset: 0;
    background: rgba(15, 30, 55, 0.55);
    display: flex; justify-content: center; align-items: center;
    z-index: 9999; animation: fadeIn 0.2s ease-out;
  }
  @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
  .modal-box {
    background: white; border-radius: 14px;
    padding: 32px 36px; max-width: 460px; width: 90%;
    text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.25);
    animation: popIn 0.25s ease-out;
  }
  @keyframes popIn {
    from { transform: scale(0.9); opacity: 0; }
    to   { transform: scale(1); opacity: 1; }
  }
  .modal-icon {
    width: 64px; height: 64px; border-radius: 50%;
    background: #d4f4dd; color: #1e8a4c;
    font-size: 34px; font-weight: bold;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 18px; border: 3px solid #1e8a4c;
  }
  .modal-title { font-size: 19px; color: var(--navy); margin-bottom: 10px; }
  .modal-text { font-size: 14px; color: var(--gray-text); margin-bottom: 18px; }
  .modal-details {
    background: #f5f9fc; border: 1px solid var(--border);
    border-radius: 8px; padding: 14px 18px;
    text-align: left; font-size: 13.5px; color: var(--navy);
    line-height: 1.9; margin-bottom: 22px;
  }
  .modal-details span { display: inline-block; min-width: 110px; color: var(--gray-text); }
  .modal-btn {
    background: #1e8a4c; color: white; border: none;
    padding: 11px 40px; border-radius: 8px;
    font-size: 14.5px; font-weight: 600; cursor: pointer;
    transition: background 0.15s;
  }
  .modal-btn:hover { background: #16703c; }
</style>
</head>
<body>

<header>
  <a href="index1.html" class="brand">
    <div class="crest">⚕</div>
    E-Rendez-vous — CHU
  </a>
  <nav>
    <span style="color:#d7e6f2;"><?= htmlspecialchars($_SESSION["nom_secretaire"]) ?></span>
    <a href="deconnexion.php">Déconnexion</a>
  </nav>
</header>

<div class="dash-wrap">
  <div class="dash-header">
    <h1>Demandes de rendez-vous</h1>
  </div>

  <?php if (!empty($_SESSION['erreur'])): ?>
    <div class="alert-erreur">
      ⚠️ <?= htmlspecialchars($_SESSION['erreur']) ?>
    </div>
    <?php unset($_SESSION['erreur']); ?>
  <?php endif; ?>

  <?php if (empty($rdvs)): ?>
    <div class="empty-state">Aucune demande de rendez-vous pour le moment.</div>
  <?php else: ?>

    <?php foreach ($rdvs as $rdv): ?>
      <div class="rdv-card <?= $rdv['statut_rdv'] === 'en_attente' ? 'pending' : '' ?>">
        <div class="rdv-top">
          <div class="rdv-info">
            <b><?= htmlspecialchars($rdv['prenom_p'] . " " . $rdv['nom_p']) ?></b>
            <span class="sub"><?= htmlspecialchars($rdv['email_patient']) ?> · <?= htmlspecialchars($rdv['telephone']) ?></span><br>
            <span class="sub">Médecin : Dr. <?= htmlspecialchars($rdv['prenom_m'] . " " . $rdv['nom_m']) ?></span>

            <div class="med-badges">
              <?php if (!empty($rdv['specialite'])): ?>
                <span class="med-badge spec"> <?= htmlspecialchars($rdv['specialite']) ?></span>
              <?php endif; ?>
              <?php if (!empty($rdv['departement'])): ?>
                <span class="med-badge dept"> <?= htmlspecialchars($rdv['departement']) ?></span>
              <?php endif; ?>
            </div>

            <br>
            <span class="sub">
              Date demandée : <?= date("d/m/Y", strtotime($rdv['date_reserve'])) ?> à <?= substr($rdv['heure_reserve'], 0, 5) ?>
              <?php if ($rdv['date_validee']): ?>
                — Date retenue : <?= date("d/m/Y", strtotime($rdv['date_validee'])) ?> à <?= substr($rdv['heure_reserve'], 0, 5) ?>
              <?php endif; ?>
            </span>
          </div>
          <div><?= badgeStatut($rdv['statut_rdv']) ?></div>
        </div>

        <?php if ($rdv['statut_rdv'] === 'en_attente'): ?>
          <?php
            $estCeRdv = ($suggestionIdRdv === (int) $rdv['id_rdv']);
            $occupesMedecin = creneauxOccupes($pdo, $rdv['id_medecin'], $rdv['id_rdv']);
            $apercuOccupes = [];
            foreach ($occupesMedecin as $date => $heures) {
                if ($date >= date('Y-m-d')) {
                    foreach ($heures as $h) {
                        $apercuOccupes[] = date("d/m", strtotime($date)) . " à " . $h;
                    }
                }
            }
            sort($apercuOccupes);
            $apercuOccupes = array_slice($apercuOccupes, 0, 8);
          ?>
          <div class="rdv-actions">

            <!-- Valider -->
            <form method="POST" action="dashboard-secret.php" style="display:inline;">
              <input type="hidden" name="action" value="valider">
              <input type="hidden" name="id_rdv" value="<?= $rdv['id_rdv'] ?>">
              <button type="submit" class="btn-valider">Valider ce créneau</button>
            </form>

            <!-- Proposer un autre créneau -->
            <button type="button" class="btn-changer" onclick="toggleForm('form-changer-<?= $rdv['id_rdv'] ?>')">
              Proposer un autre créneau
            </button>

            <!-- Formulaire CHANGER avec boutons horaires -->
            <form method="POST" action="dashboard-secret.php" class="changer-form <?= $estCeRdv ? 'visible' : '' ?>" id="form-changer-<?= $rdv['id_rdv'] ?>">

              <?php if (!empty($apercuOccupes)): ?>
                <div class="occupes-box">
                  <b>Dr. <?= htmlspecialchars($rdv['prenom_m'] . " " . $rdv['nom_m']) ?> — déjà pris :</b>
                  <?= htmlspecialchars(implode(" · ", $apercuOccupes)) ?>
                </div>
              <?php endif; ?>

              <?php if ($estCeRdv): ?>
                <div class="suggestion-note">
                  ✓ Créneau libre suggéré : <b><?= date("d/m/Y", strtotime($suggestionDate)) ?> à <?= $suggestionHeure ?></b>
                </div>
              <?php endif; ?>

              <input type="hidden" name="action" value="changer">
              <input type="hidden" name="id_rdv" value="<?= $rdv['id_rdv'] ?>">
              <input type="hidden" name="nouvelle_heure"
                     id="heure-<?= $rdv['id_rdv'] ?>"
                     value="<?= $estCeRdv ? $suggestionHeure : '' ?>">

              <div class="changer-form-row">
                <label style="font-size:13px;color:var(--gray-text);font-weight:600;">Nouvelle date :</label>
                <!-- CORRECTION 2 : onchange pour recalculer la grille -->
                <input type="date"
                       name="nouvelle_date"
                       id="date-<?= $rdv['id_rdv'] ?>"
                       min="<?= date('Y-m-d') ?>"
                       value="<?= $estCeRdv ? $suggestionDate : '' ?>"
                       onchange="majHeures(<?= $rdv['id_rdv'] ?>)"
                       required>
              </div>

              <?php
                $dateForm = $estCeRdv ? $suggestionDate : $rdv['date_reserve'];
                $heuresOccupees = isset($occupesMedecin[$dateForm]) ? $occupesMedecin[$dateForm] : [];
                $heureChoisie = $estCeRdv ? $suggestionHeure : substr($rdv['heure_reserve'], 0, 5);
              ?>

              <div class="heure-label">Choisissez un horaire :</div>
              <!-- CORRECTION 1 : data-occupes contient tous les créneaux occupés par date -->
              <div class="heures-grid" id="heures-<?= $rdv['id_rdv'] ?>"
                   data-occupes="<?= htmlspecialchars(json_encode($occupesMedecin), ENT_QUOTES) ?>">
                <?php foreach ($CRENEAUX_JOUR as $h):
                  $estOccupee = in_array($h, $heuresOccupees);
                  $estChoisie = ($h === $heureChoisie);
                ?>
                  <button type="button"
                          class="heure-btn <?= $estChoisie ? 'selected' : '' ?> <?= $estOccupee ? 'occupe' : '' ?>"
                          data-heure="<?= $h ?>"
                          <?= $estOccupee ? 'disabled' : '' ?>
                          onclick="choisirHeure(<?= $rdv['id_rdv'] ?>, '<?= $h ?>')">
                    <?= $h ?>
                  </button>
                <?php endforeach; ?>
              </div>

              <div class="changer-form-row" style="margin-top:10px;">
                <button type="submit" class="btn-changer">Confirmer la nouvelle date</button>
              </div>
              <div class="apercu-date" id="apercu-<?= $rdv['id_rdv'] ?>"></div>
            </form>

            <!-- Suggérer -->
            <form method="POST" action="dashboard-secret.php" style="display:inline;">
              <input type="hidden" name="action" value="suggerer">
              <input type="hidden" name="id_rdv" value="<?= $rdv['id_rdv'] ?>">
              <button type="submit" class="btn-suggerer">💡 Prochain créneau libre</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

  <?php endif; ?>
</div>

<!-- MODALE SUCCÈS -->
<?php if (!empty($_SESSION['succes'])): ?>
  <?php $succes = $_SESSION['succes']; unset($_SESSION['succes']); ?>

  <div id="modal-succes" class="modal-overlay">
    <div class="modal-box">
      <div class="modal-icon">✓</div>
      <h2 class="modal-title">
        <?php
          $titres = [
            'changement'   => 'Créneau modifié avec succès',
            'modification' => 'Rendez-vous modifié avec succès',
            'validation'   => 'Rendez-vous validé avec succès',
          ];
          echo $titres[$succes['type']] ?? 'Opération réussie';
        ?>
      </h2>
      <p class="modal-text">Le rendez-vous a bien été enregistré :</p>

      <div class="modal-details">
        <div><span>👤 Patient :</span> <b><?= htmlspecialchars($succes['patient']) ?></b></div>
        <div><span>⚕ Médecin :</span> <b><?= htmlspecialchars($succes['medecin']) ?></b></div>
        <div><span>📅 Date :</span> <b><?= date('d/m/Y', strtotime($succes['date'])) ?></b></div>
        <div><span>🕐 Heure :</span> <b><?= htmlspecialchars($succes['heure']) ?></b></div>
      </div>

      <button type="button" class="modal-btn" onclick="fermerModal()">OK</button>
    </div>
  </div>
<?php endif; ?>

<script>
  function toggleForm(idForm) {
    const el = document.getElementById(idForm);
    if (el) el.classList.toggle("visible");
    if (idForm.startsWith("form-changer-")) {
      majApercu(idForm.replace("form-changer-", ""));
    }
  }

  // Sélectionner une heure
  function choisirHeure(idRdv, heure) {
    document.querySelectorAll("#heures-" + idRdv + " .heure-btn")
      .forEach(btn => btn.classList.remove("selected"));

    const btn = document.querySelector('#heures-' + idRdv + ' .heure-btn[data-heure="' + heure + '"]');
    if (btn) btn.classList.add("selected");

    const hidden = document.getElementById("heure-" + idRdv);
    if (hidden) hidden.value = heure;

    majApercu(idRdv);
  }

  // CORRECTION 3 : recalcul de la grille quand la date change
  function majHeures(idRdv) {
    const grille = document.getElementById("heures-" + idRdv);
    const date   = document.getElementById("date-" + idRdv).value;
    if (!grille) return;

    let occupes = {};
    try {
      occupes = JSON.parse(grille.dataset.occupes || "{}");
    } catch (e) {
      occupes = {};
    }
    const heuresPrises = occupes[date] || [];

    grille.querySelectorAll(".heure-btn").forEach(btn => {
      const prise = heuresPrises.includes(btn.dataset.heure);
      btn.classList.toggle("occupe", prise);
      btn.disabled = prise;

      // si l'heure choisie vient de devenir indisponible, on la désélectionne
      if (prise && btn.classList.contains("selected")) {
        btn.classList.remove("selected");
        const hidden = document.getElementById("heure-" + idRdv);
        if (hidden) hidden.value = "";
      }
    });

    majApercu(idRdv);
  }

  // Aperçu date + heure
  function majApercu(idRdv) {
    const dateInput  = document.getElementById("date-" + idRdv);
    const heureInput = document.getElementById("heure-" + idRdv);
    const apercu     = document.getElementById("apercu-" + idRdv);
    if (!dateInput || !dateInput.value) { if (apercu) apercu.textContent = ""; return; }

    const [annee, mois, jour] = dateInput.value.split("-");
    const heure = (heureInput && heureInput.value) || "--:--";
    apercu.textContent = `→ Date sélectionnée : ${jour}/${mois}/${annee} à ${heure}`;
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".changer-form.visible").forEach(form => {
      if (form.id.startsWith("form-changer-")) {
        majApercu(form.id.replace("form-changer-", ""));
      }
    });
  });

  function fermerModal() {
    const modal = document.getElementById("modal-succes");
    if (modal) {
      modal.style.opacity = "0";
      setTimeout(() => modal.remove(), 200);
    }
  }
  document.addEventListener("keydown", e => { if (e.key === "Escape") fermerModal(); });
  document.addEventListener("click", e => {
    const modal = document.getElementById("modal-succes");
    if (modal && e.target === modal) fermerModal();
  });
</script>

</body>
</html>