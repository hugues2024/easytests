<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_data'])) {
  exit;
}

// Récupération des données utilisateur
$user_info = $_SESSION['user_data'];
require_once '../includes/db.php';

// Détermination du rôle
$id_field = 'id_utilisateur';
if ($user_info['role_libelle'] === 'admin') {
  $id_field = 'id_administrateur';
} elseif ($user_info['role_libelle'] === 'moderateur') {
  $id_field = 'id_moderateur';
}

// Récupération des paramètres de recherche et filtre
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_type = isset($_GET['filter']) ? $_GET['filter'] : 'tous';

// Requête SQL pour les favoris
$base_query = "SELECT s.*, 
            e.fichier_epreuve, e.description as epreuve_desc, e.annee as epreuve_annee,
            c.fichier_corrige, c.description as corrige_desc,
            m.libelle as matiere, n.libelle as niveau, f.libelle as formation,
            en.nom as entite, te.libelle as type_entite
          FROM sauvegarde s
          LEFT JOIN epreuve e ON s.id_epreuve = e.id_epreuve
          LEFT JOIN corrige c ON s.id_corrige = c.id_corrige
          LEFT JOIN epreuve e2 ON c.id_epreuve = e2.id_epreuve
          LEFT JOIN matiere m ON COALESCE(e.id_matiere, e2.id_matiere) = m.id_matiere
          LEFT JOIN niveau n ON COALESCE(e.id_niveau, e2.id_niveau) = n.id_niveau
          LEFT JOIN formation f ON COALESCE(e.id_formation, e2.id_formation) = f.id_formation
          LEFT JOIN entite en ON COALESCE(e.id_entite, e2.id_entite) = en.id_entite
          LEFT JOIN type_entite te ON en.id_type_entite = te.id_type_entite
          WHERE s.$id_field = ?";

$params = [$user_info['id']];
$param_types = "i";

// Filtre par type
if ($filter_type === 'epreuves') {
  $base_query .= " AND s.id_epreuve IS NOT NULL";
} elseif ($filter_type === 'corriges') {
  $base_query .= " AND s.id_corrige IS NOT NULL";
}

// Recherche
if (!empty($search_query)) {
  $base_query .= " AND (
        m.libelle LIKE ? OR 
        n.libelle LIKE ? OR 
        f.libelle LIKE ? OR 
        en.nom LIKE ? OR 
        te.libelle LIKE ? OR 
        e.annee LIKE ? OR 
        e2.annee LIKE ? OR
        e.description LIKE ? OR
        c.description LIKE ?
    )";
  $search_param = "%$search_query%";
  $params = array_merge($params, array_fill(0, 9, $search_param));
  $param_types .= str_repeat("s", 9);
}

$base_query .= " ORDER BY s.date_sauvegarde DESC";

$stmt = $conn->prepare($base_query);
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$favoris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
  <link rel="icon" href="../logo.png" type="image/x-icon">
  <title>EASYTESTS - Mes favoris</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" id="main-style-link" />

  <style>
    body {
      background-color: #F8F5F1;
      color: #333333;
    }

    .pc-container {
      box-shadow: 0 0 40px rgba(0, 0, 0, 0.08);
      border-radius: 10px;
    }

    .search-filter-container {
      background: linear-gradient(135deg, #FFFFFF, #FDF9F6);
      border-radius: 15px;
      box-shadow: 0 10px 35px rgba(0, 0, 0, 0.1);
      padding: 20px;
      margin-bottom: 20px;
      border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .search-row {
      display: flex;
      align-items: center;
      gap: 15px;
      flex-wrap: wrap;
    }

    .search-input-group {
      flex: 1;
      min-width: 300px;
      display: flex;
      align-items: center;
      background: white;
      border-radius: 10px;
      border: 2px solid rgba(228, 143, 14, 0.2);
      overflow: hidden;
      transition: border-color 0.3s ease;
    }

    .search-input-group:focus-within {
      border-color: rgba(228, 143, 14, 0.6);
    }

    .search-input {
      flex: 1;
      border: none;
      outline: none;
      padding: 12px 15px;
      font-size: 14px;
      background: transparent;
    }

    .search-btn {
      background: rgba(228, 143, 14, 0.94);
      color: white;
      border: none;
      padding: 12px 20px;
      cursor: pointer;
      transition: background 0.3s ease;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .search-btn:hover {
      background: rgba(228, 143, 14, 1);
    }

    .filter-group {
      display: flex;
      align-items: center;
      gap: 10px;
      background: white;
      border-radius: 10px;
      padding: 8px;
      border: 2px solid rgba(228, 143, 14, 0.2);
    }

    .filter-select {
      border: none;
      outline: none;
      padding: 8px 12px;
      font-size: 14px;
      background: transparent;
      cursor: pointer;
      color: #333;
      font-weight: 500;
    }

    .favoris-container {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
      gap: 20px;
      padding: 20px 0;
    }

    .favori-card {
      background: linear-gradient(135deg, #FFFFFF, #FDF9F6);
      border-radius: 15px;
      box-shadow: 0 10px 35px rgba(0, 0, 0, 0.1);
      overflow: hidden;
      transition: transform 0.3s ease;
      border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .favori-card:hover {
      transform: translateY(-5px);
    }

    .favori-header {
      background-color: rgba(228, 143, 14, 0.94);
      color: white;
      padding: 15px;
      position: relative;
    }

    .favori-header h5 {
      font-weight: 600;
      margin-bottom: 5px;
    }

    .favori-body {
      padding: 15px;
    }

    .favori-info {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .info-item {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
    }

    .info-icon {
      width: 16px;
      height: 16px;
      color: rgba(228, 143, 14, 0.8);
    }

    .favori-footer {
      border-top: 1px solid rgba(0, 0, 0, 0.05);
      padding: 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .badge-type {
      background-color: #6c757d;
      color: white;
      font-weight: 500;
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 11px;
      position: absolute;
      top: 15px;
      right: 15px;
    }

    .badge-type.epreuve {
      background-color: #28a745;
    }

    .badge-type.corrige {
      background-color: #007bff;
    }

    .btn-action {
      padding: 8px 16px;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      font-size: 12px;
      font-weight: 500;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.3s ease;
    }

    .btn-primary {
      background-color: rgb(223, 171, 26);
      color: white;
    }

    .btn-primary:hover {
      background-color: #0d3b7a;
      transform: translateY(-2px);
    }

    .btn-danger {
      background-color: #dc3545;
      color: white;
    }

    .btn-danger:hover {
      background-color: #c82333;
      transform: translateY(-2px);
    }

    .empty-message {
      grid-column: 1 / -1;
      text-align: center;
      padding: 40px;
      background: linear-gradient(135deg, #FFFFFF, #FDF9F6);
      border-radius: 15px;
      box-shadow: 0 10px 35px rgba(0, 0, 0, 0.1);
      margin: 20px 0;
      animation: fadeInScale 0.8s ease-out;
    }

    .empty-message i {
      font-size: 3rem;
      color: #F5A425;
      margin-bottom: 20px;
    }

    @keyframes fadeInScale {
      from {
        opacity: 0;
        transform: scale(0.9);
      }

      to {
        opacity: 1;
        transform: scale(1);
      }
    }

    @media (max-width: 768px) {
      .search-row {
        flex-direction: column;
        align-items: stretch;
      }

      .search-input-group {
        min-width: unset;
      }

      .favoris-container {
        grid-template-columns: 1fr;
      }

      .favori-card {
        margin: 0 10px;
      }
    }

    /* Modal styles */
    #modalOverlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.6);
      z-index: 9999;
      justify-content: center;
      align-items: center;
    }

    #modalContent {
      background: white;
      width: 100%;
      max-width: 2000px;
      height: 100vh;
      border-radius: 8px;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    #modalHeader {
      padding: 10px 15px;
      background-color: rgba(228, 143, 14, 0.94);
      color: white;
      font-weight: 700;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    #modalBody {
      flex: 1;
      overflow: auto;
      padding: 10px;
    }

    #modalBody iframe {
      width: 100%;
      height: 100%;
      border: none;
    }

    #modalClose {
      cursor: pointer;
      font-size: 1.5rem;
      font-weight: 700;
    }
  </style>
</head>

<body>

  <?php require_once "../includes/navbar.php" ?>
  <?php require_once "../includes/header.php" ?>

  <div class="pc-container">
    <div class="pc-content">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title">
                <h3 class="m-b-10">Mes favoris</h3>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-sm-12">
          <div class="card" style="background: transparent; border: none; box-shadow: none;">
            <div class="card-body">

              <!-- Barre de recherche et filtre -->
              <div class="search-filter-container">
                <form method="GET" action="">
                  <div class="search-row">
                    <div class="search-input-group">
                      <input type="text" name="search" class="search-input"
                        placeholder="Rechercher dans les favoris (matière, formation, établissement, année...)"
                        value="<?= htmlspecialchars($search_query) ?>">
                      <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                        <span>Rechercher</span>
                      </button>
                    </div>

                    <div class="filter-group">
                      <i class="fas fa-filter info-icon"></i>
                      <select name="filter" class="filter-select" onchange="this.form.submit()">
                        <option value="tous" <?= $filter_type === 'tous' ? 'selected' : '' ?>>Tout</option>
                        <option value="epreuves" <?= $filter_type === 'epreuves' ? 'selected' : '' ?>>Épreuves</option>
                        <option value="corriges" <?= $filter_type === 'corriges' ? 'selected' : '' ?>>Corrigés</option>
                      </select>
                    </div>
                  </div>
                </form>
              </div>

              <?php if (empty($favoris)): ?>
                <div class="empty-message">
                  <i class="fas fa-bookmark"></i>
                  <h4>
                    <?php if (!empty($search_query) || $filter_type !== 'tous'): ?>
                      Aucun résultat trouvé
                    <?php else: ?>
                      Votre liste de favoris est vide
                    <?php endif; ?>
                  </h4>
                  <p class="text-muted">
                    <?php if (!empty($search_query) || $filter_type !== 'tous'): ?>
                      Essayez de modifier vos critères de recherche ou de filtre.
                    <?php else: ?>
                      Lorsque vous ajouterez des épreuves ou corrigés à vos favoris, ils apparaîtront ici.
                    <?php endif; ?>
                  </p>
                </div>
              <?php else: ?>
                <div class="favoris-container">
                  <?php foreach ($favoris as $favori): ?>
                    <div class="favori-card">
                      <div class="favori-header">
                        <h5>
                          <?= htmlspecialchars($favori['matiere'] ?? 'Matière inconnue') ?>
                        </h5>
                        <small><?= htmlspecialchars($favori['niveau'] ?? 'Niveau inconnu') ?> • <?= htmlspecialchars($favori['formation'] ?? 'Formation inconnue') ?></small>
                        <span class="badge-type <?= $favori['id_epreuve'] ? 'epreuve' : 'corrige' ?>">
                          <?= $favori['id_epreuve'] ? 'ÉPREUVE' : 'CORRIGÉ' ?>
                        </span>
                      </div>

                      <div class="favori-body">
                        <div class="favori-info">
                          <div class="info-item">
                            <i class="fas fa-university info-icon"></i>
                            <span><strong>Établissement:</strong> <?= htmlspecialchars($favori['entite'] ?? 'Inconnu') ?></span>
                          </div>

                          <div class="info-item">
                            <i class="fas fa-tag info-icon"></i>
                            <span><strong>Type:</strong> <?= htmlspecialchars($favori['type_entite'] ?? 'Inconnu') ?></span>
                          </div>

                          <div class="info-item">
                            <i class="fas fa-calendar info-icon"></i>
                            <span><strong>Année:</strong> <?= htmlspecialchars($favori['epreuve_annee'] ?? ($favori['id_corrige'] ? htmlspecialchars($favori['epreuve_annee'] ?? 'Inconnue') : 'Inconnue')) ?></span>
                          </div>

                          <div class="info-item">
                            <i class="fas fa-bookmark info-icon"></i>
                            <span><strong>Ajouté le:</strong> <?= date('d/m/Y à H:i', strtotime($favori['date_sauvegarde'])) ?></span>
                          </div>

                          <?php if ($favori['id_epreuve'] && !empty($favori['epreuve_desc'])): ?>
                            <div class="info-item">
                              <i class="fas fa-info-circle info-icon"></i>
                              <span><strong>Description:</strong> <?= htmlspecialchars($favori['epreuve_desc']) ?></span>
                            </div>
                          <?php elseif ($favori['id_corrige']): ?>
                            <div class="info-item">
                              <i class="fas fa-info-circle info-icon"></i>
                              <span><strong>Description:</strong> <?= !empty($favori['corrige_desc']) ? htmlspecialchars($favori['corrige_desc']) : 'Aucune description' ?></span>
                            </div>
                          <?php endif; ?>
                        </div>
                      </div>

                      <div class="favori-footer">
                        <button class="btn-action btn-primary consult-btn"
                          data-title="<?= htmlspecialchars($favori['matiere'] ?? 'Matière inconnue') ?> - <?= htmlspecialchars($favori['formation'] ?? 'Formation inconnue') ?> (<?= htmlspecialchars(
                                                                                                                                                                                    $favori['epreuve_annee'] ?? (isset($favori['id_corrige']) ? 'Inconnue' : 'Inconnue')
                                                                                                                                                                                  ) ?>)" data-url="../<?= htmlspecialchars($favori['id_epreuve'] ? $favori['fichier_epreuve'] : $favori['fichier_corrige']) ?>">
                          <i class="fas fa-eye"></i> Consulter
                        </button>

                        <a href="actions/supprimer_favori.php?id=<?= $favori['id_sauvegarde'] ?>"
                          class="btn-action btn-danger"
                          onclick="return confirm('Êtes-vous sûr de vouloir retirer ce favori ?')">
                          <i class="fas fa-trash"></i> Retirer
                        </a>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal pour la consultation -->
  <div id="modalOverlay">
    <div id="modalContent">
      <div id="modalHeader">
        <div id="modalTitle">Document</div>
        <div id="modalClose">&times;</div>
      </div>
      <div id="modalBody">
        <iframe src="" id="modalIframe"></iframe>
      </div>
    </div>
  </div>
  <?php require_once "../includes/footer.php" ?>

  <script>
    // Gestion du modal de consultation
    const modalOverlay = document.getElementById('modalOverlay');
    const modalIframe = document.getElementById('modalIframe');
    const modalTitle = document.getElementById('modalTitle');
    const modalClose = document.getElementById('modalClose');

    function openModal(title, url) {
      modalTitle.textContent = title;
      modalIframe.src = url;
      modalOverlay.style.display = 'flex';
      document.body.style.overflow = 'hidden';
    }

    modalClose.onclick = function() {
      modalOverlay.style.display = 'none';
      modalIframe.src = '';
      document.body.style.overflow = 'auto';
    };

    modalOverlay.onclick = function(e) {
      if (e.target === modalOverlay) {
        modalClose.onclick();
      }
    };

    // Gestion des boutons de consultation
    document.querySelectorAll('.consult-btn').forEach(btn => {
      btn.addEventListener('click', function() {
        const title = this.getAttribute('data-title');
        const url = this.getAttribute('data-url');
        openModal(title, url);
      });
    });
  </script>

  <script src="assets/js/plugins/simplebar.min.js"></script>
  <script src="assets/js/plugins/popper.min.js"></script>
  <script src="assets/js/icon/custom-icon.js"></script>
  <script src="assets/js/plugins/feather.min.js"></script>
  <script src="assets/js/component.js"></script>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/script.js"></script>

  <div class="floting-button fixed bottom-[50px] right-[30px] z-[1030]">
  </div>

  <script>
    layout_change('false');
  </script>

  <script>
    layout_theme_sidebar_change('dark');
  </script>

  <script>
    change_box_container('false');
  </script>

  <script>
    layout_caption_change('true');
  </script>

  <script>
    layout_rtl_change('false');
  </script>

  <script>
    preset_change('preset-1');
  </script>

  <script>
    main_layout_change('vertical');
  </script>

</body>

</html>