<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../includes/db.php";

if (!isset($_SESSION['loggedin'])) {
  header("Location: ../includes/auth.php");
  exit;
}

$user_info = $_SESSION['user_data'];

// Récupérer les données pour les filtres
$annees_res = mysqli_query($conn, "SELECT DISTINCT annee FROM epreuve ORDER BY annee DESC");
$entites_res = mysqli_query($conn, "SELECT id_entite, nom FROM entite ORDER BY nom");
$matieres_res = mysqli_query($conn, "SELECT id_matiere, libelle FROM matiere ORDER BY libelle");
$formations_res = mysqli_query($conn, "SELECT id_formation, libelle FROM formation ORDER BY libelle");

// Fonction pour récupérer les épreuves avec filtres
function get_epreuves($conn, $filters = [])
{
  $where = "e.id_statut_validation = 2";

  if (!empty($filters['annee'])) {
    $annee = (int)$filters['annee'];
    $where .= " AND e.annee = $annee";
  }

  if (!empty($filters['entite'])) {
    $entite_id = (int)$filters['entite'];
    $where .= " AND e.id_entite = $entite_id";
  }

  if (!empty($filters['matiere'])) {
    $matiere_id = (int)$filters['matiere'];
    $where .= " AND e.id_matiere = $matiere_id";
  }

  if (!empty($filters['formation'])) {
    $formation_id = (int)$filters['formation'];
    $where .= " AND e.id_formation = $formation_id";
  }

  if (!empty($filters['search'])) {
    $search = mysqli_real_escape_string($conn, $filters['search']);
    $where .= " AND (m.libelle LIKE '%$search%' OR f.libelle LIKE '%$search%' OR e.description LIKE '%$search%' OR ent.nom LIKE '%$search%')";
  }

  $sql = "SELECT 
            e.id_epreuve, 
            e.fichier_epreuve,
            e.description,
            e.annee,
            e.date_publication,
            e.nombre_like,
            m.libelle AS matiere,
            n.libelle AS niveau,
            f.libelle AS formation,
            ent.nom AS entite,
            CASE
                WHEN u.id_utilisateur IS NOT NULL THEN u.nom
                WHEN mo.id_moderateur IS NOT NULL THEN ''
                WHEN a.id_administrateur IS NOT NULL THEN ''
                ELSE 'Anonyme'
            END AS auteur_nom,
            CASE
                WHEN u.id_utilisateur IS NOT NULL THEN u.prenom
                WHEN mo.id_moderateur IS NOT NULL THEN 'Modérateur'
                WHEN a.id_administrateur IS NOT NULL THEN 'Administrateur'
                ELSE ''
            END AS auteur_prenom,
            CASE
                WHEN u.id_utilisateur IS NOT NULL THEN COALESCE(u.profil, 'assets/images/user/avatar-2.jpg')
                WHEN mo.id_moderateur IS NOT NULL THEN 'assets/images/user/moderator_avatar.jpg'
                WHEN a.id_administrateur IS NOT NULL THEN 'assets/images/user/admin_avatar.jpg'
                ELSE 'assets/images/user/avatar-2.jpg'
            END AS auteur_profil,
            ge.date_action,
            (SELECT COUNT(*) FROM corrige WHERE id_epreuve = e.id_epreuve AND id_statut_validation = 2) AS has_corriges,
            (SELECT COUNT(*) FROM commentaire WHERE id_epreuve = e.id_epreuve) AS nombre_commentaires
        FROM epreuve e
        JOIN matiere m ON e.id_matiere = m.id_matiere
        JOIN niveau n ON e.id_niveau = n.id_niveau
        JOIN formation f ON e.id_formation = f.id_formation
        JOIN entite ent ON e.id_entite = ent.id_entite
        JOIN gestion_epreuve ge ON e.id_epreuve = ge.id_epreuve AND ge.id_action = 1
        LEFT JOIN utilisateur u ON ge.id_utilisateur = u.id_utilisateur
        LEFT JOIN moderateur mo ON ge.id_moderateur = mo.id_moderateur
        LEFT JOIN administrateur a ON ge.id_administrateur = a.id_administrateur
        WHERE $where
        ORDER BY e.date_publication DESC";

  return mysqli_query($conn, $sql);
}

// Gestion du like
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['like_epreuve'])) {
  $id_epreuve = (int)$_POST['id_epreuve'];
  $user_id = (int)($user_info['id'] ?? 0);
  $user_type = $user_info['role_libelle'] ?? '';

  // Vérifier si l'utilisateur a déjà liké
  $check_like_sql = "SELECT * FROM likes WHERE id_epreuve = $id_epreuve AND ";
  if ($user_type === 'admin') {
    $check_like_sql .= "id_administrateur = $user_id";
  } elseif ($user_type === 'moderateur') {
    $check_like_sql .= "id_moderateur = $user_id";
  } else {
    $check_like_sql .= "id_utilisateur = $user_id";
  }

  $check_like = mysqli_query($conn, $check_like_sql);

  if (mysqli_num_rows($check_like) > 0) {
    // Retirer le like
    $delete_like_sql = "DELETE FROM likes WHERE id_epreuve = $id_epreuve AND ";
    if ($user_type === 'admin') {
      $delete_like_sql .= "id_administrateur = $user_id";
    } elseif ($user_type === 'moderateur') {
      $delete_like_sql .= "id_moderateur = $user_id";
    } else {
      $delete_like_sql .= "id_utilisateur = $user_id";
    }
    mysqli_query($conn, $delete_like_sql);
    mysqli_query($conn, "UPDATE epreuve SET nombre_like = nombre_like - 1 WHERE id_epreuve = $id_epreuve");
  } else {
    // Ajouter le like
    $insert_like_sql = "INSERT INTO likes (id_epreuve, ";
    if ($user_type === 'admin') {
      $insert_like_sql .= "id_administrateur";
    } elseif ($user_type === 'moderateur') {
      $insert_like_sql .= "id_moderateur";
    } else {
      $insert_like_sql .= "id_utilisateur";
    }
    $insert_like_sql .= ") VALUES ($id_epreuve, $user_id)";

    mysqli_query($conn, $insert_like_sql);
    mysqli_query($conn, "UPDATE epreuve SET nombre_like = nombre_like + 1 WHERE id_epreuve = $id_epreuve");
  }

  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

// Gestion du filtre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
  $filters = [
    'annee' => $_POST['annee'] ?? '',
    'entite' => $_POST['entite'] ?? '',
    'matiere' => $_POST['matiere'] ?? '',
    'formation' => $_POST['formation'] ?? '',
    'search' => $_POST['search'] ?? ''
  ];

  $result = get_epreuves($conn, $filters);
  $epreuves = mysqli_fetch_all($result, MYSQLI_ASSOC);

  header('Content-Type: application/json');
  echo json_encode($epreuves);
  exit;
}

// Chargement initial
$result = get_epreuves($conn);
$epreuves = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Récupérer les likes et favoris de l'utilisateur
$user_likes = [];
$user_saves = [];
if (isset($_SESSION['loggedin'])) {
  $user_id = (int)($user_info['id_utilisateur'] ?? 0);
  $user_type = $user_info['role_libelle'] ?? '';

  // Récupérer les likes de l'utilisateur
  $user_likes = [];
  if (isset($_SESSION['loggedin'])) {
    $user_id = (int)($user_info['id'] ?? 0);
    $user_type = $user_info['role_libelle'] ?? '';

    // Récupérer les likes
    $user_likes_sql = "SELECT id_epreuve FROM likes WHERE ";
    if ($user_type === 'admin') {
      $user_likes_sql .= "id_administrateur = $user_id";
    } elseif ($user_type === 'moderateur') {
      $user_likes_sql .= "id_moderateur = $user_id";
    } else {
      $user_likes_sql .= "id_utilisateur = $user_id";
    }

    $user_likes_result = mysqli_query($conn, $user_likes_sql);
    while ($row = mysqli_fetch_assoc($user_likes_result)) {
      $user_likes[] = $row['id_epreuve'];
    }
  }

  // Récupérer les favoris de l'utilisateur
  $user_favorites = [];
  if (isset($_SESSION['loggedin'])) {
    $user_id = (int)($user_info['id'] ?? 0);
    $user_type = $user_info['role_libelle'] ?? '';

    $favorites_sql = "SELECT id_epreuve FROM sauvegarde WHERE ";
    if ($user_type === 'admin') {
      $favorites_sql .= "id_administrateur = $user_id";
    } elseif ($user_type === 'moderateur') {
      $favorites_sql .= "id_moderateur = $user_id";
    } else {
      $favorites_sql .= "id_utilisateur = $user_id";
    }

    $favorites_result = mysqli_query($conn, $favorites_sql);
    while ($row = mysqli_fetch_assoc($favorites_result)) {
      $user_favorites[] = $row['id_epreuve'];
    }
  }
}
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
  <link rel="icon" href="logo.png" type="image/x-icon">
  <title>Parcourir les épreuves | EASYTESTS</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="description" content="Parcourir les épreuves disponibles sur Easytests" />

  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />

  <style>
    :root {
      --orange: #f5a425;
      --orange-dark: #e08c0c;
      --orange-light: #f8b348;
    }

    .search-container {
      background: white;
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    }

    .search-input {
      border: 1px solid #e0e0e0;
      border-radius: 6px;
      padding: 8px 15px;
      width: 100%;
    }

    .search-btn {
      background: var(--orange);
      border-color: var(--orange);
      border-radius: 6px;
      color: white;
      padding: 8px 15px;
      border: none;
      cursor: pointer;
    }

    .search-btn:hover {
      background: var(--orange-dark);
    }

    .filter-group {
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .filter-select {
      border-radius: 6px;
      border: 1px solid #e0e0e0;
      padding: 8px 15px;
      min-width: 150px;
      appearance: none;
      background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
      background-repeat: no-repeat;
      background-position: right 10px center;
      background-size: 1em;
    }

    label {
      font-weight: 500;
      white-space: nowrap;
    }

    .flexo {
      display: flex;
      align-items: center;
      gap: 15px;
      flex-wrap: wrap;
    }

    .card-epreuve {
      border-radius: 8px;
      border: 1px solid #e0e0e0;
      transition: all 0.2s ease;
      margin-bottom: 20px;
      height: 100%;
    }

    .card-epreuve:hover {
      box-shadow: 0 5px 15px rgba(245, 164, 37, 0.15);
    }

    .card-header-epreuve {
      background: var(--orange);
      color: white;
      border-radius: 8px 8px 0 0;
      padding: 12px 15px;
    }

    .badge-epreuve {
      background-color: rgba(255, 255, 255, 0.2);
      color: white;
      padding: 4px 8px;
      border-radius: 4px;
      font-size: 12px;
    }

    .pdf-icon {
      color: #e74c3c;
      font-size: 24px;
    }

    .btn-view {
      color: black !important;
      background: var(--orange) !important;
      border: none !important;
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 14px;
      cursor: pointer;
    }

    .btn-view:hover {
      background: var(--orange-dark) !important;
    }

    .btn-download {
      color: black;
      background: #3a7bd5;
      border: none;
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 14px;
    }

    .btn-download:hover {
      background: #2c6bc7;
    }

    .like-btn {
      background: none;
      border: none;
      cursor: pointer;
      color: #64748b;
      transition: all 0.2s;
    }

    .like-btn.liked,
    .like-btn:hover {
      color: var(--orange);
    }

    .like-count {
      font-weight: 600;
      margin-left: 5px;
    }

    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
      margin-right: 10px;
    }

    .user-info {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
    }

    .user-names {
      font-size: 14px;
      font-weight: 500;
    }

    .compact-grid .col-md-6 {
      padding: 0 10px;
    }

    .action-buttons {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 15px;
      padding-top: 15px;
      border-top: 1px solid #eee;
    }

    .like-section {
      display: flex;
      align-items: center;
    }

    .file-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }

    .action-buttons-container {
      display: flex;
      justify-content: space-between;
      width: 100%;
      margin-top: 15px;
      padding-top: 15px;
      border-top: 1px solid #eee;
    }

    .favorite-btn {
      background: none;
      border: none;
      color: #64748b;
      cursor: pointer;
      padding: 5px 10px;
      border-radius: 4px;
      transition: all 0.2s;
    }

    .favorite-btn:hover,
    .favorite-btn.favorited {
      color: var(--orange);
      background-color: rgba(245, 164, 37, 0.1);
    }

    .comment-toggle {
      background: none;
      border: none;
      color: #64748b;
      cursor: pointer;
      padding: 5px 10px;
      border-radius: 4px;
      transition: all 0.2s;
    }

    .comment-toggle:hover {
      color: #3a7bd5;
      background-color: rgba(58, 123, 213, 0.1);
    }

    .comment-section {
      width: 100%;
      margin-top: 10px;
      padding: 15px;
      background: #f9f9f9;
      border-radius: 8px;
      border: 1px solid #eee;
      display: none;
    }

    .comment-input-container {
      display: flex;
      margin-bottom: 15px;
      align-items: center;
    }

    .comment-input-container img {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      margin-right: 10px;
    }

    .comment-input {
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .comment-input textarea {
      border: 1px solid #ddd;
      border-radius: 20px;
      padding: 10px 15px;
      resize: none;
      height: 40px;
      transition: height 0.2s;
      margin-bottom: 10px;
    }

    .comment-input textarea:focus {
      height: 80px;
      outline: none;
      border-color: var(--orange);
    }

    .comment-submit {
      align-self: flex-end;
      background: var(--orange);
      color: black;
      border: none;
      border-radius: 20px;
      padding: 5px 15px;
      cursor: pointer;
    }

    .comment-list {
      max-height: 300px;
      overflow-y: auto;
    }

    .comment-item {
      display: flex;
      padding: 10px;
      margin-bottom: 10px;
      border-bottom: 1px solid #eee;
    }

    .comment-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
      margin-right: 10px;
    }

    .comment-content {
      flex: 1;
    }

    .comment-author {
      font-weight: bold;
      margin-bottom: 5px;
    }

    .comment-date {
      font-size: 12px;
      color: #888;
      margin-top: 5px;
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
      background-color: var(--orange);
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

    @media (max-width: 768px) {
      .file-actions {
        flex-direction: column;
        gap: 5px;
      }

      .file-actions a,
      .file-actions button {
        width: 100%;
        text-align: center;
      }

      .action-buttons-container {
        flex-direction: column;
        gap: 10px;
      }

      .flexo {
        gap: 10px;
      }

      .filter-group {
        width: 100%;
      }

      .filter-select {
        width: 100%;
      }
    }
  </style>
</head>

<body>
  <?php require_once "../includes/navbar.php" ?>
  <?php require_once "../includes/header.php" ?>

  <div class="pc-container">
    <div class="pc-content">
      <!-- Barre de recherche et filtres -->
      <div class="search-container">
        <form id="filterForm" method="post" action="">
          <div class="row align-items-center">
            <div class="col-md-4 mb-2 mb-md-0">
              <div class="input-group">
                <input type="text" name="search" id="searchInput" class="form-control search-input" placeholder="Rechercher...">
                <button type="submit" class="search-btn">
                  <i class="fas fa-search"></i>
                </button>
              </div>
            </div>

            <div class="col-md-8">
              <div class="flexo">
                <div class="filter-group">
                  <label>Année:</label>
                  <select name="annee" id="annee" class="filter-select">
                    <option value="">Toutes années</option>
                    <?php while ($row = mysqli_fetch_assoc($annees_res)): ?>
                      <option value="<?= $row['annee'] ?>"><?= $row['annee'] ?></option>
                    <?php endwhile; ?>
                  </select>
                </div>

                <div class="filter-group">
                  <label>Matière:</label>
                  <select name="matiere" id="matiere" class="filter-select">
                    <option value="">Toutes matières</option>
                    <?php while ($row = mysqli_fetch_assoc($matieres_res)): ?>
                      <option value="<?= $row['id_matiere'] ?>"><?= htmlspecialchars($row['libelle']) ?></option>
                    <?php endwhile; ?>
                  </select>
                </div>

                <div class="filter-group">
                  <label>Formation:</label>
                  <select name="formation" id="formation" class="filter-select">
                    <option value="">Toutes formations</option>
                    <?php while ($row = mysqli_fetch_assoc($formations_res)): ?>
                      <option value="<?= $row['id_formation'] ?>"><?= htmlspecialchars($row['libelle']) ?></option>
                    <?php endwhile; ?>
                  </select>
                </div>

                <div class="filter-group">
                  <label>Entité:</label>
                  <select name="entite" id="entite" class="filter-select">
                    <option value="">Toutes entités</option>
                    <?php while ($row = mysqli_fetch_assoc($entites_res)): ?>
                      <option value="<?= $row['id_entite'] ?>"><?= htmlspecialchars($row['nom']) ?></option>
                    <?php endwhile; ?>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>

      <!-- Liste des épreuves -->
      <div class="row compact-grid" id="epreuvesContainer">
        <?php if (count($epreuves) > 0): ?>
          <?php foreach ($epreuves as $epreuve): ?>
            <div class="col-md-6 col-lg-4">
              <div class="card card-epreuve">
                <div class="card-header card-header-epreuve">
                  <div class="d-flex justify-content-between align-items-center">
                    <span><?= htmlspecialchars($epreuve['matiere']) ?></span>
                    <span class="badge badge-epreuve"><?= htmlspecialchars($epreuve['niveau']) ?></span>
                  </div>
                </div>
                <div class="card-body">
                  <!-- Info auteur de l'épreuve-->
                  <div class="user-info">
                    <img src="<?= htmlspecialchars($epreuve['auteur_profil']) ?>" class="user-avatar" alt="Profil">
                    <div class="user-names">
                      <?= htmlspecialchars($epreuve['auteur_prenom']) ?> <?= htmlspecialchars($epreuve['auteur_nom']) ?>
                      <div class="small text-muted">Publié le <?= date('d/m/Y', strtotime($epreuve['date_action'])) ?></div>
                    </div>
                  </div>

                  <div class="text-center mb-2">
                    <i class="fas fa-file-pdf pdf-icon"></i>
                  </div>
                  <h5 class="text-center mb-1"><?= htmlspecialchars($epreuve['formation']) ?></h5>
                  <p class="text-muted small text-center mb-2">
                    <?= htmlspecialchars($epreuve['entite']) ?> • <?= htmlspecialchars($epreuve['annee']) ?>
                  </p>

                  <?php if (!empty($epreuve['description'])): ?>
                    <p class="small mb-3"><?= htmlspecialchars($epreuve['description']) ?></p>
                  <?php endif; ?>

                  <!-- Actions (Like, Consulter, Télécharger) -->
                  <div class="action-buttons">
                    <div class="like-section">
                      <?php if (isset($_SESSION['loggedin'])): ?>
                        <form method="POST" action="">
                          <input type="hidden" name="like_epreuve" value="1">
                          <input type="hidden" name="id_epreuve" value="<?= $epreuve['id_epreuve'] ?>">
                          <button type="submit" class="like-btn <?= in_array($epreuve['id_epreuve'], $user_likes) ? 'liked' : '' ?>" title="J'aime">
                            <i class="fas fa-thumbs-up"></i>
                            <span class="like-count"><?= $epreuve['nombre_like'] ?></span>
                          </button>
                        </form>
                      <?php else: ?>
                        <span class="like-btn" title="Connectez-vous pour aimer">
                          <i class="fas fa-thumbs-up"></i>
                          <span class="like-count"><?= $epreuve['nombre_like'] ?></span>
                        </span>
                      <?php endif; ?>
                    </div>

                    <div class="file-actions">
                      <button class="btn btn-view consult-btn"
                        data-id="<?= $epreuve['id_epreuve'] ?>"
                        data-title="<?= htmlspecialchars($epreuve['matiere'] . ' - ' . $epreuve['formation'] . ' (' . $epreuve['annee'] . ')') ?>"
                        data-url="../uploads/epreuves/<?= basename(htmlspecialchars($epreuve['fichier_epreuve'])) ?>">
                        <i class="fas fa-eye"></i> Consulter
                      </button>

                      <a href="download_epreuve.php?id=<?= $epreuve['id_epreuve'] ?>" class="btn btn-download">
                        <i class="fas fa-download"></i> Télécharger
                      </a>

                      <a href="parcourir_corriges.php?epreuve_id=<?= $epreuve['id_epreuve'] ?>"
                        class="btn btn-view <?= !$epreuve['has_corriges'] ? 'disabled' : '' ?>"
                        style="background-color: #28a745 !important; <?= !$epreuve['has_corriges'] ? 'opacity: 0.5; cursor: not-allowed;' : '' ?>">
                        <i class="fas fa-file-alt"></i> Voir corrigé
                      </a>
                    </div>
                  </div>

                  <!-- Actions Favoris/Commenter -->
                  <div class="action-buttons-container">
                    <button class="favorite-btn <?= in_array($epreuve['id_epreuve'], $user_favorites) ? 'favorited' : '' ?>"
                      data-id="<?= $epreuve['id_epreuve'] ?>">
                      <i class="<?= in_array($epreuve['id_epreuve'], $user_favorites) ? 'fas' : 'far' ?> fa-star"></i>
                      <span><?= in_array($epreuve['id_epreuve'], $user_favorites) ? 'Favori' : 'Favoris' ?></span>
                    </button>

                    <button class="comment-toggle" data-id="<?= $epreuve['id_epreuve'] ?>">
                      <i class="far fa-comment"></i>
                      <span>Commentaires (<?= $epreuve['nombre_commentaires'] ?>)</span>
                    </button>
                  </div>

                  <!-- Section Commentaires -->
                  <div class="comment-section" id="comments-<?= $epreuve['id_epreuve'] ?>">
                    <?php if (isset($_SESSION['loggedin'])): ?>
                      <div class="comment-input-container">
                        <div class="comment-input">
                          <textarea placeholder="Ajouter un commentaire..." rows="1"></textarea>
                          <button class="comment-submit" data-id="<?= $epreuve['id_epreuve'] ?>">Envoyer</button>
                        </div>
                      </div>
                    <?php endif; ?>

                    <div class="comment-list" id="comment-list-<?= $epreuve['id_epreuve'] ?>">
                      <!-- Les Commentaires serons chargés dynamiquement ici -->
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-12">
            <div class="text-center py-4">
              <i class="fas fa-file-alt fa-3x mb-3" style="color: #95a5a6;"></i>
              <h4>Aucune épreuve disponible</h4>
              <p class="text-muted">Revenez plus tard</p>
            </div>
          </div>
        <?php endif; ?>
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

  <script src="assets/js/plugins/simplebar.min.js"></script>
  <script src="assets/js/plugins/popper.min.js"></script>
  <script src="assets/js/icon/custom-icon.js"></script>
  <script src="assets/js/plugins/feather.min.js"></script>
  <script src="assets/js/component.js"></script>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/script.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <script>
    // Gestion du modal de consultation
    const modalOverlay = document.getElementById('modalOverlay');
    const modalIframe = document.getElementById('modalIframe');
    const modalTitle = document.getElementById('modalTitle');
    const modalClose = document.getElementById('modalClose');
    // Variables PHP vers JS
    const userLikes = <?= json_encode($user_likes) ?>;
    const userFavorites = <?= json_encode($user_favorites) ?>;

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
    $(document).on('click', '.consult-btn', function() {
      const title = $(this).data('title');
      const url = $(this).data('url');
      openModal(title, url);
    });

    // Gestion du filtre (AJAX)
    $(document).ready(function() {
      $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        fetchEpreuves();
      });

      $('.filter-select').change(function() {
        fetchEpreuves();
      });

      // Recherche avec délai
      let searchTimer;
      $('#searchInput').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
          fetchEpreuves();
        }, 500);
      });

      function fetchEpreuves() {
        const formData = $('#filterForm').serialize() + '&filter=1';

        $.ajax({
          url: '',
          type: 'POST',
          data: formData,
          dataType: 'json',
          beforeSend: function() {
            $('#epreuvesContainer').html('<div class="col-12 text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>');
          },
          success: function(data) {
            if (data.length > 0) {
              renderEpreuves(data);
            } else {
              $('#epreuvesContainer').html(`
                            <div class="col-12">
                                <div class="text-center py-4">
                                    <i class="fas fa-file-alt fa-3x mb-3" style="color: #95a5a6;"></i>
                                    <h4>Aucune épreuve trouvée</h4>
                                    <p class="text-muted">Aucun résultat pour ces critères de recherche</p>
                                </div>
                            </div>
                        `);
            }
          },
          error: function() {
            $('#epreuvesContainer').html('<div class="col-12 text-center py-4 text-danger">Erreur lors du chargement</div>');
          }
        });
      }

      function renderEpreuves(epreuves) {
        let html = '';

        epreuves.forEach(epreuve => {
          html += `
                <div class="col-md-6 col-lg-4">
                    <div class="card card-epreuve">
                        <div class="card-header card-header-epreuve">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>${escapeHtml(epreuve.matiere)}</span>
                                <span class="badge badge-epreuve">${escapeHtml(epreuve.niveau)}</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="user-info">
                                <img src="${escapeHtml(epreuve.auteur_profil)}" class="user-avatar" alt="Profil">
                                <div class="user-names">
                                    ${escapeHtml(epreuve.auteur_prenom)} ${escapeHtml(epreuve.auteur_nom)}
                                    <div class="small text-muted">Publié le ${formatDate(epreuve.date_action)}</div>
                                </div>
                            </div>

                            <div class="text-center mb-2">
                                <i class="fas fa-file-pdf pdf-icon"></i>
                            </div>
                            <h5 class="text-center mb-1">${escapeHtml(epreuve.formation)}</h5>
                            <p class="text-muted small text-center mb-2">
                                ${escapeHtml(epreuve.entite)} • ${escapeHtml(epreuve.annee)}
                            </p>

                            ${epreuve.description ? `<p class="small mb-3">${escapeHtml(epreuve.description)}</p>` : ''}

                            <div class="action-buttons">
                                <div class="like-section">
                                    <?php if (isset($_SESSION['loggedin'])): ?>
                                        <form method="POST" action="">
                                            <input type="hidden" name="like_epreuve" value="1">
                                            <input type="hidden" name="id_epreuve" value="${epreuve.id_epreuve}">
                                            <button type="submit" class="like-btn ${userLikes.includes(epreuve.id_epreuve) ? 'liked' : ''}" title="J'aime">
                                                <i class="fas fa-thumbs-up"></i>
                                                <span class="like-count">${epreuve.nombre_like}</span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="like-btn" title="Connectez-vous pour aimer">
                                            <i class="fas fa-thumbs-up"></i>
                                            <span class="like-count">${epreuve.nombre_like}</span>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="file-actions">
                                    <button class="btn btn-view consult-btn" 
                                            data-id="${epreuve.id_epreuve}"
                                            data-title="${escapeHtml(epreuve.matiere + ' - ' + epreuve.formation + ' (' + epreuve.annee + ')')}"
                                            data-url="../uploads/epreuves/${escapeHtml(basename(epreuve.fichier_epreuve))}">
                                        <i class="fas fa-eye"></i> Consulter
                                    </button>
                                    <a href="download_epreuve.php?id=${epreuve.id_epreuve}" class="btn btn-download">
                                        <i class="fas fa-download"></i> Télécharger
                                    </a>
                                    <a href="parcourir_corriges.php?epreuve_id=${epreuve.id_epreuve}"
                                        class="btn btn-view ${!epreuve.has_corriges ? 'disabled' : ''}"
                                        style="background-color: #28a745 !important; ${!epreuve.has_corriges ? 'opacity: 0.5; cursor: not-allowed;' : ''}">
                                        <i class="fas fa-file-alt"></i> Voir corrigé
                                    </a>
                                </div>
                            </div>

                            <div class="action-buttons-container">
                                <button class="favorite-btn ${userSaves.includes(epreuve.id_epreuve) ? 'favorited' : ''}"
                                        data-id="${epreuve.id_epreuve}">
                                    <i class="${userSaves.includes(epreuve.id_epreuve) ? 'fas' : 'far'} fa-star"></i>
                                    <span>${userSaves.includes(epreuve.id_epreuve) ? 'Favori' : 'Favoris'}</span>
                                </button>

                                <button class="comment-toggle" data-id="${epreuve.id_epreuve}">
                                    <i class="far fa-comment"></i>
                                    <span>Commenter</span>
                                </button>
                            </div>

                            <div class="comment-section" id="comments-${epreuve.id_epreuve}" style="display: none;">
                                <?php if (isset($_SESSION['loggedin'])): ?>
                                    <div class="comment-input-container">
                                        <img src="<?= $_SESSION['user_data']['profil'] ?? 'assets/images/user/avatar-2.jpg' ?>" alt="Profil">
                                        <div class="comment-input">
                                            <textarea placeholder="Ajouter un commentaire..." rows="1"></textarea>
                                            <button class="comment-submit" data-id="${epreuve.id_epreuve}">Envoyer</button>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="comment-list" id="comment-list-${epreuve.id_epreuve}">
                                    <!-- Commentaires chargés dynamiquement -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>`;
        });

        $('#epreuvesContainer').html(html);
      }

      function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
      }

      function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('fr-FR');
      }

      function basename(path) {
        return path.split('/').pop().split('\\').pop();
      }

      // Variables PHP vers JS
      const userLikes = <?= json_encode($user_likes) ?>;
      const userSaves = <?= json_encode($user_saves) ?>;

      // Gestion des commentaires
      $(document).on('click', '.comment-toggle', function() {
        const id = $(this).data('id');
        const $section = $(`#comments-${id}`);
        $section.slideToggle();
        if ($section.is(':visible')) {
          loadComments(id);
        }
      });

      $(document).on('click', '.comment-submit', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const epreuveId = $btn.data('id');
        const $textarea = $btn.siblings('textarea');
        const comment = $textarea.val().trim();

        if (comment.length < 2) return;

        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
          url: 'actions/comment_action.php',
          type: 'POST',
          data: {
            action: 'add_comment',
            epreuve_id: epreuveId,
            comment: comment
          },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              $textarea.val('');
              addNewComment(epreuveId, response.comment, response.auteur);
            }
          },
          error: function() {
            console.error('Erreur lors de l\'envoi du commentaire');
          },
          complete: function() {
            $btn.prop('disabled', false).html('Envoyer');
          }
        });
      });

      function loadComments(id) {
        const $container = $(`#comment-list-${id}`);
        $container.html('<div class="text-center py-2"><i class="fas fa-spinner fa-spin"></i></div>');

        $.ajax({
          url: 'actions/comment_action.php',
          type: 'POST',
          data: {
            action: 'get_comments',
            epreuve_id: id
          },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              if (response.comments && response.comments.length > 0) {
                let html = '';
                response.comments.forEach(comment => {
                  html += buildCommentHtml(comment);
                });
                $container.html(html);
              } else {
                $container.html('<div class="no-comments">Aucun commentaire</div>');
              }
            }
          },
          error: function() {
            $container.html('<div class="no-comments">Erreur de chargement</div>');
          }
        });
      }

      function addNewComment(epreuveId, comment, auteur) {
        const $list = $(`#comment-list-${epreuveId}`);

        if ($list.find('.no-comments').length) {
          $list.empty();
        }

        // Ajoute le nouveau commentaire
        const commentHtml = buildCommentHtml(comment);
        $list.prepend(commentHtml);

        // Met à jour le compteur
        const $commentBtn = $(`.comment-toggle[data-id="${epreuveId}"] .comment-count-badge`);
        const currentCount = parseInt($commentBtn.text()) || 0;
        $commentBtn.text(currentCount + 1);

        $(`#comments-${epreuveId}`).show();
        $list.find('.comment-item:first').hide().fadeIn(500);
      }

      // On peut aussi procéder de cette manière pour ajouter un nouveau commentaire
      // function addNewComment(epreuveId, comment, auteur) {
      //   const $list = $(`#comment-list-${epreuveId}`);

      //   if ($list.find('.no-comments').length) {
      //     $list.empty();
      //   }

      //   const commentHtml = `
      //   <div class="comment-item">
      //       <img src="${auteur.avatar || 'assets/images/user/avatar-2.jpg'}" alt="Avatar" class="comment-avatar">
      //       <div class="comment-content">
      //           <div class="comment-author">
      //               ${auteur.nom || 'Utilisateur'}
      //               <span class="badge badge-secondary">${auteur.role || 'Utilisateur'}</span>
      //           </div>
      //           <div class="comment-text">${comment.contenu || ''}</div>
      //           <div class="comment-date">
      //               ${new Date(comment.date_commentaire).toLocaleDateString('fr-FR')} à 
      //               ${new Date(comment.date_commentaire).getHours()}h${new Date(comment.date_commentaire).getMinutes().toString().padStart(2, '0')}
      //           </div>
      //       </div>
      //   </div>`;

      //   $list.prepend(commentHtml);
      //   $(`#comments-${epreuveId}`).show();
      //   $list.find('.comment-item:first').hide().fadeIn(500);
      // }

      function buildCommentHtml(comment) {
        const date = new Date(comment.date_commentaire);
        const displayName = comment.nom_complet || 'Utilisateur';
        const role = comment.role || 'Utilisateur';
        const avatar = comment.avatar || 'assets/images/user/avatar-2.jpg';

        return `
        <div class="comment-item">
            <img src="${avatar}" alt="Avatar" class="comment-avatar">
            <div class="comment-content">
                <div class="comment-author">
                    ${displayName}
                    <span class="badge badge-secondary">${role}</span>
                </div>
                <div class="comment-text">${comment.contenu || ''}</div>
                <div class="comment-date">
                    ${date.toLocaleDateString('fr-FR')} à ${date.getHours()}h${date.getMinutes().toString().padStart(2, '0')}
                </div>
            </div>
        </div>`;
      }

      // Gestion des favoris
      $(document).on('click', '.favorite-btn', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const epreuveId = $btn.data('id');
        const isFavorite = $btn.hasClass('favorited');

        $btn.prop('disabled', true);

        $.ajax({
          url: 'actions/favorite_action.php',
          type: 'POST',
          data: {
            action: isFavorite ? 'remove' : 'add',
            epreuve_id: epreuveId
          },
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              $btn.toggleClass('favorited');
              $btn.find('i').toggleClass('fas far');
              $btn.find('span').text(response.is_favorite ? 'Favori' : 'Favoris');

              // Mettre à jour le tableau userFavorites
              const index = userFavorites.indexOf(epreuveId);
              if (response.is_favorite && index === -1) {
                userFavorites.push(epreuveId);
              } else if (!response.is_favorite && index !== -1) {
                userFavorites.splice(index, 1);
              }
            }
          },
          error: function() {
            console.error('Erreur lors de la mise à jour des favoris');
          },
          complete: function() {
            $btn.prop('disabled', false);
          }
        });
      });
    });
  </script>
</body>

</html>