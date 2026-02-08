<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_data'])) {
    header('Location: ../../login.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'ID de corrigé invalide'];
    header('Location: ../gerer_corriges.php');
    exit;
}

$id_corrige = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT c.*, e.id_epreuve, e.annee, m.libelle as matiere, n.libelle as niveau, 
                        f.libelle as formation, en.nom as entite
                        FROM corrige c
                        JOIN epreuve e ON c.id_epreuve = e.id_epreuve
                        JOIN matiere m ON e.id_matiere = m.id_matiere
                        JOIN niveau n ON e.id_niveau = n.id_niveau
                        JOIN formation f ON e.id_formation = f.id_formation
                        JOIN entite en ON e.id_entite = en.id_entite
                        WHERE c.id_corrige = ?");
$stmt->bind_param("i", $id_corrige);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Corrigé introuvable'];
    header('Location: ../gerer_corriges.php');
    exit;
}

$corrige = $result->fetch_assoc();

// Traitement du formulaire de remplacement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier le fichier
    if (!isset($_FILES['fichier_corrige']) || $_FILES['fichier_corrige']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['errors'] = ["Le fichier est requis"];
        $_SESSION['old_data'] = $_POST;
        header("Location: remplacer_corrige.php?id=$id_corrige");
        exit;
    }

    $fichier = $_FILES['fichier_corrige'];
    $motif = trim($_POST['motif_remplacement']);

    // Validation
    $errors = [];
    $allowed_types = ['application/pdf'];
    if (!in_array($fichier['type'], $allowed_types)) {
        $errors[] = "Seuls les fichiers PDF sont autorisés";
    }

    $max_size = 5 * 1024 * 1024; // C'est une taille max de 5Mo
    if ($fichier['size'] > $max_size) {
        $errors[] = "Le fichier est trop volumineux (max 5Mo)";
    }

    if (empty($motif)) {
        $errors[] = "Le motif de remplacement est obligatoire";
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old_data'] = $_POST;
        header("Location: remplacer_corrige.php?id=$id_corrige");
        exit;
    }

    // Chemin du fichier existant
    $ancien_fichier_path = '../../' . $corrige['fichier_corrige'];

    // Générer le nouveau nom de fichier (même format que l'original)
    $file_extension = pathinfo($fichier['name'], PATHINFO_EXTENSION);
    $nouveau_nom = pathinfo($corrige['fichier_corrige'], PATHINFO_FILENAME) . '.' . $file_extension;
    $nouveau_path_physique = '../../uploads/corriges/' . $nouveau_nom;
    $nouveau_path_db = 'uploads/corriges/' . $nouveau_nom;

    // Début de la transaction
    $conn->begin_transaction();

    try {
        // Supprimer l'ancien fichier
        if (file_exists($ancien_fichier_path)) {
            unlink($ancien_fichier_path);
        }

        // Déplacer le nouveau fichier
        if (!move_uploaded_file($fichier['tmp_name'], $nouveau_path_physique)) {
            throw new Exception("Erreur lors du déplacement du fichier");
        }

        // Mettre à jour le corrigé dans la base
        $stmt = $conn->prepare("UPDATE corrige 
                              SET fichier_corrige = ?, 
                                  id_statut_validation = 1, 
                                  motif_remplacement = ?,
                                  date_publication = NOW()
                              WHERE id_corrige = ?");
        $stmt->bind_param("ssi", $nouveau_path_db, $motif, $id_corrige);
        $stmt->execute();

        // Enregistrer l'action de remplacement dans gestion_corrige
        $id_action = 4; // 4 = remplacer
        $id_admin = ($_SESSION['user_data']['role_libelle'] === 'admin') ? $_SESSION['user_data']['id'] : 0;
        $id_moderateur = ($_SESSION['user_data']['role_libelle'] === 'moderateur') ? $_SESSION['user_data']['id'] : 0;
        $id_utilisateur = ($_SESSION['user_data']['role_libelle'] === 'user') ? $_SESSION['user_data']['id'] : 0;

        $stmt = $conn->prepare("INSERT INTO gestion_corrige 
                              (id_corrige, id_administrateur, id_moderateur, id_utilisateur, id_action, date_action) 
                              VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiiii", $id_corrige, $id_admin, $id_moderateur, $id_utilisateur, $id_action);
        $stmt->execute();

        // Valider la transaction
        $conn->commit();

        $_SESSION['message'] = ['type' => 'success', 'text' => 'Corrigé remplacé avec succès'];
        header('Location: ../gerer_corriges.php');
        exit;
    } catch (Exception $e) {
        // Annuler la transaction en cas d'erreur
        $conn->rollback();
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Erreur lors du remplacement : ' . $e->getMessage()];
        header("Location: remplacer_corrige.php?id=$id_corrige");
        exit;
    }
}

// Affichage du formulaire de confirmation et de remplacement
?>
<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">
<head>
  <link rel="icon" href="../../logo.png" type="image/x-icon">
  <title>EASYTESTS - Remplacer un corrigé</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/style.css" id="main-style-link" />
</head>

<body>
  <?php require_once "../../includes/navbar.php" ?>
  <?php require_once "../../includes/header.php" ?>

  <div class="pc-container">
    <div class="pc-content" style="background-color: #f0f2f5; padding: 20px;">
      <div class="page-header">
        <div class="page-block">
          <div class="row align-items-center">
            <div class="col-md-12">
              <div class="page-header-title">
                <h5 class="m-b-10" style="font-weight: bold; color: #000;">Remplacer un corrigé</h5>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header" style="background-color:rgba(228, 143, 14, 0.94); color: white;">
          <h5 style="font-weight: bold; color: #000;"><?= htmlspecialchars($corrige['matiere']) ?> - <?= htmlspecialchars($corrige['niveau']) ?></h5>
          <small style="font-weight: bold; color: #000;"><?= htmlspecialchars($corrige['formation']) ?> • <?= htmlspecialchars($corrige['entite']) ?></small>
        </div>
        <div class="card-body">
          <?php if (isset($_SESSION['errors'])): ?>
            <div class="alert alert-danger">
              <?php foreach ($_SESSION['errors'] as $error): ?>
                <p class="mb-0"><?= htmlspecialchars($error) ?></p>
              <?php endforeach; ?>
              <?php unset($_SESSION['errors']); ?>
            </div>
          <?php endif; ?>

          <form action="remplacer_corrige.php?id=<?= $id_corrige ?>" method="post" enctype="multipart/form-data">
            <div class="mb-3">
              <label for="fichier_corrige" class="form-label" style="font-weight: bold; color: #000;">Nouveau fichier (PDF uniquement)</label>
              <input type="file" class="form-control" id="fichier_corrige" name="fichier_corrige" accept=".pdf" required>
            </div>
            
            <div class="mb-3">
              <label for="motif_remplacement" class="form-label" style="font-weight: bold; color: #000;">Motif de remplacement</label>
              <textarea class="form-control" id="motif_remplacement" name="motif_remplacement" rows="3" required><?= isset($_SESSION['old_data']['motif_remplacement']) ? htmlspecialchars($_SESSION['old_data']['motif_remplacement']) : '' ?></textarea>
              <?php unset($_SESSION['old_data']); ?>
            </div>
            
            <div class="d-flex justify-content-end">
              <a href="../gerer_corriges.php" class="btn btn-secondary me-2">Annuler</a>
              <button type="submit" class="btn btn-warning">Remplacer</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <?php require_once "../../includes/footer.php" ?>

  <script src="../assets/js/plugins/simplebar.min.js"></script>
  <script src="../assets/js/plugins/popper.min.js"></script>
  <script src="../assets/js/icon/custom-icon.js"></script>
  <script src="../assets/js/plugins/feather.min.js"></script>
  <script src="../assets/js/component.js"></script>
  <script src="../assets/js/theme.js"></script>
  <script src="../assets/js/script.js"></script>
</body>
</html>