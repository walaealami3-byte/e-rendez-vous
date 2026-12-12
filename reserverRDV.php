<?php
session_start();
require "config/db.php";

// Le patient doit être connecté pour réserver
if (!isset($_SESSION["id_patient"])) {
    header("Location: connexion.php");
    exit;
}

$idPatient = $_SESSION["id_patient"];
$nomPatient = $_SESSION["nom_patient"];

$succes = false;
$erreur = "";

// --- Traitement de la réservation (à l'étape finale) ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idMedecin    = $_POST["id_medecin"] ?? "";
    $dateReserve  = $_POST["date_reserve"] ?? "";
    $heureReserve = $_POST["heure_reserve"] ?? "";

    if ($idMedecin === "" || $dateReserve === "" || $heureReserve === "") {
        $erreur = "Merci de choisir un médecin, une date et un créneau avant de confirmer.";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO rendez_vous (date_reserve, heure_reserve, statut_rdv, id_patient, id_medecin)
             VALUES (?, ?, 'en_attente', ?, ?)"
        );
        $stmt->execute([$dateReserve, $heureReserve, $idPatient, $idMedecin]);
        $succes = true;
    }
}

// --- Récupération des données réelles depuis la base ---
$departements = $pdo->query("SELECT * FROM departement ORDER BY nom_departement")->fetchAll();
$specialites  = $pdo->query("SELECT * FROM specialite ORDER BY nom_specialite")->fetchAll();
$medecins     = $pdo->query("SELECT * FROM medecin ORDER BY nom_m")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Réserver un rendez-vous — E-Rendez-vous</title>
<link rel="stylesheet" href="style1.css">
<style>
  .wizard-wrap { max-width: 900px; margin: 40px auto; padding: 0 20px; }

  .stepper { display: flex; justify-content: flex-end; gap: 6px; margin-bottom: 30px; }
  .step {
    flex: 0 0 200px; background: #e9edf1; color: #5a6b7a;
    padding: 13px 16px; font-size: 13.5px; font-weight: 600;
    display: flex; align-items: center; gap: 10px;
    clip-path: polygon(0 0, 88% 0, 100% 50%, 88% 100%, 0 100%, 12% 50%);
  }
  .step:first-child { clip-path: polygon(0 0, 88% 0, 100% 50%, 88% 100%, 0 100%); }
  .step:not(:first-child) { margin-left: -14px; }
  .step .num {
    background: white; color: #5a6b7a; width: 20px; height: 20px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center; font-size: 11px;
  }
  .step.active { background: var(--blue-dark); color: white; z-index: 5; }
  .step.active .num { background: white; color: var(--blue-dark); }

  .panel { background: white; border: 1px solid var(--border); border-radius: 8px; padding: 36px; min-height: 300px; }
  .panel h2 { font-size: 18px; color: var(--blue-dark); margin-bottom: 24px; }

  .slots-wrap { display: flex; gap: 30px; flex-wrap: wrap; margin-top: 20px; }
  .slot-btn {
    padding: 9px 15px; border: 1px solid var(--border); border-radius: 6px;
    font-size: 13.5px; cursor: pointer; background: white; color: var(--navy);
  }
  .slot-btn.selected { background: var(--blue-dark); color: white; border-color: var(--blue-dark); }

  .actions { display: flex; justify-content: space-between; margin-top: 28px; padding-top: 18px; border-top: 1px solid var(--border); }
  .nav-btn {
  padding: 11px 24px; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; border: none;
   }
  .btn-primary-nav { background: var(--blue-dark); color: white; }
  .btn-secondary-nav { background: white; color: var(--blue-dark); border: 1px solid var(--blue-dark); }

  .recap-box { background: var(--blue-light); border: 1px solid var(--border); border-radius: 8px; padding: 20px 24px; margin-bottom: 24px; }
  .recap-box div { display: flex; justify-content: space-between; padding: 5px 0; font-size: 14px; }
  .recap-box span:first-child { color: var(--gray-text); }
  .recap-box span:last-child { font-weight: 600; }
</style>
</head>
<body>

<header>
  <a href="index1.html" class="brand"><div class="crest">⚕</div> E-Rendez-vous — CHU</a>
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

<div class="wizard-wrap">

  <p style="font-size:22px; color:var(--navy); margin-bottom:26px;">
    Bonjour, <b><?= htmlspecialchars(mb_strtoupper($nomPatient, 'UTF-8')) ?></b> 👋
  </p>

  <?php if ($succes): ?>

    <div class="panel" style="text-align:center;">
      <div style="width:60px;height:60px;border-radius:50%;background:#e3f3ea;color:#1e8a4c;display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 18px;">✓</div>
      <h2 style="text-align:center;">Votre demande a bien été envoyée !</h2>
      <p style="color:var(--gray-text); margin-top:8px;">
        La secrétaire va vérifier la disponibilité du créneau. Vous recevrez un email de confirmation
        une fois votre rendez-vous validé (ou avec une nouvelle date proposée si besoin).
      </p>
      <div style="margin-top:26px;">
        <a href="index1.html" class="nav-btn btn-primary-nav" style="text-decoration:none; display:inline-block;">Retour à l'accueil</a>
      </div>
    </div>

  <?php else: ?>

    <div class="stepper">
      <div class="step active" data-step="1"><span class="num">1</span> Choix du service</div>
      <div class="step" data-step="2"><span class="num">2</span> Médecin et créneau</div>
      <div class="step" data-step="3"><span class="num">3</span> Confirmation</div>
    </div>

    <?php if ($erreur): ?>
      <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" action="reserverRDV.php" id="form-reservation">
      <input type="hidden" name="id_medecin" id="input-id-medecin">
      <input type="hidden" name="date_reserve" id="input-date-reserve">
      <input type="hidden" name="heure_reserve" id="input-heure-reserve">

      <div class="panel">

        <!-- ÉTAPE 1 -->
        <section class="page" id="page-1">
          <h2>Choisissez le département et la spécialité</h2>

          <div class="field">
            <label for="departement">Département</label>
            <select id="departement">
              <option value="">Sélectionner...</option>
              <?php foreach ($departements as $d): ?>
                <option value="<?= $d['id_departement'] ?>"><?= htmlspecialchars($d['nom_departement']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field" style="margin-top:18px;">
            <label for="specialite">Spécialité</label>
            <select id="specialite">
              <option value="">Choisissez un département d'abord</option>
            </select>
          </div>
        </section>

        <!-- ÉTAPE 2 -->
        <section class="page" id="page-2" style="display:none;">
          <h2>Choisissez votre médecin et un créneau</h2>

          <div class="field">
            <label for="medecin">Médecin</label>
            <select id="medecin">
              <option value="">Choisissez une spécialité d'abord</option>
            </select>
          </div>

          <div id="creneau-bloc" style="display:none; margin-top:24px;">
            <div class="field">
              <label for="date-input">Date souhaitée</label>
              <input type="date" id="date-input" min="<?= date('Y-m-d') ?>">
            </div>

            <div class="slots-wrap" id="slots-wrap"></div>
          </div>
        </section>

        <!-- ÉTAPE 3 -->
        <section class="page" id="page-3" style="display:none;">
          <h2>Confirmez votre rendez-vous</h2>

          <div class="recap-box">
            <div><span>Patient</span><span><?= htmlspecialchars($nomPatient) ?></span></div>
            <div><span>Département</span><span id="recap-departement">—</span></div>
            <div><span>Spécialité</span><span id="recap-specialite">—</span></div>
            <div><span>Médecin</span><span id="recap-medecin">—</span></div>
            <div><span>Date</span><span id="recap-date">—</span></div>
            <div><span>Heure</span><span id="recap-heure">—</span></div>
          </div>

          <p style="font-size:13.5px; color:var(--gray-text);">
            En confirmant, votre demande sera transmise à la secrétaire pour vérification de la disponibilité.
          </p>
        </section>

        <div class="actions">
          <button type="button" class="nav-btn btn-secondary-nav" id="btn-prev" style="visibility:hidden;">Précédent</button>
          <button type="button" class="nav-btn btn-primary-nav" id="btn-next">Suivant</button>
        </div>

      </div>
    </form>

  <?php endif; ?>

</div>

<script>
  // Données réelles issues de la base, injectées par PHP
  const specialites = <?= json_encode($specialites) ?>;
  const medecins     = <?= json_encode($medecins) ?>;

  let currentStep = 1;
  let selectedHeure = null;

  document.getElementById("departement").addEventListener("change", function() {
    const idDep = this.value;
    const specSelect = document.getElementById("specialite");
    const filtered = specialites.filter(s => String(s.id_departement) === String(idDep));

    specSelect.innerHTML = filtered.length
      ? '<option value="">Sélectionner...</option>' + filtered.map(s => `<option value="${s.id_specialite}">${s.nom_specialite}</option>`).join("")
      : '<option value="">Aucune spécialité pour ce département</option>';
  });

  document.getElementById("specialite").addEventListener("change", function() {
    const idSpec = this.value;
    const medSelect = document.getElementById("medecin");
    const filtered = medecins.filter(m => String(m.id_specialite) === String(idSpec));

    medSelect.innerHTML = filtered.length
      ? '<option value="">Sélectionner...</option>' + filtered.map(m => `<option value="${m.id_medecin}">Dr. ${m.prenom_m} ${m.nom_m}</option>`).join("")
      : '<option value="">Aucun médecin pour cette spécialité</option>';

    document.getElementById("creneau-bloc").style.display = "none";
  });

  document.getElementById("medecin").addEventListener("change", function() {
    document.getElementById("creneau-bloc").style.display = this.value ? "block" : "none";
  });

  document.getElementById("date-input").addEventListener("change", function() {
    const wrap = document.getElementById("slots-wrap");
const tousLesCreneaux = ["08:30","09:00","09:30","10:00","10:30","11:00","11:30","13:00","13:30","14:00","14:30","15:00","15:30","16:00"];    wrap.innerHTML = "";
    selectedHeure = null;

    tousLesCreneaux.forEach(h => {
      const btn = document.createElement("div");
      btn.className = "slot-btn";
      btn.textContent = h;
      btn.addEventListener("click", () => {
        document.querySelectorAll(".slot-btn").forEach(s => s.classList.remove("selected"));
        btn.classList.add("selected");
        selectedHeure = h;
      });
      wrap.appendChild(btn);
    });
  });

  function showStep(step) {
    document.querySelectorAll(".page").forEach(p => p.style.display = "none");
    document.getElementById("page-" + step).style.display = "block";

    document.querySelectorAll(".step").forEach(s => {
      const n = parseInt(s.dataset.step);
      s.classList.toggle("active", n === step);
    });

    document.getElementById("btn-prev").style.visibility = step === 1 ? "hidden" : "visible";
    document.getElementById("btn-next").textContent = step === 3 ? "Confirmer le rendez-vous" : "Suivant";

    if (step === 3) {
      const depText = document.getElementById("departement").selectedOptions[0].textContent;
      const specText = document.getElementById("specialite").selectedOptions[0].textContent;
      const medText = document.getElementById("medecin").selectedOptions[0].textContent;
      const dateVal = document.getElementById("date-input").value;

      document.getElementById("recap-departement").textContent = depText;
      document.getElementById("recap-specialite").textContent = specText;
      document.getElementById("recap-medecin").textContent = medText;
      document.getElementById("recap-date").textContent = dateVal || "—";
      document.getElementById("recap-heure").textContent = selectedHeure || "—";

      document.getElementById("input-id-medecin").value = document.getElementById("medecin").value;
      document.getElementById("input-date-reserve").value = dateVal;
      document.getElementById("input-heure-reserve").value = selectedHeure || "";
    }
  }

  document.getElementById("btn-next").addEventListener("click", function() {
    if (currentStep === 1 && !document.getElementById("specialite").value) {
      alert("Merci de choisir une spécialité.");
      return;
    }
    if (currentStep === 2 && (!document.getElementById("medecin").value || !selectedHeure)) {
      alert("Merci de choisir un médecin, une date et un créneau.");
      return;
    }

    if (currentStep < 3) {
      currentStep++;
      showStep(currentStep);
    } else {
      document.getElementById("form-reservation").submit();
    }
  });

  document.getElementById("btn-prev").addEventListener("click", function() {
    if (currentStep > 1) {
      currentStep--;
      showStep(currentStep);
    }
  });
</script>

</body>
</html>