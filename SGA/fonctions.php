<?php

declare(strict_types=1);

const DATA_DIR = __DIR__ . '/data';

function lire_json(string $chemin, array $defaut = []): array
{
    if (!file_exists($chemin)) {
        return $defaut;
    }

    $contenu = file_get_contents($chemin);
    if ($contenu === false || trim($contenu) === '') {
        return $defaut;
    }

    $donnees = json_decode($contenu, true);
    return is_array($donnees) ? $donnees : $defaut;
}

function ecrire_json(string $chemin, array $donnees): bool
{
    $json = json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }

    return file_put_contents($chemin, $json) !== false;
}

function charger_salles(): array
{
    return lire_json(DATA_DIR . '/salles.json', []);
}

function charger_promotions(): array
{
    return lire_json(DATA_DIR . '/promotions.json', []);
}

function charger_cours(): array
{
    return lire_json(DATA_DIR . '/cours.json', []);
}

function charger_options(): array
{
    return lire_json(DATA_DIR . '/options.json', []);
}

function charger_planning(): array
{
    return lire_json(DATA_DIR . '/planning.json', []);
}

function sauvegarder_planning(array $planning): bool
{
    return ecrire_json(DATA_DIR . '/planning.json', $planning);
}

function sauvegarder_salles(array $salles): bool
{
    return ecrire_json(DATA_DIR . '/salles.json', array_values($salles));
}

function sauvegarder_promotions(array $promotions): bool
{
    return ecrire_json(DATA_DIR . '/promotions.json', array_values($promotions));
}

function sauvegarder_cours(array $cours): bool
{
    return ecrire_json(DATA_DIR . '/cours.json', array_values($cours));
}

function creneaux_se_chevauchent(string $debutA, string $finA, string $debutB, string $finB): bool
{
    return ($debutA < $finB) && ($debutB < $finA);
}

function salle_disponible(array $planning, string $jour, string $debut, string $fin, string $salle): bool
{
    foreach ($planning as $ligne) {
        if (($ligne['jour'] ?? '') !== $jour) {
            continue;
        }

        if ((string) ($ligne['salle'] ?? '') !== $salle) {
            continue;
        }

        if (creneaux_se_chevauchent($debut, $fin, (string) $ligne['debut'], (string) $ligne['fin'])) {
            return false;
        }
    }

    return true;
}

function capacite_suffisante(array $salles, string $salle, int $effectif): bool
{
    foreach ($salles as $item) {
        if ((string) ($item['id'] ?? '') === $salle) {
            return (int) ($item['capacite'] ?? 0) >= $effectif;
        }
    }

    return false;
}

function creneau_libre_groupe(array $planning, string $jour, string $debut, string $fin, string $groupe): bool
{
    foreach ($planning as $ligne) {
        if (($ligne['jour'] ?? '') !== $jour) {
            continue;
        }

        if ((string) ($ligne['groupe'] ?? '') !== $groupe) {
            continue;
        }

        if (creneaux_se_chevauchent($debut, $fin, (string) $ligne['debut'], (string) $ligne['fin'])) {
            return false;
        }
    }

    return true;
}

function trouver_par_id(array $donnees, string $id): ?array
{
    foreach ($donnees as $ligne) {
        if ((string) ($ligne['id'] ?? '') === $id) {
            return $ligne;
        }
    }

    return null;
}

function prochaine_id(array $donnees): int
{
    $max = 0;
    foreach ($donnees as $ligne) {
        $val = (int) ($ligne['id'] ?? 0);
        if ($val > $max) {
            $max = $val;
        }
    }

    return $max + 1;
}

function construire_groupes_pour_cours(array $coursItem, array $promotions, array $options): array
{
    $groupes = [];
    $promotionId = (string) ($coursItem['promotion'] ?? '');
    $type = strtolower((string) ($coursItem['type'] ?? 'tronc commun'));

    if ($type === 'option') {
        foreach ($options as $option) {
            if ((string) ($option['promotion'] ?? '') !== $promotionId) {
                continue;
            }

            $groupes[] = [
                'code' => 'OPTION:' . (string) $option['id'],
                'libelle' => (string) $option['libelle'],
                'effectif' => (int) ($option['effectif'] ?? 0),
            ];
        }
    } else {
        $promotion = trouver_par_id($promotions, $promotionId);
        if ($promotion !== null) {
            $groupes[] = [
                'code' => 'PROMO:' . (string) $promotion['id'],
                'libelle' => (string) $promotion['libelle'],
                'effectif' => (int) ($promotion['effectif'] ?? 0),
            ];
        }
    }

    return $groupes;
}

function obtenir_effectif_groupe(string $codeGroupe, array $promotions, array $options): int
{
    if (str_starts_with($codeGroupe, 'PROMO:')) {
        $id = substr($codeGroupe, 6);
        $promo = trouver_par_id($promotions, $id);
        return (int) ($promo['effectif'] ?? 0);
    }

    if (str_starts_with($codeGroupe, 'OPTION:')) {
        $id = substr($codeGroupe, 7);
        $option = trouver_par_id($options, $id);
        return (int) ($option['effectif'] ?? 0);
    }

    return 0;
}

function libelle_groupe(string $codeGroupe, array $promotions, array $options): string
{
    if (str_starts_with($codeGroupe, 'PROMO:')) {
        $id = substr($codeGroupe, 6);
        $promo = trouver_par_id($promotions, $id);
        return (string) ($promo['libelle'] ?? $codeGroupe);
    }

    if (str_starts_with($codeGroupe, 'OPTION:')) {
        $id = substr($codeGroupe, 7);
        $option = trouver_par_id($options, $id);
        return (string) ($option['libelle'] ?? $codeGroupe);
    }

    return $codeGroupe;
}

function generer_planning(): array
{
    $salles = charger_salles();
    $promotions = charger_promotions();
    $cours = charger_cours();
    $options = charger_options();

    usort($salles, static function (array $a, array $b): int {
        return ((int) ($a['capacite'] ?? 0)) <=> ((int) ($b['capacite'] ?? 0));
    });

    $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
    $creneaux = [
        ['debut' => '08:00', 'fin' => '10:00'],
        ['debut' => '10:00', 'fin' => '12:00'],
        ['debut' => '13:00', 'fin' => '15:00'],
        ['debut' => '15:00', 'fin' => '17:00'],
    ];

    $planning = [];

    foreach ($cours as $coursItem) {
        $intitule = (string) ($coursItem['intitule'] ?? 'Cours');
        $volumeHoraire = max(1, (int) ($coursItem['volume_horaire'] ?? 2));
        $blocs = (int) ceil($volumeHoraire / 2);
        $groupes = construire_groupes_pour_cours($coursItem, $promotions, $options);

        foreach ($groupes as $groupe) {
            $blocsPlaces = 0;

            foreach ($jours as $jour) {
                foreach ($creneaux as $creneau) {
                    if ($blocsPlaces >= $blocs) {
                        break 2;
                    }

                    foreach ($salles as $salle) {
                        $salleId = (string) ($salle['id'] ?? '');
                        $salleNom = (string) ($salle['designation'] ?? ('Salle ' . $salleId));

                        if (!capacite_suffisante($salles, $salleId, (int) $groupe['effectif'])) {
                            continue;
                        }

                        if (!salle_disponible($planning, $jour, $creneau['debut'], $creneau['fin'], $salleId)) {
                            continue;
                        }

                        if (!creneau_libre_groupe($planning, $jour, $creneau['debut'], $creneau['fin'], (string) $groupe['code'])) {
                            continue;
                        }

                        $planning[] = [
                            'jour' => $jour,
                            'debut' => $creneau['debut'],
                            'fin' => $creneau['fin'],
                            'salle' => $salleId,
                            'cours' => $intitule,
                            'groupe' => (string) $groupe['code'],
                        ];

                        $blocsPlaces++;
                        break;
                    }
                }
            }
        }
    }

    return $planning;
}

function afficher_planning_html(array $planning): string
{
    $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
    $creneaux = [
        '08:00-10:00',
        '10:00-12:00',
        '13:00-15:00',
        '15:00-17:00',
    ];

    $index = [];
    foreach ($planning as $ligne) {
        $cle = (string) ($ligne['jour'] ?? '') . '|' . (string) ($ligne['debut'] ?? '') . '-' . (string) ($ligne['fin'] ?? '');
        if (!isset($index[$cle])) {
            $index[$cle] = [];
        }
        $index[$cle][] = $ligne;

        $creneau = (string) ($ligne['debut'] ?? '') . '-' . (string) ($ligne['fin'] ?? '');
        if ($creneau !== '-' && !in_array($creneau, $creneaux, true)) {
            $creneaux[] = $creneau;
        }
    }

    usort($creneaux, static function (string $a, string $b): int {
        [$debutA, $finA] = array_pad(explode('-', $a, 2), 2, '');
        [$debutB, $finB] = array_pad(explode('-', $b, 2), 2, '');

        if ($debutA === $debutB) {
            return $finA <=> $finB;
        }

        return $debutA <=> $debutB;
    });

    ob_start();
    echo '<table class="planning-table">';
    echo '<thead><tr><th>Créneau</th>';
    foreach ($jours as $jour) {
        echo '<th>' . htmlspecialchars($jour, ENT_QUOTES, 'UTF-8') . '</th>';
    }
    echo '</tr></thead><tbody>';

    foreach ($creneaux as $creneau) {
        echo '<tr>';
        echo '<td class="cell-slot">' . htmlspecialchars($creneau, ENT_QUOTES, 'UTF-8') . '</td>';

        foreach ($jours as $jour) {
            $cle = $jour . '|' . $creneau;
            echo '<td>';

            if (!empty($index[$cle])) {
                foreach ($index[$cle] as $item) {
                    echo '<div class="event">';
                    echo '<strong>' . htmlspecialchars((string) $item['cours'], ENT_QUOTES, 'UTF-8') . '</strong><br>';
                    echo 'Groupe: ' . htmlspecialchars((string) $item['groupe'], ENT_QUOTES, 'UTF-8') . '<br>';
                    echo 'Salle: ' . htmlspecialchars((string) $item['salle'], ENT_QUOTES, 'UTF-8');
                    echo '</div>';
                }
            } else {
                echo '<span class="empty">-</span>';
            }

            echo '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody></table>';

    return (string) ob_get_clean();
}
