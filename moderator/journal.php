<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_data'])) {
    exit;
}

$user_info = $_SESSION['user_data'];
require_once '../includes/db.php';

// Récupérer données pour les filtres
$annees_res = mysqli_query($conn, "SELECT DISTINCT annee FROM epreuve ORDER BY annee DESC");
$entites_res = mysqli_query($conn, "SELECT id_entite, nom FROM entite ORDER BY nom");

// Fonction pour récupérer les actions avec filtres
function get_actions($conn, $filters = []) {
    $where_epreuve = "e.id_statut_validation IN (2, 3)";
    $where_corrige = "c.id_statut_validation IN (2, 3)";
    
    if (!empty($filters['annee'])) {
        $annee = (int)$filters['annee'];
        $where_epreuve .= " AND e.annee = $annee";
        $where_corrige .= " AND e.annee = $annee";
    }

    if (!empty($filters['type_doc'])) {
        if ($filters['type_doc'] === 'epreuve') {
            $where_corrige = "1=0"; // exclure corrigés
        } elseif ($filters['type_doc'] === 'corrige') {
            $where_epreuve = "1=0"; // exclure épreuves
        }
    }

    if (!empty($filters['entite'])) {
        $entite_id = (int)$filters['entite'];
        $where_epreuve .= " AND e.id_entite = $entite_id";
        $where_corrige .= " AND e.id_entite = $entite_id";
    }

    if (!empty($filters['action'])) {
        if ($filters['action'] === 'validé') {
            $where_epreuve .= " AND e.id_statut_validation = 2";
            $where_corrige .= " AND c.id_statut_validation = 2";
        } elseif ($filters['action'] === 'rejeté') {
            $where_epreuve .= " AND e.id_statut_validation = 3";
            $where_corrige .= " AND c.id_statut_validation = 3";
        }
    }

    $query = "
        SELECT e.id_epreuve AS id, 'Épreuve' AS type_doc, m.libelle AS matiere, f.libelle AS formation, 
               e.annee, e.description, e.date_publication AS date_action, e.id_statut_validation, 
               CASE 
                   WHEN e.id_statut_validation = 2 THEN 'Validée'
                   WHEN e.id_statut_validation = 3 THEN 'Rejetée'
                   ELSE NULL
               END AS action
        FROM epreuve e
        LEFT JOIN matiere m ON e.id_matiere = m.id_matiere
        LEFT JOIN formation f ON e.id_formation = f.id_formation
        WHERE $where_epreuve

        UNION

        SELECT c.id_corrige AS id, 'Corrigé' AS type_doc, m.libelle AS matiere, f.libelle AS formation,
               e.annee, NULL AS description, c.date_publication AS date_action, c.id_statut_validation,
               CASE 
                   WHEN c.id_statut_validation = 2 THEN 'Validé'
                   WHEN c.id_statut_validation = 3 THEN 'Rejeté'
                   ELSE NULL
               END AS action
        FROM corrige c
        LEFT JOIN epreuve e ON c.id_epreuve = e.id_epreuve
        LEFT JOIN matiere m ON e.id_matiere = m.id_matiere
        LEFT JOIN formation f ON e.id_formation = f.id_formation
        WHERE $where_corrige
        ORDER BY date_action DESC
    ";

    return mysqli_query($conn, $query);
}

// Gestion du filtre AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
    $filters = [
        'annee' => $_POST['annee'] ?? '',
        'type_doc' => $_POST['type_doc'] ?? '',
        'entite' => $_POST['entite'] ?? '',
        'action' => $_POST['action'] ?? ''
    ];
    
    $res = get_actions($conn, $filters);
    $actions = [];
    
    while ($row = mysqli_fetch_assoc($res)) {
        $actions[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode($actions);
    exit;
}

// Chargement initial
$res = get_actions($conn);
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
  <link rel="icon" href="logo.png" type="image/x-icon">
  <title>EASYTESTS - Journal des actions</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" />
  <style>
    .filter-form {
        margin-bottom: 20px;
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: center;
    }

    .filter-form label {
        font-weight: 600;
        margin-right: 5px;
    }

    .filter-form select {
        padding: 5px 8px;
        border-radius: 4px;
        border: 1px solid #ccc;
        min-width: 120px;
    }

    .filter-form button {
        padding: 6px 15px;
        background-color: #F5A425;
        border: none;
        border-radius: 4px;
        color: white;
        font-weight: 700;
        cursor: pointer;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        font-family: 'Open Sans', sans-serif;
    }

    th, td {
        border: 1px solid #ccc;
        padding: 10px;
        text-align: left;
        vertical-align: middle;
    }

    th {
        background-color: #f5a425;
        color: white;
    }

    .tag {
        padding: 4px 10px;
        border-radius: 4px;
        font-weight: bold;
        font-size: 0.9rem;
    }

    .tag.validé {
        background-color: #28a745;
        color: white;
    }

    .tag.rejeté {
        background-color: #dc3545;
        color: white;
    }
  </style>
</head>

<body>
  <?php require_once "../includes/navbar.php" ?>
  <?php require_once "../includes/header.php" ?>
  
  <div class="pc-container">
    <div class="pc-content">
      <h2>Journal des actions sur publications</h2>

      <form id="filterForm" class="filter-form" method="post" action="">
        <div>
            <label for="annee">Année :</label>
            <select id="annee" name="annee">
                <option value="">Toutes</option>
                <?php while ($row = mysqli_fetch_assoc($annees_res)): ?>
                    <option value="<?= $row['annee'] ?>"><?= $row['annee'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <div>
            <label for="type_doc">Type :</label>
            <select id="type_doc" name="type_doc">
                <option value="">Tous</option>
                <option value="epreuve">Épreuves</option>
                <option value="corrige">Corrigés</option>
            </select>
        </div>

        <div>
            <label for="entite">Entité :</label>
            <select id="entite" name="entite">
                <option value="">Toutes</option>
                <?php while ($row = mysqli_fetch_assoc($entites_res)): ?>
                    <option value="<?= $row['id_entite'] ?>"><?= htmlspecialchars($row['nom']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <div>
            <label for="action">Action :</label>
            <select id="action" name="action">
                <option value="">Toutes</option>
                <option value="validé">Validations</option>
                <option value="rejeté">Rejets</option>
            </select>
        </div>

        <button type="submit" id="btnFilter">Filtrer</button>
      </form>

      <div id="tableContainer">
        <?php if (mysqli_num_rows($res) === 0): ?>
          <p>Aucune action effectuée.</p>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>Type</th>
                <th>Matière</th>
                <th>Formation</th>
                <th>Année</th>
                <th>Description</th>
                <th>Date</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                  <td><?= $row['type_doc'] ?></td>
                  <td><?= htmlspecialchars($row['matiere'] ?? 'N/A') ?></td>
                  <td><?= htmlspecialchars($row['formation'] ?? 'N/A') ?></td>
                  <td><?= htmlspecialchars($row['annee'] ?? '') ?></td>
                  <td><?= nl2br(htmlspecialchars($row['description'] ?? '')) ?></td>
                  <td><?= date('d/m/Y H:i', strtotime($row['date_action'])) ?></td>
                  <td>
                    <?php if ($row['action'] === 'Validée' || $row['action'] === 'Validé'): ?>
                      <span class="tag validé">&check;Validé</span>
                    <?php elseif ($row['action'] === 'Rejetée' || $row['action'] === 'Rejeté'): ?>
                      <span class="tag rejeté">&cross;Rejeté</span>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php require_once "../includes/footer.php" ?>
  
  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const filterForm = document.getElementById('filterForm');
        const tableContainer = document.getElementById('tableContainer');

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function buildTable(actions) {
            if (actions.length === 0) {
                tableContainer.innerHTML = '<p>Aucune action trouvée.</p>';
                return;
            }

            let html = `
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Matière</th>
                            <th>Formation</th>
                            <th>Année</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>`;

            actions.forEach(action => {
                const date = new Date(action.date_action);
                const dateStr = date.toLocaleDateString('fr-FR') + ' ' + date.toLocaleTimeString('fr-FR');
                
                html += `<tr>
                    <td>${escapeHtml(action.type_doc || '')}</td>
                    <td>${escapeHtml(action.matiere || 'N/A')}</td>
                    <td>${escapeHtml(action.formation || 'N/A')}</td>
                    <td>${escapeHtml(action.annee || '')}</td>
                    <td>${escapeHtml(action.description || '')}</td>
                    <td>${dateStr}</td>
                    <td>`;

                if (action.action === 'Validée' || action.action === 'Validé') {
                    html += `<span class="tag validé">&check;Validé</span>`;
                } else if (action.action === 'Rejetée' || action.action === 'Rejeté') {
                    html += `<span class="tag rejeté">&cross;Rejeté</span>`;
                } else {
                    html += '-';
                }

                html += `</td></tr>`;
            });

            html += `</tbody></table>`;
            tableContainer.innerHTML = html;
        }

        function fetchActions() {
            const formData = new FormData(filterForm);
            formData.append('filter', '1');

            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => buildTable(data))
            .catch(error => {
                console.error('Erreur:', error);
                tableContainer.innerHTML = '<p>Erreur lors du chargement</p>';
            });
        }

        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetchActions();
        });

        // Chargement initial
        fetchActions();
    });
  </script>

  <script src="assets/js/plugins/simplebar.min.js"></script>
  <script src="assets/js/plugins/popper.min.js"></script>
  <script src="assets/js/icon/custom-icon.js"></script>
  <script src="assets/js/plugins/feather.min.js"></script>
  <script src="assets/js/component.js"></script>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/script.js"></script>
</body>
</html>