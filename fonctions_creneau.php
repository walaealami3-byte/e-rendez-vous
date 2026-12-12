<?php

function creneauDejaConfirme(PDO $pdo, int $idMedecin, string $date, string $heure, int $idRdv): bool
{
    $sql = "SELECT COUNT(*)
            FROM rendez_vous
            WHERE id_medecin    = :medecin
              AND id_rdv       <> :id
              AND heure_reserve = :heure
              AND (
                    (statut_rdv = 'valide' AND date_validee = :date)
                 OR (statut_rdv = 'change' AND date_validee = :date)
              )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':medecin' => $idMedecin,
        ':date'    => $date,
        ':heure'   => $heure,
        ':id'      => $idRdv,
    ]);

    return $stmt->fetchColumn() > 0;
}