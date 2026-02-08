<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['loggedin'])) {
    header('Location: ../login.php');
    exit;
}

$user_info = $_SESSION['user_data'];
include '../includes/db.php';

// Vérification du rôle admin
if ($user_info['role_libelle'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

// Traitement des actions pour les matières
if (isset($_POST['action_matiere'])) {
    require_once '../includes/functions.php';

    if ($_POST['action_matiere'] === 'ajouter' && isset($_POST['libelle_matiere']) && isset($_POST['id_formations'])) {
        $libelle = sanitize_input($_POST['libelle_matiere']);
        $id_formations = $_POST['id_formations'];

        // Ajout dans la table matiere
        $stmt = $conn->prepare("INSERT INTO matiere (libelle, id_administrateur) VALUES (?, ?)");
        $stmt->bind_param("si", $libelle, $user_info['id']);
        $stmt->execute();
        $id_matiere = $conn->insert_id;
        $stmt->close();

        // Ajout dans relation_formation_matiere
        foreach ($id_formations as $id_formation) {
            $stmt = $conn->prepare("INSERT INTO relation_formation_matiere (id_formation, id_matiere) VALUES (?, ?)");
            $stmt->bind_param("ii", $id_formation, $id_matiere);
            $stmt->execute();
            $stmt->close();
        }

        redirect_with_message('gerer_matiere.php', 'success', 'Matière ajoutée avec succès');
    } elseif ($_POST['action_matiere'] === 'modifier' && isset($_POST['id_matiere']) && isset($_POST['libelle_matiere']) && isset($_POST['id_formations'])) {
        $id_matiere = (int)$_POST['id_matiere'];
        $libelle = sanitize_input($_POST['libelle_matiere']);
        $id_formations = $_POST['id_formations'];

        // Mise à jour de la matière
        $stmt = $conn->prepare("UPDATE matiere SET libelle = ? WHERE id_matiere = ?");
        $stmt->bind_param("si", $libelle, $id_matiere);
        $stmt->execute();
        $stmt->close();

        // Supprimer les anciennes relations
        $stmt = $conn->prepare("DELETE FROM relation_formation_matiere WHERE id_matiere = ?");
        $stmt->bind_param("i", $id_matiere);
        $stmt->execute();
        $stmt->close();

        // Ajouter les nouvelles relations
        foreach ($id_formations as $id_formation) {
            $stmt = $conn->prepare("INSERT INTO relation_formation_matiere (id_formation, id_matiere) VALUES (?, ?)");
            $stmt->bind_param("ii", $id_formation, $id_matiere);
            $stmt->execute();
            $stmt->close();
        }

        redirect_with_message('gerer_matiere.php', 'success', 'Matière modifiée avec succès');
    } elseif ($_POST['action_matiere'] === 'supprimer' && isset($_POST['id_matiere'])) {
        $id_matiere = (int)$_POST['id_matiere'];

        // Vérifier si la matière est utilisée dans des épreuves
        $stmt = $conn->prepare("SELECT COUNT(*) FROM epreuve WHERE id_matiere = ?");
        $stmt->bind_param("i", $id_matiere);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_row()[0];
        $stmt->close();

        if ($count > 0) {
            redirect_with_message('gerer_matiere.php', 'error', 'Cette matière est utilisée dans des épreuves et ne peut pas être supprimée');
        } else {
            // Supprimer les relations d'abord
            $stmt = $conn->prepare("DELETE FROM relation_formation_matiere WHERE id_matiere = ?");
            $stmt->bind_param("i", $id_matiere);
            $stmt->execute();
            $stmt->close();

            // Puis supprimer la matière
            $stmt = $conn->prepare("DELETE FROM matiere WHERE id_matiere = ?");
            $stmt->bind_param("i", $id_matiere);
            $stmt->execute();
            $stmt->close();

            redirect_with_message('gerer_matiere.php', 'success', 'Matière supprimée avec succès');
        }
    }
}

// Récupération des matières avec leurs relations
$matieres = [];
$res = mysqli_query($conn, "SELECT m.*, 
                          GROUP_CONCAT(f.libelle SEPARATOR '|') as formations,
                          GROUP_CONCAT(f.id_formation SEPARATOR '|') as id_formations,
                          GROUP_CONCAT(rfm.date_creation SEPARATOR '|') as dates_creation
                          FROM matiere m
                          LEFT JOIN relation_formation_matiere rfm ON m.id_matiere = rfm.id_matiere
                          LEFT JOIN formation f ON rfm.id_formation = f.id_formation
                          GROUP BY m.id_matiere
                          ORDER BY m.libelle");
while ($row = mysqli_fetch_assoc($res)) {
    // Traitement des formations liées
    $formations = [];
    if (!empty($row['formations'])) {
        $noms = explode('|', $row['formations']);
        $ids = explode('|', $row['id_formations']);
        $dates = explode('|', $row['dates_creation']);

        for ($i = 0; $i < count($noms); $i++) {
            $formations[] = [
                'id' => $ids[$i],
                'libelle' => $noms[$i],
                'date_creation' => isset($dates[$i]) ? $dates[$i] : ''
            ];
        }
    }

    $row['formations'] = $formations;
    $matieres[] = $row;
}

// Récupération des formations pour les select
$all_formations = [];
$res = mysqli_query($conn, "SELECT * FROM formation ORDER BY libelle");
while ($row = mysqli_fetch_assoc($res)) {
    $all_formations[] = $row;
}
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
    <link rel="icon" href="logo.png" type="image/x-icon">
    <title>EASYTESTS - Gestion des Matières</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="Gestion des matières" />
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css" id="main-style-link" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        body {
            background-color: #F8F5F1;
            color: #333333;
        }

        .card-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 20px;
        }

        .card {
            width: 350px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            background-color: white;
            overflow: hidden;
            transition: transform 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-header {
            background-color: rgba(219, 143, 2, 0.8);
            color: white;
            padding: 15px;
            font-weight: bold;
        }

        .card-body {
            padding: 15px;
            min-height: 100px;
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            padding: 10px 15px;
            background-color: #f8f9fa;
            border-top: 1px solid #e3e6f0;
        }

        .btn {
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            font-weight: 500;
        }

        .btn-primary {
            background-color: #4e73df;
            color: white;
        }

        .btn-danger {
            background-color: #e74a3b;
            color: white;
        }

        .btn-success {
            background-color: #1cc88a;
            color: white;
        }

        .btn-warning {
            background-color: #f6c23e;
            color: white;
        }

        .search-container {
            display: flex;
            margin-bottom: 20px;
        }

        .search-input {
            flex: 1;
            padding: 10px;
            border: 1px solid #d1d3e2;
            border-radius: 4px 0 0 4px;
        }

        .search-btn {
            padding: 10px 15px;
            background-color: #4e73df;
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            cursor: pointer;
        }

        .add-btn {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #1cc88a;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            width: 500px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e3e6f0;
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: bold;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .required::after {
            content: " *";
            color: red;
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

        .form-check {
            margin-bottom: 8px;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #e3e6f0;
        }

        .formation-list {
            max-height: 150px;
            overflow-y: auto;
            border: 1px solid #d1d3e2;
            border-radius: 4px;
            padding: 10px;
            margin-top: 10px;
        }

        .formation-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #f8f9fa;
        }

        .formation-item small {
            color: #6c757d;
            font-size: 0.8em;
        }

        .actions-dropdown {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .actions-btn {
            width: 100%;
            padding: 8px;
            background-color: #4e73df;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: white;
            min-width: 160px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
            z-index: 1;
            border-radius: 4px;
            width: 100%;
            bottom: 100%;
            top: auto;
        }

        .dropdown-content a {
            color: #333;
            padding: 8px 16px;
            text-decoration: none;
            display: block;
        }

        .dropdown-content a:hover {
            background-color: #f8f9fa;
        }

        .actions-dropdown:hover .dropdown-content {
            display: block;
        }
    </style>
</head>

<body>
    <?php require_once "../includes/navbar.php" ?>
    <?php require_once "../includes/header.php" ?>

    <div class="pc-container">
        <div class="pc-content">
            <div class="search-container">
                <input type="text" id="searchMatiere" class="search-input" placeholder="Rechercher une matière...">
                <button class="search-btn" onclick="searchMatiere()"><i class="fas fa-search"></i></button>
            </div>
            <button class="add-btn" onclick="openAddMatiereModal()">
                <i class="fas fa-plus"></i> Ajouter une matière
            </button>

            <div class="card-container" id="matieresContainer">
                <?php foreach ($matieres as $matiere): ?>
                    <div class="card">
                        <div class="card-header"><?php echo htmlspecialchars($matiere['libelle']); ?></div>
                        <div class="card-body">
                            <p>Formations associées:</p>
                            <div class="formation-list">
                                <?php if (!empty($matiere['formations'])): ?>
                                    <?php foreach ($matiere['formations'] as $formation): ?>
                                        <div class="formation-item">
                                            <div>
                                                <span><?php echo htmlspecialchars($formation['libelle']); ?></span><br>
                                                <small>Ajoutée le: <?php echo !empty($formation['date_creation']) ? htmlspecialchars(date('d/m/Y', strtotime($formation['date_creation']))) : 'Date inconnue'; ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p>Aucune formation associée</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="actions-dropdown">
                                <button class="actions-btn">
                                    <i class="fas fa-cog"></i> Actions
                                </button>
                                <div class="dropdown-content">
                                    <a href="#" onclick="openEditMatiereModal(<?php echo $matiere['id_matiere']; ?>, '<?php echo htmlspecialchars($matiere['libelle']); ?>', [<?php echo implode(',', array_column($matiere['formations'], 'id')); ?>])">Modifier</a>
                                    <a href="#" onclick="confirmDeleteMatiere(<?php echo $matiere['id_matiere']; ?>)">Supprimer</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>


        </div>
    </div>

    <!-- Modal d'ajout d'une Matière -->
    <div id="addMatiereModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Ajouter une matière</h3>
                <button class="close-btn" onclick="closeModal('addMatiereModal')">&times;</button>
            </div>
            <form id="addMatiereForm" method="post">
                <input type="hidden" name="action_matiere" value="ajouter">
                <div class="form-group">
                    <label class="form-label required" for="libelle_matiere">Libellé de la matière</label>
                    <input type="text" class="form-control" id="libelle_matiere" name="libelle_matiere" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Formations associées</label>
                    <div style="max-height: 200px; overflow-y: auto; border: 1px solid #d1d3e2; padding: 10px; border-radius: 4px;">
                        <?php foreach ($all_formations as $formation): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="id_formations[]" value="<?php echo $formation['id_formation']; ?>" id="formation_<?php echo $formation['id_formation']; ?>">
                                <label class="form-check-label" for="formation_<?php echo $formation['id_formation']; ?>">
                                    <?php echo htmlspecialchars($formation['libelle']); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('addMatiereModal')">Annuler</button>
                    <button type="submit" class="btn btn-success">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de modification d'une Matière -->
    <div id="editMatiereModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Modifier une matière</h3>
                <button class="close-btn" onclick="closeModal('editMatiereModal')">&times;</button>
            </div>
            <form id="editMatiereForm" method="post">
                <input type="hidden" name="action_matiere" value="modifier">
                <input type="hidden" id="edit_id_matiere" name="id_matiere">
                <div class="form-group">
                    <label class="form-label required" for="edit_libelle_matiere">Libellé de la matière</label>
                    <input type="text" class="form-control" id="edit_libelle_matiere" name="libelle_matiere" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Formations associées</label>
                    <div style="max-height: 200px; overflow-y: auto; border: 1px solid #d1d3e2; padding: 10px; border-radius: 4px;">
                        <?php foreach ($all_formations as $formation): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="id_formations[]" value="<?php echo $formation['id_formation']; ?>" id="edit_formation_<?php echo $formation['id_formation']; ?>">
                                <label class="form-check-label" for="edit_formation_<?php echo $formation['id_formation']; ?>">
                                    <?php echo htmlspecialchars($formation['libelle']); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('editMatiereModal')">Annuler</button>
                    <button type="submit" class="btn btn-success">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de confirmation de la suppression d'une Matière -->
    <div id="deleteMatiereModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirmer la suppression</h3>
                <button class="close-btn" onclick="closeModal('deleteMatiereModal')">&times;</button>
            </div>
            <form id="deleteMatiereForm" method="post">
                <input type="hidden" name="action_matiere" value="supprimer">
                <input type="hidden" id="delete_id_matiere" name="id_matiere">
                <p>Êtes-vous sûr de vouloir supprimer cette matière ? Cette action est irréversible.</p>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="closeModal('deleteMatiereModal')">Annuler</button>
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </div>
            </form>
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
        // Fonctions pour les modals
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Fonctions pour les matières
        function openAddMatiereModal() {
            document.getElementById('libelle_matiere').value = '';
            // Décocher toutes les cases
            document.querySelectorAll('#addMatiereForm input[type="checkbox"]').forEach(checkbox => {
                checkbox.checked = false;
            });
            openModal('addMatiereModal');
        }

        function openEditMatiereModal(id, libelle, id_formations) {
            document.getElementById('edit_id_matiere').value = id;
            document.getElementById('edit_libelle_matiere').value = libelle;

            // Décocher toutes les cases d'abord
            document.querySelectorAll('#editMatiereForm input[type="checkbox"]').forEach(checkbox => {
                checkbox.checked = false;
            });

            // Cocher les cases des formations associées
            id_formations.forEach(id_formation => {
                const checkbox = document.getElementById('edit_formation_' + id_formation);
                if (checkbox) {
                    checkbox.checked = true;
                }
            });

            openModal('editMatiereModal');
        }

        function confirmDeleteMatiere(id) {
            document.getElementById('delete_id_matiere').value = id;
            openModal('deleteMatiereModal');
        }

        function searchMatiere() {
            const searchTerm = document.getElementById('searchMatiere').value.toLowerCase();
            const cards = document.querySelectorAll('#matieresContainer .card');

            cards.forEach(card => {
                const libelle = card.querySelector('.card-header').textContent.toLowerCase();
                if (libelle.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Gestion des messages flash
        <?php if (isset($_SESSION['message'])): ?>
            alert("<?php echo addslashes($_SESSION['message']['text']); ?>");
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>
    </script>
</body>

</html>


