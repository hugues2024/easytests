<?php
require_once '../includes/db.php';

// Fonction pour charger les épreuves et corrigés validés avec filtres
function get_validated_documents($conn, $filters = [])
{
  $base_url = 'http://localhost/easytests/';
  $docs = [];

  // Conditions de base pour les épreuves et corrigés (statut = 2)
  $conds_epreuve = ["e.id_statut_validation = 2"];
  $conds_corrige = ["c.id_statut_validation = 2"];

  // Appliquer les filtres
  if (!empty($filters['annee'])) {
    $annee = (int)$filters['annee'];
    $conds_epreuve[] = "e.annee = $annee";
    $conds_corrige[] = "e.annee = $annee";
  }

  if (!empty($filters['type_doc'])) {
    if ($filters['type_doc'] === 'epreuve') {
      $conds_corrige[] = "1=0"; // exclure corrigés
    } elseif ($filters['type_doc'] === 'corrige') {
      $conds_epreuve[] = "1=0"; // exclure épreuves
    }
  }

  if (!empty($filters['entite'])) {
    $entite_id = (int)$filters['entite'];
    $conds_epreuve[] = "e.id_entite = $entite_id";
    $conds_corrige[] = "e.id_entite = $entite_id";
  }

  $where_epreuve = implode(" AND ", $conds_epreuve);
  $where_corrige = implode(" AND ", $conds_corrige);

  // Requête pour les épreuves validées
  $query_epreuves = "
        SELECT e.id_epreuve AS id, 'Épreuve' AS type_doc, m.libelle AS matiere, f.libelle AS formation,
               e.annee, e.description, e.date_publication, e.fichier_epreuve AS fichier,
               en.nom AS entite
        FROM epreuve e
        LEFT JOIN matiere m ON e.id_matiere = m.id_matiere
        LEFT JOIN formation f ON e.id_formation = f.id_formation
        LEFT JOIN entite en ON e.id_entite = en.id_entite
        WHERE $where_epreuve
    ";
  $res = mysqli_query($conn, $query_epreuves);
  while ($r = mysqli_fetch_assoc($res)) {
    $r['date_pub_ts'] = strtotime($r['date_publication']);
    $r['url'] = $base_url . 'uploads/epreuves/' . rawurlencode(basename($r['fichier']));
    $docs[] = $r;
  }

  // Requête pour les corrigés validés
  $query_corriges = "
        SELECT c.id_corrige AS id, 'Corrigé' AS type_doc, m.libelle AS matiere, f.libelle AS formation,
               e.annee, NULL AS description, c.date_publication, c.fichier_corrige AS fichier,
               en.nom AS entite
        FROM corrige c
        LEFT JOIN epreuve e ON c.id_epreuve = e.id_epreuve
        LEFT JOIN matiere m ON e.id_matiere = m.id_matiere
        LEFT JOIN formation f ON e.id_formation = f.id_formation
        LEFT JOIN entite en ON e.id_entite = en.id_entite
        WHERE $where_corrige
    ";
  $res = mysqli_query($conn, $query_corriges);
  while ($r = mysqli_fetch_assoc($res)) {
    $r['date_pub_ts'] = strtotime($r['date_publication']);
    $r['url'] = $base_url . 'uploads/corriges/' . rawurlencode(basename($r['fichier']));
    $docs[] = $r;
  }

  usort($docs, fn($a, $b) => $b['date_pub_ts'] <=> $a['date_pub_ts']);
  return $docs;
}

// Récupérer les filtres disponibles
$annees_res = mysqli_query($conn, "SELECT DISTINCT annee FROM epreuve ORDER BY annee DESC");
$entites_res = mysqli_query($conn, "SELECT id_entite, nom FROM entite ORDER BY nom");

// Gestion du filtre POST (ajax)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
  $filters = [
    'annee' => $_POST['annee'] ?? '',
    'type_doc' => $_POST['type_doc'] ?? '',
    'entite' => $_POST['entite'] ?? '',
  ];
  $docs_valides = get_validated_documents($conn, $filters);

  header('Content-Type: application/json');
  echo json_encode($docs_valides);
  exit;
}

// Chargement initial des documents validés (sans filtres)
$docs_valides = get_validated_documents($conn);
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
  <link rel="icon" href="logo.png" type="image/x-icon">
  <title>EASYTESTS - Documents validés</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="description" content="Easytest Dashboard - A modern and responsive dashboard template." />

  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" id="main-style-link" />
  <style>
    .filter-form {
      margin-bottom: 20px;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 8px;
    }

    .filter-form label {
      font-weight: 600;
      margin-right: 10px;
    }

    .filter-form select {
      padding: 5px 8px;
      margin-right: 15px;
      border-radius: 4px;
      border: 1px solid #ccc;
    }

    .filter-form button {
      padding: 6px 15px;
      background-color: #f5a425;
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

    th,
    td {
      border: 1px solid #ddd;
      padding: 10px;
      text-align: left;
    }

    th {
      background-color: #f5a425;
      color: white;
    }

    .btn-consult {
      background-color: #007bff;
      color: white;
      padding: 6px 10px;
      border-radius: 4px;
      border: none;
      cursor: pointer;
      font-weight: bold;
    }

    #modalOverlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.7);
      z-index: 10000;
      justify-content: center;
      align-items: center;
    }

    #modalContent {
      width: 90%;
      max-width: 900px;
      height: 530px;
      background: white;
      border-radius: 8px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }

    #modalHeader {
      background-color: #f5a425;
      color: white;
      font-weight: bold;
      padding: 10px 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    #modalBody {
      flex: 1;
      padding: 0;
      overflow: hidden;
    }

    #modalBody iframe {
      width: 100%;
      height: 100%;
      border: none;
    }

    #modalClose {
      font-size: 24px;
      cursor: pointer;
    }

    #tableContainer {
      margin-top: 20px;
    }
  </style>
</head>

<body>
  <?php require_once "../includes/navbar.php" ?>
  <?php require_once "../includes/header.php" ?>

  <div class="pc-container">
    <div class="pc-content">
      <h2>Documents validés</h2>

      <!-- Formulaire de filtrage -->
      <form id="filterForm" class="filter-form" method="post" action="">
        <label for="annee">Année :</label>
        <select id="annee" name="annee">
          <option value="">Toutes</option>
          <?php while ($row = mysqli_fetch_assoc($annees_res)): ?>
            <option value="<?= $row['annee'] ?>"><?= $row['annee'] ?></option>
          <?php endwhile; ?>
        </select>

        <label for="type_doc">Type :</label>
        <select id="type_doc" name="type_doc">
          <option value="">Tous</option>
          <option value="epreuve">Épreuves</option>
          <option value="corrige">Corrigés</option>
        </select>

        <label for="entite">Entité :</label>
        <select id="entite" name="entite">
          <option value="">Toutes</option>
          <?php while ($row = mysqli_fetch_assoc($entites_res)): ?>
            <option value="<?= $row['id_entite'] ?>"><?= htmlspecialchars($row['nom']) ?></option>
          <?php endwhile; ?>
        </select>

        <button type="submit" id="btnFilter">Filtrer</button>
      </form>

      <!-- Conteneur du tableau (rempli par JS) -->
      <div id="tableContainer">
        <!-- Le contenu du tableau sera énéré à ce niveau -->
      </div>
    </div>
  </div>

  <!-- Popup modal -->
  <div id="modalOverlay">
    <div id="modalContent">
      <div id="modalHeader">
        <div id="modalTitle">Document</div>
        <div id="modalClose">&times;</div>
      </div>
      <div id="modalBody">
        <!-- iframe affichera le document -->
        <iframe src="" id="modalIframe"></iframe>
      </div>
    </div>
  </div>

  <?php require_once "../includes/footer.php" ?>

  <script src="assets/js/plugins/simplebar.min.js"></script>
  <script src="assets/js/plugins/popper.min.js"></script>
  <script src="assets/js/icon/custom-icon.js"></script>
  <script src="assets/js/plugins/feather.min.js"></script>
  <script src="assets/js/component.js"></script>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/script.js"></script>

  <script>
    // Initialisation des éléments DOM
    const tableContainer = document.getElementById('tableContainer');
    const modalOverlay = document.getElementById('modalOverlay');
    const modalClose = document.getElementById('modalClose');
    const modalIframe = document.getElementById('modalIframe');
    const filterForm = document.getElementById('filterForm');

    // Fonction pour construire le tableau HTML
    function buildTable(documents) {
      if (documents.length === 0) {
        tableContainer.innerHTML = '<p>Aucun document trouvé.</p>';
        return;
      }

      let html = `
        <table>
          <thead>
            <tr>
              <th>Type</th>
              <th>Matière</th>
              <th>Formation</th>
              <th>Entité</th>
              <th>Année</th>
              <th>Description</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
      `;

      documents.forEach(doc => {
        html += `
          <tr>
            <td>${doc.type_doc}</td>
            <td>${doc.matiere || 'N/A'}</td>
            <td>${doc.formation || 'N/A'}</td>
            <td>${doc.entite || 'N/A'}</td>
            <td>${doc.annee}</td>
            <td>${doc.description ? doc.description.replace(/\n/g, '<br>') : ''}</td>
            <td>${new Date(doc.date_publication).toLocaleDateString('fr-FR')}</td>
            <td><button class="btn-consult" data-url="${doc.url}">Consulter</button></td>
          </tr>
        `;
      });

      html += `</tbody></table>`;
      tableContainer.innerHTML = html;

      // Ajouter les listeners sur les boutons de consultation
      document.querySelectorAll('.btn-consult').forEach(btn => {
        btn.addEventListener('click', () => {
          const url = btn.getAttribute('data-url');
          modalIframe.src = url;
          modalOverlay.style.display = 'flex';
          window.scrollTo(0, 0);
        });
      });
    }

    // Fermer modal
    modalClose.onclick = () => {
      modalOverlay.style.display = 'none';
      modalIframe.src = '';
    };

    // Charger documents avec filtres via ajax POST
    function fetchDocuments() {
      const formData = new FormData(filterForm);
      formData.append('filter', '1');

      fetch('', {
          method: 'POST',
          body: formData
        })
        .then(res => res.json())
        .then(data => {
          console.log('Documents reçus:', data);
          buildTable(data);
        })
        .catch(error => {
          console.error('Erreur lors du chargement:', error);
          tableContainer.innerHTML = '<p>Erreur lors du chargement des documents.</p>';
        });
    }

    // Gestion filtre formulaire
    filterForm.addEventListener('submit', e => {
      e.preventDefault();
      fetchDocuments();
    });

    // Chargement initial du tableau
    document.addEventListener('DOMContentLoaded', function() {
      // Afficher les documents initiaux
      buildTable(<?= json_encode($docs_valides) ?>);
    });
  </script>
</body>

</html>


