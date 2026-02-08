<?php
session_start();

if (!isset($_SESSION['loggedin'])) {
  header("Location: ../login.php");
  exit;
}

require_once '../includes/db.php';
$user_info = $_SESSION['user_data'];

// Traitement des types d'entités
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
  require_once '../includes/functions.php';

  if ($_POST['action_type'] === 'ajouter' && isset($_POST['libelle'])) {
    $libelle = sanitize_input($_POST['libelle']);

    $check = $conn->prepare("SELECT id_type_entite FROM type_entite WHERE libelle = ?");
    $check->bind_param("s", $libelle);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
      $_SESSION['error'] = "Ce type existe déjà";
    } else {
      $stmt = $conn->prepare("INSERT INTO type_entite (libelle, id_administrateur) VALUES (?, ?)");
      $stmt->bind_param("si", $libelle, $user_info['id']);

      if ($stmt->execute()) {
        $_SESSION['success'] = "Type ajouté avec succès";
      } else {
        $_SESSION['error'] = "Erreur lors de l'ajout";
      }
    }
  } elseif ($_POST['action_type'] === 'modifier' && isset($_POST['id_type'], $_POST['libelle'])) {
    $id = (int)$_POST['id_type'];
    $libelle = sanitize_input($_POST['libelle']);

    $check = $conn->prepare("SELECT id_type_entite FROM type_entite WHERE libelle = ? AND id_type_entite != ?");
    $check->bind_param("si", $libelle, $id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
      $_SESSION['error'] = "Ce nom de type est déjà utilisé";
    } else {
      $stmt = $conn->prepare("UPDATE type_entite SET libelle = ? WHERE id_type_entite = ?");
      $stmt->bind_param("si", $libelle, $id);

      if ($stmt->execute()) {
        $_SESSION['success'] = "Type modifié avec succès";
      } else {
        $_SESSION['error'] = "Erreur lors de la modification";
      }
    }
  }

  header("Location: gerer_type_et_entite.php");
  exit;
}

// Suppression d'un type
if (isset($_GET['delete_type'])) {
  $id = (int)$_GET['delete_type'];

  // Vérifier toutes les entités qui sont associées à ce type
  $check = $conn->prepare("SELECT id_entite FROM entite WHERE id_type_entite = ? LIMIT 1");
  $check->bind_param("i", $id);
  $check->execute();

  if ($check->get_result()->num_rows > 0) {
    $_SESSION['error'] = "Impossible de supprimer : des entités utilisent ce type";
  } else {
    $stmt = $conn->prepare("DELETE FROM type_entite WHERE id_type_entite = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
      $_SESSION['success'] = "Type supprimé avec succès";
    } else {
      $_SESSION['error'] = "Erreur lors de la suppression";
    }
  }

  header("Location: gerer_type_et_entite.php");
  exit;
}

// Traitement des entités
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_entite'])) {
  require_once '../includes/functions.php';

  if ($_POST['action_entite'] === 'ajouter' && isset($_POST['nom'], $_POST['email'], $_POST['id_type_entite'])) {
    $nom = sanitize_input($_POST['nom']);
    $email = sanitize_input($_POST['email']);
    $adresse = sanitize_input($_POST['adresse'] ?? '');
    $id_type = (int)$_POST['id_type_entite'];

    $check = $conn->prepare("SELECT id_entite FROM entite WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
      $_SESSION['error'] = "Une entité avec cet email existe déjà";
    } else {
      $stmt = $conn->prepare("INSERT INTO entite (id_type_entite, nom, email, adresse, id_administrateur) VALUES (?, ?, ?, ?, ?)");
      $stmt->bind_param("isssi", $id_type, $nom, $email, $adresse, $user_info['id']);

      if ($stmt->execute()) {
        $_SESSION['success'] = "Entité ajoutée avec succès";
      } else {
        $_SESSION['error'] = "Erreur lors de l'ajout";
      }
    }
  } elseif ($_POST['action_entite'] === 'modifier' && isset($_POST['id_entite'], $_POST['nom'], $_POST['email'], $_POST['id_type_entite'])) {
    $id = (int)$_POST['id_entite'];
    $nom = sanitize_input($_POST['nom']);
    $email = sanitize_input($_POST['email']);
    $adresse = sanitize_input($_POST['adresse'] ?? '');
    $id_type = (int)$_POST['id_type_entite'];

    $check = $conn->prepare("SELECT id_entite FROM entite WHERE email = ? AND id_entite != ?");
    $check->bind_param("si", $email, $id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
      $_SESSION['error'] = "Une autre entité utilise déjà cet email";
    } else {
      $stmt = $conn->prepare("UPDATE entite SET nom = ?, email = ?, adresse = ?, id_type_entite = ? WHERE id_entite = ?");
      $stmt->bind_param("sssii", $nom, $email, $adresse, $id_type, $id);

      if ($stmt->execute()) {
        $_SESSION['success'] = "Entité modifiée avec succès";
      } else {
        $_SESSION['error'] = "Erreur lors de la modification";
      }
    }
  }

  header("Location: gerer_type_et_entite.php");
  exit;
}

// Suppression d'une entité
if (isset($_GET['delete_entite'])) {
  $id = (int)$_GET['delete_entite'];

  $stmt = $conn->prepare("DELETE FROM entite WHERE id_entite = ?");
  $stmt->bind_param("i", $id);

  if ($stmt->execute()) {
    $_SESSION['success'] = "Entité supprimée avec succès";
  } else {
    $_SESSION['error'] = "Erreur lors de la suppression";
  }

  header("Location: gerer_type_et_entite.php");
  exit;
}

// Récupération des données
$types = $conn->query("SELECT * FROM type_entite ORDER BY libelle ASC")->fetch_all(MYSQLI_ASSOC);
$entites = $conn->query("
    SELECT e.*, t.libelle as type_libelle 
    FROM entite e
    JOIN type_entite t ON e.id_type_entite = t.id_type_entite
    ORDER BY e.nom ASC
")->fetch_all(MYSQLI_ASSOC);

// Voir les entités liées (AJAX)
if (isset($_GET['voir_entites']) && is_numeric($_GET['voir_entites'])) {
  $id_type = (int)$_GET['voir_entites'];
  $stmt = $conn->prepare("
        SELECT e.nom, e.email, e.adresse, e.date_creation, t.libelle 
        FROM entite e 
        JOIN type_entite t ON e.id_type_entite = t.id_type_entite 
        WHERE e.id_type_entite = ?
    ");
  $stmt->bind_param("i", $id_type);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    echo '<div class="table-responsive">';
    echo '<h4>Entités de type: ' . htmlspecialchars($types[array_search($id_type, array_column($types, 'id_type_entite'))]['libelle']) . '</h4> <br>';
    echo '<table class="table table-bordered table-hover"><thead><tr>
                <th>Nom</th><th>Email</th><th>Adresse</th><th>Date création</th>
              </tr></thead><tbody>';

    while ($row = $result->fetch_assoc()) {
      echo '<tr>
                    <td>' . htmlspecialchars($row['nom']) . '</td>
                    <td>' . htmlspecialchars($row['email']) . '</td>
                    <td>' . htmlspecialchars($row['adresse']) . '</td>
                    <td>' . htmlspecialchars($row['date_creation']) . '</td>
                  </tr>';
    }

    echo '</tbody></table></div>';
  } else {
    echo '<div class="alert alert-info">Aucune entité trouvée pour ce type</div>';
  }
  exit;
}
?>
<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
  <link rel="icon" href="logo.png" type="image/x-icon">
  <title>Gestion Types & Entités | EASYTESTS</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    body {
      background-color: #F8F5F1;
      color: #333;
    }

    .pc-container {
      box-shadow: 0 0 40px rgba(0, 0, 0, 0.08);
      border-radius: 10px;
    }

    .tab-container {
      margin-bottom: 20px;
    }

    .tab-buttons {
      display: flex;
      border-bottom: 2px solid #dee2e6;
    }

    .tab-btn {
      padding: 12px 24px;
      background: none;
      border: none;
      cursor: pointer;
      font-weight: 600;
      border-bottom: 3px solid transparent;
      transition: all 0.3s;
      color: #6c757d;
    }

    .tab-btn.active {
      border-bottom-color: #4e73df;
      color: #4e73df;
    }

    .tab-content {
      display: none;
      padding: 20px 0;
    }

    .tab-content.active {
      display: block;
    }

    .search-container {
      display: flex;
      margin-bottom: 20px;
    }

    .search-input {
      flex: 1;
      padding: 10px 15px;
      border: 1px solid #d1d3e2;
      border-radius: 4px 0 0 4px;
    }

    .search-btn {
      padding: 10px 15px;
      background-color: #4e73df;
      color: white;
      border: none;
      border-radius: 0 4px 4px 0;
    }

    .table-responsive {
      overflow-x: auto;
    }

    .table {
      width: 100%;
      border-collapse: collapse;
    }

    .table th {
      background-color: rgba(219, 143, 2, 0.8);
      color: white;
      text-align: left;
    }

    .table th,
    .table td {
      padding: 12px 15px;
      border: 1px solid #dee2e6;
    }

    .table-striped tbody tr:nth-child(odd) {
      background-color: rgba(0, 0, 0, 0.02);
    }

    .btn {
      padding: 8px 12px;
      border-radius: 4px;
      font-weight: 500;
      transition: all 0.2s;
    }

    .btn-sm {
      padding: 5px 10px;
      font-size: 0.875rem;
    }

    .btn-primary {
      background-color: #4e73df;
      color: white;
    }

    .btn-warning {
      background-color: #f6c23e;
      color: #212529;
    }

    .btn-danger {
      background-color: #e74a3b;
      color: white;
    }

    .btn-info {
      background-color: #36b9cc;
      color: white;
    }

    .btn-success {
      background-color: #1cc88a;
      color: white;
    }

    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.5);
      z-index: 1050;
      justify-content: center;
      align-items: center;
    }

    .modal-content {
      background: white;
      border-radius: 8px;
      width: 90%;
      max-width: 800px;
      max-height: 80vh;
      overflow: auto;
    }

    .modal-header {
      padding: 15px 20px;
      border-bottom: 1px solid #dee2e6;
      display: flex;
      justify-content: space-between;
    }

    .modal-body {
      padding: 20px;
    }

    .modal-footer {
      padding: 15px 20px;
      border-top: 1px solid #dee2e6;
      text-align: right;
    }

    .form-group {
      margin-bottom: 15px;
    }

    .form-label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
    }

    .form-control {
      width: 100%;
      padding: 8px;
      border: 1px solid #d1d3e2;
      border-radius: 4px;
    }

    .form-select {
      width: 100%;
      padding: 8px;
      border: 1px solid #d1d3e2;
      border-radius: 4px;
    }

    .alert {
      padding: 10px 15px;
      border-radius: 4px;
      margin-bottom: 15px;
    }

    .alert-success {
      background-color: #d4edda;
      color: #155724;
    }

    .alert-danger {
      background-color: #f8d7da;
      color: #721c24;
    }

    .alert-info {
      background-color: #d1ecf1;
      color: #0c5460;
    }

    .mt-3 {
      margin-top: 15px;
    }

    .mb-3 {
      margin-bottom: 15px;
    }

    .text-right {
      text-align: right;
    }

    .text-center {
      text-align: center;
    }

    .table th:last-child,
    .table td:last-child {
      text-align: center;
    }

    .table td:last-child .btn {
      margin: 2px;
    }
  </style>
</head>

<body>
  <?php require_once "../includes/navbar.php" ?>
  <?php require_once "../includes/header.php" ?>

  <div class="pc-container">
    <div class="pc-content">
      <h2 style="font-size: 24px; font-weight: 600; margin-bottom: 25px;">Gestion des types et entités</h2>

      <!-- Gestion des messages -->
      <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success'];
                                          unset($_SESSION['success']); ?></div>
      <?php elseif (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error'];
                                        unset($_SESSION['error']); ?></div>
      <?php endif; ?>

      <!-- Onglets -->
      <div class="tab-container">
        <div class="tab-buttons">
          <button class="tab-btn active" onclick="openTab('types')">Types d'entités</button>
          <button class="tab-btn" onclick="openTab('entites')">Entités</button>
        </div>
      </div>

      <!-- Onglet des Types -->
      <div id="types" class="tab-content active">
        <div class="search-container">
          <input type="text" id="searchType" class="search-input" placeholder="Rechercher un type...">
          <button class="search-btn" onclick="searchType()"><i class="fas fa-search"></i></button>
        </div>

        <button class="btn btn-success mb-3" onclick="showModal('addTypeModal')">
          <i class="fas fa-plus"></i> Ajouter un type
        </button>

        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>#</th>
                <th>Libellé</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($types as $index => $type): ?>
                <tr>
                  <td><?= $index + 1 ?></td>
                  <td><?= htmlspecialchars($type['libelle']) ?></td>
                  <td>
                    <button class="btn btn-warning btn-sm" onclick="editType(
                                        <?= $type['id_type_entite'] ?>,
                                        '<?= htmlspecialchars($type['libelle'], ENT_QUOTES) ?>'
                                    )">
                      <i class="fas fa-edit"></i> Modifier
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteType(<?= $type['id_type_entite'] ?>)">
                      <i class="fas fa-trash"></i> Supprimer
                    </button>
                    <button class="btn btn-info btn-sm" onclick="voirEntitesLiees(<?= $type['id_type_entite'] ?>)">
                      <i class="fas fa-eye"></i> Voir entités liées
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div> <br><br><br>
      </div>

      <!-- Onglet des Entités -->
      <div id="entites" class="tab-content">
        <div class="search-container">
          <input type="text" id="searchEntite" class="search-input" placeholder="Rechercher une entité...">
          <button class="search-btn" onclick="searchEntite()"><i class="fas fa-search"></i></button>
        </div>

        <button class="btn btn-success mb-3" onclick="showModal('addEntiteModal')">
          <i class="fas fa-plus"></i> Ajouter une entité
        </button>

        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>#</th>
                <th>Nom</th>
                <th>Email</th>
                <th>Type</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($entites as $index => $entite): ?>
                <tr>
                  <td><?= $index + 1 ?></td>
                  <td><?= htmlspecialchars($entite['nom']) ?></td>
                  <td><?= htmlspecialchars($entite['email']) ?></td>
                  <td><?= htmlspecialchars($entite['type_libelle']) ?></td>
                  <td>
                    <button class="btn btn-warning btn-sm" onclick="editEntite(
                                        <?= $entite['id_entite'] ?>,
                                        '<?= htmlspecialchars($entite['nom'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($entite['email'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($entite['adresse'], ENT_QUOTES) ?>',
                                        <?= $entite['id_type_entite'] ?>
                                    )">
                      <i class="fas fa-edit"></i> Modifier
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteEntite(<?= $entite['id_entite'] ?>)">
                      <i class="fas fa-trash"></i> Supprimer
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div> <br><br><br>
      </div>
    </div>
  </div>

  <!-- Modal d'ajout d'un Type -->
  <div id="addTypeModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h5>Ajouter un type d'entité</h5>
        <button type="button" onclick="hideModal('addTypeModal')">✖</button>
      </div>
      <form method="POST" action="gerer_type_et_entite.php">
        <input type="hidden" name="action_type" value="ajouter">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Libellé</label>
            <input type="text" name="libelle" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="hideModal('addTypeModal')">Annuler</button>
          <button type="submit" class="btn btn-primary">Ajouter</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal de modification d'un Type -->
  <div id="editTypeModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h5>Modifier le type d'entité</h5>
        <button type="button" onclick="hideModal('editTypeModal')">✖</button>
      </div>
      <form method="POST" action="gerer_type_et_entite.php">
        <input type="hidden" name="action_type" value="modifier">
        <input type="hidden" name="id_type" id="edit_type_id">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Libellé</label>
            <input type="text" name="libelle" id="edit_type_libelle" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="hideModal('editTypeModal')">Annuler</button>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal d'ajout d'une Entité -->
  <div id="addEntiteModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h5>Ajouter une entité</h5>
        <button type="button" onclick="hideModal('addEntiteModal')">✖</button>
      </div>
      <form method="POST" action="gerer_type_et_entite.php">
        <input type="hidden" name="action_entite" value="ajouter">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Nom</label>
            <input type="text" name="nom" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Adresse</label>
            <input type="text" name="adresse" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Type d'entité</label>
            <select name="id_type_entite" class="form-select" required>
              <option value="">Sélectionnez un type</option>
              <?php foreach ($types as $type): ?>
                <option value="<?= $type['id_type_entite'] ?>"><?= htmlspecialchars($type['libelle']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="hideModal('addEntiteModal')">Annuler</button>
          <button type="submit" class="btn btn-primary">Ajouter</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal de modification d'une Entité -->
  <div id="editEntiteModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h5>Modifier l'entité</h5>
        <button type="button" onclick="hideModal('editEntiteModal')">✖</button>
      </div>
      <form method="POST" action="gerer_type_et_entite.php">
        <input type="hidden" name="action_entite" value="modifier">
        <input type="hidden" name="id_entite" id="edit_entite_id">
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Nom</label>
            <input type="text" name="nom" id="edit_entite_nom" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" id="edit_entite_email" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Adresse</label>
            <input type="text" name="adresse" id="edit_entite_adresse" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Type d'entité</label>
            <select name="id_type_entite" id="edit_entite_type" class="form-select" required>
              <?php foreach ($types as $type): ?>
                <option value="<?= $type['id_type_entite'] ?>"><?= htmlspecialchars($type['libelle']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="hideModal('editEntiteModal')">Annuler</button>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal pour voir les entités liées -->
  <div id="modalEntitesLiees" class="modal">
    <div class="modal-content" style="max-width: 1000px;">
      <div class="modal-header">
        <h5>Entités liées à ce type</h5>
        <button type="button" onclick="hideModal('modalEntitesLiees')">✖</button>
      </div>
      <div class="modal-body" id="entitesLieesContent">
        <!-- Ce contenu sera chargé dynamiquement -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="hideModal('modalEntitesLiees')">Fermer</button>
      </div>
    </div>
  </div>

  <?php require_once "../includes/footer.php" ?>

  <script src="assets/js/plugins/simplebar.min.js"></script>
  <script src="assets/js/plugins/popper.min.js"></script>
  <script src="assets/js/plugins/feather.min.js"></script>
  <script src="assets/js/component.js"></script>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/script.js"></script>

  <script>
    // Gestion des onglets
    function openTab(tabName) {
      document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
      });
      document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
      });

      document.getElementById(tabName).classList.add('active');
      event.currentTarget.classList.add('active');
    }

    // Gestion de la Recherche
    function searchType() {
      const term = document.getElementById('searchType').value.toLowerCase();
      document.querySelectorAll('#types tbody tr').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
      });
    }

    function searchEntite() {
      const term = document.getElementById('searchEntite').value.toLowerCase();
      document.querySelectorAll('#entites tbody tr').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
      });
    }

    // Fonctions pour les Modals
    function showModal(id) {
      document.getElementById(id).style.display = 'flex';
      document.body.style.overflow = 'hidden';
    }

    function hideModal(id) {
      document.getElementById(id).style.display = 'none';
      document.body.style.overflow = 'auto';
    }

    // Voir les entités liées
    function voirEntitesLiees(idType) {
      fetch(`gerer_type_et_entite.php?voir_entites=${idType}`)
        .then(response => response.text())
        .then(html => {
          document.getElementById('entitesLieesContent').innerHTML = html;
          showModal('modalEntitesLiees');
        });
    }

    // Modifier un type
    function editType(id, libelle) {
      document.getElementById('edit_type_id').value = id;
      document.getElementById('edit_type_libelle').value = libelle;
      showModal('editTypeModal');
    }

    // Supprimer un type
    function deleteType(id) {
      if (confirm('Voulez-vous vraiment supprimer ce type ?')) {
        window.location.href = `gerer_type_et_entite.php?delete_type=${id}`;
      }
    }

    // Modifier une entité
    function editEntite(id, nom, email, adresse, idType) {
      document.getElementById('edit_entite_id').value = id;
      document.getElementById('edit_entite_nom').value = nom;
      document.getElementById('edit_entite_email').value = email;
      document.getElementById('edit_entite_adresse').value = adresse;
      document.getElementById('edit_entite_type').value = idType;
      showModal('editEntiteModal');
    }

    // Supprimer une entité
    function deleteEntite(id) {
      if (confirm('Voulez-vous vraiment supprimer cette entité ?')) {
        window.location.href = `gerer_type_et_entite.php?delete_entite=${id}`;
      }
    }

    // Masquer les modals en cliquant à l'extérieur
    window.onclick = function(event) {
      if (event.target.className === 'modal') {
        event.target.style.display = 'none';
        document.body.style.overflow = 'auto';
      }
    }

    // Masquer les alertes après 5 secondes
    setTimeout(() => {
      document.querySelectorAll('.alert').forEach(alert => {
        alert.style.display = 'none';
      });
    }, 5000);
  </script>

  
</body>

</html>


