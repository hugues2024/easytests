<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">


<head>
  <link rel="icon" href="logo.png" type="image/x-icon">
  <title>EASYTESTS</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="description" content="Easytest Dashboard - A modern and responsive dashboard template." />

  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" id="main-style-link" />

</head>

<?php
session_start();

// Fonction pour afficher les messages
function displayMessages()
{
  $output = '';

  // Messages d'erreur
  if (isset($_SESSION['errors']) && !empty($_SESSION['errors'])) {
    foreach ($_SESSION['errors'] as $error) {
      $output .= '<div class="alert alert-error">';
      $output .= '<span class="alert-icon">✗</span>';
      $output .= '<span>' . htmlspecialchars($error) . '</span>';
      $output .= '<button class="alert-close" onclick="closeAlert(this)">×</button>';
      $output .= '</div>';
    }
    unset($_SESSION['errors']);
  }

  // Messages de succès
  if (isset($_SESSION['message'])) {
    $type = $_SESSION['message']['type'];
    $text = $_SESSION['message']['text'];
    $icon = ($type === 'success') ? '✓' : (($type === 'error') ? '✗' : '⚠');

    $output .= '<div class="alert alert-' . $type . '">';
    $output .= '<span class="alert-icon">' . $icon . '</span>';
    $output .= '<span>' . htmlspecialchars($text) . '</span>';
    $output .= '<button class="alert-close" onclick="closeAlert(this)">×</button>';
    $output .= '</div>';

    unset($_SESSION['message']);
  }

  return $output;
}

// Fonction pour récupérer les anciennes valeurs du formulaire (peut être utile pour d'autres formulaires)
function getOldValue($field)
{
  if (isset($_SESSION['old_data'][$field])) {
    return htmlspecialchars($_SESSION['old_data'][$field]);
  }
  return '';
}

// Fonction pour vérifier si un champ était sélectionné (peut être aussi utile pour d'autres formulaires)
function isSelected($field, $value)
{
  if (isset($_SESSION['old_data'][$field]) && $_SESSION['old_data'][$field] == $value) {
    return 'selected';
  }
  return '';
}
?>

<body>

  <div id="message-container">
    <?php echo displayMessages(); ?>
  </div>

  <?php require_once "../includes/navbar.php" ?>

  <?php require_once "../includes/header.php" ?>



  <div class="pc-container">
    <div class="pc-content" style="background-color: #f0f2f5; padding: 20px;">

      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title">
                <h5 class="m-b-10" style="font-weight: bold; color: #000;">Gestion des épreuves (Admin)</h5>
              </div>
            </div>
          </div>
        </div>
      </div>

      <button id="btnPublierEpreuve" class="btn btn-warning mb-4">
        <i class="fas fa-upload me-2"></i>Publier une épreuve
      </button>

      <div class="card mb-4" style="border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <div class="card-body">
          <h5 class="card-title" style="font-weight: bold; color: #000;">Rechercher les épreuves</h5>
          <form method="GET" action="">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="search" class="form-label">Rechercher</label>
                <div class="input-group">
                  <input type="text" class="form-control" id="search" name="search" placeholder="Matière, niveau, formation, entité, année..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                  <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search">🔍</i>
                  </button>
                </div>
              </div>

            </div>

          </form>
        </div>
      </div>


      <div class="cards-container">
        <?php
        require_once '../includes/db.php';
        require_once '../includes/functions.php';

        // Construction de la requête pour récupérer TOUTES les épreuves
        $query = "SELECT e.*, m.libelle as matiere, n.libelle as niveau, f.libelle as formation,
                 en.nom as entite, te.libelle as type_entite,
                 CASE
                     WHEN ge.id_administrateur > 0 THEN 'Administrateur'
                     WHEN ge.id_moderateur > 0 THEN 'Modérateur'
                     ELSE CONCAT(u.nom, ' ', u.prenom)
                 END as user_full_name,
                 sv.libelle as statut_validation
          FROM epreuve e
          JOIN matiere m ON e.id_matiere = m.id_matiere
          JOIN niveau n ON e.id_niveau = n.id_niveau
          JOIN formation f ON e.id_formation = f.id_formation
          JOIN entite en ON e.id_entite = en.id_entite
          JOIN type_entite te ON en.id_type_entite = te.id_type_entite
          JOIN gestion_epreuve ge ON e.id_epreuve = ge.id_epreuve
          LEFT JOIN utilisateur u ON ge.id_utilisateur = u.id_utilisateur
          JOIN statut_validation sv ON e.id_statut_validation = sv.id_statut_validation
          WHERE ge.id_action = 1"; // 1 = publier

        $params = [];
        $types = "";

        // Application du filtre de statut
        if (isset($_GET['statut_validation']) && !empty($_GET['statut_validation'])) {
          $query .= " AND e.id_statut_validation = ?";
          $params[] = $_GET['statut_validation'];
          $types .= "i";
        }

        // Application de la recherche textuelle
        if (isset($_GET['search']) && !empty($_GET['search'])) {
          $searchTerm = '%' . $_GET['search'] . '%';
          $query .= " AND (m.libelle LIKE ? OR n.libelle LIKE ? OR f.libelle LIKE ? OR en.nom LIKE ? OR e.annee LIKE ?)";
          $params[] = $searchTerm;
          $params[] = $searchTerm;
          $params[] = $searchTerm;
          $params[] = $searchTerm;
          $params[] = $searchTerm;
          $types .= "sssss";
        }

        $stmt = $conn->prepare($query);

        if (!empty($params)) {
          $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        // Requêtes pour compter les commentaires et likes
        $countCommentsQuery = "SELECT COUNT(*) as comment_count FROM commentaire WHERE id_epreuve = ?";
        $countLikesQuery = "SELECT COUNT(*) as like_count FROM likes WHERE id_epreuve = ?";

        if ($result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {
            // Compter les commentaires
            $stmtComments = $conn->prepare($countCommentsQuery);
            $stmtComments->bind_param("i", $row['id_epreuve']);
            $stmtComments->execute();
            $commentResult = $stmtComments->get_result();
            $commentCount = $commentResult->fetch_assoc()['comment_count'];
            $stmtComments->close();

            // Compter les likes
            $stmtLikes = $conn->prepare($countLikesQuery);
            $stmtLikes->bind_param("i", $row['id_epreuve']);
            $stmtLikes->execute();
            $likeResult = $stmtLikes->get_result();
            $likeCount = $likeResult->fetch_assoc()['like_count'];
            $stmtLikes->close();

            // Déterminer la couleur du badge selon le statut
            $badgeColor = 'bg-secondary';
            $showMotif = false;
            $statusText = strtoupper($row['statut_validation']);

            if ($row['id_statut_validation'] == 3) { // Rejetée
              $badgeColor = 'bg-danger';
              $statusText = 'REFUSÉ (Appuyez pour voir la raison)';
              $showMotif = !empty($row['motif']);
            } elseif ($row['id_statut_validation'] == 1) {
              $badgeColor = 'bg-warning';
            } elseif ($row['id_statut_validation'] == 2) {
              $badgeColor = 'bg-success';
            } elseif ($row['id_statut_validation'] == 4) {
              $badgeColor = 'bg-info';
            }

            echo '
                <div class="card-item">
                    <div class="card h-100">
                        <div class="card-header" style="background-color:rgba(228, 143, 14, 0.94); color: white;">
                            <h5 class="mb-0" style="font-weight: bold; color: #000;">Epreuve de ' . $row['matiere'] . '</h5>
                            <small class="d-block" style="font-weight: bold; color: #000;">' . $row['niveau'] . '</small>
                        </div>
                        <div class="card-body" style="padding: 1rem;">
                            <div class="mb-2">
                                <small class="text-muted">Publié par</small>
                                <p class="mb-0" style="font-weight: bold; color: #000;">' . $row['user_full_name'] . '</p>
                            </div>
                            
                            <div class="mb-2">
                                <small class="text-muted">Date</small>
                                <p class="mb-0" style="font-weight: bold; color: #000;">' . date('d/m/Y', strtotime($row['date_publication'])) . '</p>
                            </div>
                            
                            <div class="mb-2">
                                <small class="text-muted">Formation</small>
                                <p class="mb-0" style="font-weight: bold; color: #000;">' . $row['formation'] . '</p>
                            </div>
                            
                            <div class="mb-2">
                                <small class="text-muted">Entité (' . $row['type_entite'] . ')</small>
                                <p class="mb-0" style="font-weight: bold; color: #000;">' . $row['entite'] . ' • ' . $row['annee'] . '</p>
                            </div>
                            
                            <div class="mb-3">
                                <small class="text-muted">Statut de validation</small>
                                <span class="badge ' . $badgeColor . '" id="statusBadge_' . $row['id_epreuve'] . '" style="cursor: ' . ($showMotif ? 'pointer' : 'default') . '; font-weight: bold; color: #000;">' . $statusText . '</span>
                            </div>';

            if ($showMotif) {
              echo '
                                <div class="alert alert-danger mt-2 mb-3" id="motif_' . $row['id_epreuve'] . '" style="display: none;">
                                    <strong style="font-weight: bold; color: #000;">Raison du refus :</strong><br>
                                    ' . $row['motif'] . '
                                </div>';
            }

            echo '
                            <div class="d-flex justify-content-between mb-3">
                                <span class="badge bg-secondary" style="font-weight: bold; color: #000;">' . $likeCount . ' like(s)</span>
                                <span class="badge bg-secondary" style="font-weight: bold; color: #000;">' . $commentCount . ' commentaire(s)</span>
                            </div>
                            
<button class="btn btn-secondary btn-sm w-100 mb-2 consult-btn" 
        data-title="' . htmlspecialchars($row['matiere']) . ' - ' . htmlspecialchars($row['formation']) . ' (' . htmlspecialchars($row['annee']) . ')" 
        data-url="../' . htmlspecialchars($row['fichier_epreuve']) . '" 
        style="font-weight: bold; color: #000;">
    <i class="fas fa-eye me-1"></i> Consulter
</button>
                        </div>
                        <div class="card-footer bg-transparent" style="padding: 0.75rem 1rem;">
                            <div class="d-flex justify-content-between">
                                <a href="actions/remplacer_epreuve.php?id=' . $row['id_epreuve'] . '" class="btn btn-sm btn-warning" style="font-weight: bold; color: #000;">
                                    <i class="fas fa-edit me-1"></i> Remplacer
                                </a>
                                <a href="actions/supprimer_epreuve.php?id=' . $row['id_epreuve'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Êtes-vous sûr de vouloir supprimer cette épreuve ?\')" style="font-weight: bold; color: #000;">
                                    <i class="fas fa-trash me-1"></i> Supprimer
                                </a>
                            </div>
                        </div>
                    </div>
                </div>';

            if ($showMotif) {
              echo '
                    <script>
                        document.getElementById("statusBadge_' . $row['id_epreuve'] . '").addEventListener("click", function() {
                            var motifDiv = document.getElementById("motif_' . $row['id_epreuve'] . '");
                            if (motifDiv.style.display === "none") {
                                motifDiv.style.display = "block";
                            } else {
                                motifDiv.style.display = "none";
                            }
                        });
                    </script>';
            }
          }
        } else {
          echo '<div class="col-12">
                    <div class="alert alert-info">Aucune épreuve trouvée avec les critères de recherche ou de filtre.</div>
                  </div>';
        }
        $stmt->close();
        ?>
      </div>

      <div id="publierOverlay" class="overlay" style="display: none;">
        <div class="overlay-content" style="background-color: white; padding: 20px; border-radius: 10px; width: 80%; max-width: 800px; margin: 50px auto;">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div style="display: flex; gap: 430px;">
              <h4 style="font-weight: bold; color: orange;">Publier une nouvelle épreuve</h4>
              <button id="closePublierForm" class="btn btn-sm ">
                <i class="fas fa-times">&#10060;</i>
              </button>
            </div>

          </div>

          <form id="formPublierEpreuve" action="actions/publier_epreuve.php" method="post" enctype="multipart/form-data">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="matiere" class="form-label" style="font-weight: bold; color: #000;">Matière <span style="color: red;">**</span></label>
                  <select class="form-select" id="matiere" name="matiere" required>
                    <option value="">Sélectionner une matière</option>
                    <?php
                    $matieres = $conn->query("SELECT * FROM matiere");
                    while ($matiere = $matieres->fetch_assoc()) {
                      echo '<option value="' . $matiere['id_matiere'] . '">' . $matiere['libelle'] . '</option>';
                    }
                    ?>
                  </select>
                </div>

                <div class="mb-3">
                  <label for="niveau" class="form-label" style="font-weight: bold; color: #000;">Niveau <span style="color: red;">**</span></label>
                  <select class="form-select" id="niveau" name="niveau" required>
                    <option value="">Sélectionner un niveau</option>
                    <?php
                    $niveaux = $conn->query("SELECT * FROM niveau");
                    while ($niveau = $niveaux->fetch_assoc()) {
                      echo '<option value="' . $niveau['id_niveau'] . '">' . $niveau['libelle'] . '</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="col-md-6">
                <div class="mb-3">
                  <label for="formation" class="form-label" style="font-weight: bold; color: #000;">Formation <span style="color: red;">**</span></label>
                  <select class="form-select" id="formation" name="formation" required>
                    <option value="">Sélectionner une formation</option>
                    <?php
                    $formations = $conn->query("SELECT * FROM formation");
                    while ($formation = $formations->fetch_assoc()) {
                      echo '<option value="' . $formation['id_formation'] . '">' . $formation['libelle'] . '</option>';
                    }
                    ?>
                  </select>
                </div>

                <div class="mb-3">
                  <label for="entite" class="form-label" style="font-weight: bold; color: #000;">Établissement <span style="color: red;">**</span></label>
                  <select class="form-select" id="entite" name="entite" required>
                    <option value="">Sélectionner un établissement</option>
                    <?php
                    $entites = $conn->query("SELECT e.*, te.libelle as type_entite FROM entite e JOIN type_entite te ON e.id_type_entite = te.id_type_entite");
                    while ($entite = $entites->fetch_assoc()) {
                      echo '<option value="' . $entite['id_entite'] . '">' . $entite['nom'] . ' (' . $entite['type_entite'] . ')</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>
            </div>

            <div class="mb-3">
              <label for="annee" class="form-label" style="font-weight: bold; color: #000;">Année <span style="color: red;">**</span></label>
              <input type="text" class="form-control" id="annee" name="annee" required>
            </div>

            <div class="mb-3">
              <label for="fichier_epreuve" class="form-label" style="font-weight: bold; color: #000;">Fichier de l'épreuve (PDF uniquement) <span style="color: red;">**</span></label>
              <input type="file" class="form-control" id="fichier_epreuve" name="fichier_epreuve" accept=".pdf" required>
            </div>

            <div class="mb-3">
              <label for="description" class="form-label" style="font-weight: bold; color: #000;">Description (optionnelle)</label>
              <textarea class="form-control" id="description" name="description" rows="3"></textarea>
            </div>

            <div style="font-size: 0.8em; color: #666; text-align: right; margin-top: 5px; font-style: italic;">
              <span style="color: red;">**</span> veut dire Champ obligatoire
            </div>

            <div class="d-flex justify-content-end">
              <button type="button" id="cancelPublierForm" class="btn btn-secondary me-2">Annuler</button>
              <button type="submit" class="btn btn-warning">Publier</button>
            </div>
          </form>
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

      <style>
        .alert {
          padding: 15px 20px;
          margin: 20px 0;
          border: 1px solid transparent;
          border-radius: 8px;
          position: relative;
          font-size: 16px;
          font-weight: 500;
          display: flex;
          align-items: center;
          gap: 10px;
          animation: slideIn 0.3s ease-out;
        }

        .alert-success {
          color: #155724;
          background-color: #d4edda;
          border-color: #c3e6cb;
          box-shadow: 0 4px 6px rgba(21, 87, 36, 0.1);
          z-index: 1500;

        }

        .alert-error {
          color: #721c24;
          background-color: #f8d7da;
          border-color: #f5c6cb;
          box-shadow: 0 4px 6px rgba(114, 28, 36, 0.1);
          z-index: 1500;
        }

        .alert-warning {
          color: #856404;
          background-color: #fff3cd;
          border-color: #ffeaa7;
          box-shadow: 0 4px 6px rgba(133, 100, 4, 0.1);
        }

        .alert-icon {
          font-size: 24px;
          font-weight: bold;
        }

        .alert-close {
          position: absolute;
          top: 10px;
          right: 15px;
          background: none;
          border: none;
          font-size: 20px;
          cursor: pointer;
          color: inherit;
          opacity: 0.7;
          transition: opacity 0.2s;
        }

        .alert-close:hover {
          opacity: 1;
        }

        @keyframes slideIn {
          from {
            transform: translateY(-20px);
            opacity: 0;
          }

          to {
            transform: translateY(0);
            opacity: 1;
          }
        }

        .alert.fade-out {
          animation: fadeOut 0.3s ease-out forwards;
        }

        @keyframes fadeOut {
          from {
            transform: translateY(0);
            opacity: 1;
          }

          to {
            transform: translateY(-20px);
            opacity: 0;
          }
        }

        .cards-container {
          display: flex;
          flex-wrap: wrap;
          gap: 20px;
          padding: 10px 0;
          justify-content: center;
        }

        .card-item {
          flex: 0 0 calc(44.444% - 14px);
          min-width: 400px;
          max-width: calc(44.444% - 14px);
          margin-bottom: 20px;
        }


        .overlay {
          position: fixed;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          background-color: rgba(0, 0, 0, 0.7);
          z-index: 1050;
          display: none;
          overflow-y: auto;
          padding-top: 20px;
          padding-bottom: 20px;
        }

        .overlay-content {
          animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
          from {
            opacity: 0;
            transform: translateY(-20px);
          }

          to {
            opacity: 1;
            transform: translateY(0);
          }
        }

        .card {
          border-radius: 10px;
          overflow: hidden;
          box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
          transition: transform 0.3s ease;
          border: 1px solid rgba(0, 0, 0, 0.1);
          height: 100%;
        }

        .card:hover {
          transform: translateY(-5px);
        }

        .card-header {
          padding: 1rem;
        }

        .card-footer {
          border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .btn-warning {
          background-color: #FFA500;
          border-color: #FFA500;
          color: #000;
          font-weight: bold;
        }

        .btn-warning:hover {
          background-color: #e69500;
          border-color: #e69500;
          color: #000;
        }

        .text-muted {
          color: #6c757d !important;
        }

        .cards-container::-webkit-scrollbar {
          height: 8px;
        }

        .cards-container::-webkit-scrollbar-track {
          background: #f1f1f1;
          border-radius: 10px;
        }

        .cards-container::-webkit-scrollbar-thumb {
          background: #888;
          border-radius: 10px;
        }

        .cards-container::-webkit-scrollbar-thumb:hover {
          background: #555;
        }


        @media (max-width: 1200px) {
          .card-item {
            flex: 0 0 calc(50% - 10px);
            max-width: calc(50% - 10px);
          }
        }


        @media (max-width: 768px) {
          .card-item {
            flex: 0 0 100%;
            max-width: 100%;
            min-width: 100%;
          }

          .cards-container {
            gap: 15px;
          }
        }

        .card-footer .d-flex {
          display: flex;
          justify-content: space-between;
          width: 100%;
          align-items: center;
        }
      </style>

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

        // Ajouter le style CSS pour la modal
        const style = document.createElement('style');
        style.textContent = `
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
  `;
        document.head.appendChild(style);

        // Gestion de l'affichage du formulaire
        document.getElementById('btnPublierEpreuve').addEventListener('click', function() {
          document.getElementById('publierOverlay').style.display = 'block';
          document.body.style.overflow = 'hidden';
        });

        function closeForm() {
          document.getElementById('publierOverlay').style.display = 'none';
          document.body.style.overflow = '';
        }

        document.getElementById('closePublierForm').addEventListener('click', closeForm);
        document.getElementById('cancelPublierForm').addEventListener('click', closeForm);

        document.getElementById('publierOverlay').addEventListener('click', function(e) {
          if (e.target === this) {
            closeForm();
          }
        });

        // Empêcher la fermeture quand on clique dans le formulaire
        document.querySelector('.overlay-content').addEventListener('click', function(e) {
          e.stopPropagation();
        });

        // Le JS(JavaScript) pour gérer les messages
        function closeAlert(closeBtn) {
          const alert = closeBtn.parentElement;
          alert.classList.add('fade-out');
          setTimeout(() => {
            alert.remove();
          }, 300);
        }

        // Auto-fermeture des messages après 7 secondes
        document.addEventListener('DOMContentLoaded', function() {
          const alerts = document.querySelectorAll('.alert');
          alerts.forEach(alert => {
            setTimeout(() => {
              const closeBtn = alert.querySelector('.alert-close');
              if (closeBtn) {
                closeAlert(closeBtn);
              }
            }, 7000);
          });
        });
      </script>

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