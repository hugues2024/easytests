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

// Traitement des actions pour les niveaux
if (isset($_POST['action_niveau'])) {
    require_once '../includes/functions.php';

    if ($_POST['action_niveau'] === 'ajouter' && isset($_POST['libelle_niveau'])) {
        $libelle = sanitize_input($_POST['libelle_niveau']);
        $stmt = $conn->prepare("INSERT INTO niveau (libelle, id_administrateur) VALUES (?, ?)");
        $stmt->bind_param("si", $libelle, $user_info['id']);
        $stmt->execute();
        $stmt->close();

        redirect_with_message('gerer_niveau_formation.php', 'success', 'Niveau ajouté avec succès');
    } elseif ($_POST['action_niveau'] === 'modifier' && isset($_POST['id_niveau']) && isset($_POST['libelle_niveau'])) {
        $id = (int)$_POST['id_niveau'];
        $libelle = sanitize_input($_POST['libelle_niveau']);
        $stmt = $conn->prepare("UPDATE niveau SET libelle = ? WHERE id_niveau = ?");
        $stmt->bind_param("si", $libelle, $id);
        $stmt->execute();
        $stmt->close();

        redirect_with_message('gerer_niveau_formation.php', 'success', 'Niveau modifié avec succès');
    } elseif ($_POST['action_niveau'] === 'supprimer' && isset($_POST['id_niveau'])) {
        $id = (int)$_POST['id_niveau'];

        // Vérifier si le niveau est utilisé dans des relations
        $stmt = $conn->prepare("SELECT COUNT(*) FROM relation_formation_niveau WHERE id_niveau = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_row()[0];
        $stmt->close();

        if ($count > 0) {
            redirect_with_message('gerer_niveau_formation.php', 'error', 'Ce niveau est utilisé dans des formations et ne peut pas être supprimé');
        } else {
            $stmt = $conn->prepare("DELETE FROM niveau WHERE id_niveau = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            redirect_with_message('gerer_niveau_formation.php', 'success', 'Niveau supprimé avec succès');
        }
    }
}

// Traitement des actions pour les formations
if (isset($_POST['action_formation'])) {
    require_once '../includes/functions.php';

    if ($_POST['action_formation'] === 'ajouter' && isset($_POST['libelle_formation']) && isset($_POST['id_niveau']) && isset($_POST['id_entite'])) {
        $libelle = sanitize_input($_POST['libelle_formation']);
        $id_niveau = (int)$_POST['id_niveau'];
        $id_entite = (int)$_POST['id_entite'];

        // Ajout dans la table formation
        $stmt = $conn->prepare("INSERT INTO formation (libelle, id_administrateur) VALUES (?, ?)");
        $stmt->bind_param("si", $libelle, $user_info['id']);
        $stmt->execute();
        $id_formation = $conn->insert_id;
        $stmt->close();

        // Ajout dans relation_formation_niveau
        $stmt = $conn->prepare("INSERT INTO relation_formation_niveau (id_formation, id_niveau) VALUES (?, ?)");
        $stmt->bind_param("ii", $id_formation, $id_niveau);
        $stmt->execute();
        $stmt->close();

        // Ajout dans relation_entite_formation
        $stmt = $conn->prepare("INSERT INTO relation_entite_formation (id_entite, id_formation) VALUES (?, ?)");
        $stmt->bind_param("ii", $id_entite, $id_formation);
        $stmt->execute();
        $stmt->close();

        redirect_with_message('gerer_niveau_formation.php', 'success', 'Formation ajoutée avec succès');
    } elseif ($_POST['action_formation'] === 'modifier' && isset($_POST['id_formation']) && isset($_POST['libelle_formation']) && isset($_POST['id_niveau'])) {
        $id_formation = (int)$_POST['id_formation'];
        $libelle = sanitize_input($_POST['libelle_formation']);
        $id_niveau = (int)$_POST['id_niveau'];

        // Mise à jour de la formation
        $stmt = $conn->prepare("UPDATE formation SET libelle = ? WHERE id_formation = ?");
        $stmt->bind_param("si", $libelle, $id_formation);
        $stmt->execute();
        $stmt->close();

        // Mise à jour du niveau dans relation_formation_niveau
        $stmt = $conn->prepare("UPDATE relation_formation_niveau SET id_niveau = ? WHERE id_formation = ?");
        $stmt->bind_param("ii", $id_niveau, $id_formation);
        $stmt->execute();
        $stmt->close();

        redirect_with_message('gerer_niveau_formation.php', 'success', 'Formation modifiée avec succès');
    } elseif ($_POST['action_formation'] === 'supprimer' && isset($_POST['id_formation'])) {
        $id_formation = (int)$_POST['id_formation'];

        // Vérifier si la formation est utilisée dans des épreuves
        $stmt = $conn->prepare("SELECT COUNT(*) FROM epreuve WHERE id_formation = ?");
        $stmt->bind_param("i", $id_formation);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_row()[0];
        $stmt->close();

        if ($count > 0) {
            redirect_with_message('gerer_niveau_formation.php', 'error', 'Cette formation est utilisée dans des épreuves et ne peut pas être supprimée');
        } else {
            // Supprimer les relations d'abord
            $stmt = $conn->prepare("DELETE FROM relation_entite_formation WHERE id_formation = ?");
            $stmt->bind_param("i", $id_formation);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM relation_formation_niveau WHERE id_formation = ?");
            $stmt->bind_param("i", $id_formation);
            $stmt->execute();
            $stmt->close();

            // Puis donc, supprimer la formation
            $stmt = $conn->prepare("DELETE FROM formation WHERE id_formation = ?");
            $stmt->bind_param("i", $id_formation);
            $stmt->execute();
            $stmt->close();

            redirect_with_message('gerer_niveau_formation.php', 'success', 'Formation supprimée avec succès');
        }
    } elseif ($_POST['action_formation'] === 'affecter' && isset($_POST['id_formation']) && isset($_POST['id_entite'])) {
        $id_formation = (int)$_POST['id_formation'];
        $id_entite = (int)$_POST['id_entite'];

        // Vérifier si la relation existe déjà
        $stmt = $conn->prepare("SELECT COUNT(*) FROM relation_entite_formation WHERE id_formation = ? AND id_entite = ?");
        $stmt->bind_param("ii", $id_formation, $id_entite);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_row()[0];
        $stmt->close();

        if ($count > 0) {
            redirect_with_message('gerer_niveau_formation.php', 'error', 'Cette formation est déjà affectée à cette entité');
        } else {
            $stmt = $conn->prepare("INSERT INTO relation_entite_formation (id_entite, id_formation) VALUES (?, ?)");
            $stmt->bind_param("ii", $id_entite, $id_formation);
            $stmt->execute();
            $stmt->close();

            redirect_with_message('gerer_niveau_formation.php', 'success', 'Formation affectée à une nouvelle entité avec succès');
        }
    } elseif ($_POST['action_formation'] === 'retirer' && isset($_POST['id_formation']) && isset($_POST['id_entite'])) {
        $id_formation = (int)$_POST['id_formation'];
        $id_entite = (int)$_POST['id_entite'];

        // Vérifier si c'est la seule relation de l'entité avec la formation
        $stmt = $conn->prepare("SELECT COUNT(*) FROM relation_entite_formation WHERE id_formation = ?");
        $stmt->bind_param("i", $id_formation);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_row()[0];
        $stmt->close();

        if ($count <= 1) {
            redirect_with_message('gerer_niveau_formation.php', 'error', 'Une formation doit être liée à au moins une entité');
        } else {
            $stmt = $conn->prepare("DELETE FROM relation_entite_formation WHERE id_formation = ? AND id_entite = ?");
            $stmt->bind_param("ii", $id_formation, $id_entite);
            $stmt->execute();
            $stmt->close();

            redirect_with_message('gerer_niveau_formation.php', 'success', 'Formation retirée de l\'entité avec succès');
        }
    }
}

// Récupération des niveaux
$niveaux = [];
$res = mysqli_query($conn, "SELECT * FROM niveau ORDER BY libelle");
while ($row = mysqli_fetch_assoc($res)) {
    $niveaux[] = $row;
}

// Récupération des formations avec leurs relations
$formations = [];
$res = mysqli_query($conn, "SELECT f.*, 
                          GROUP_CONCAT(e.nom SEPARATOR '|') as entites, 
                          GROUP_CONCAT(e.id_entite SEPARATOR '|') as id_entites,
                          GROUP_CONCAT(te.libelle SEPARATOR '|') as types_entites,
                          GROUP_CONCAT(ref.date_creation SEPARATOR '|') as dates_creation,
                          rfn.id_niveau
                          FROM formation f
                          LEFT JOIN relation_entite_formation ref ON f.id_formation = ref.id_formation
                          LEFT JOIN entite e ON ref.id_entite = e.id_entite
                          LEFT JOIN type_entite te ON e.id_type_entite = te.id_type_entite
                          LEFT JOIN relation_formation_niveau rfn ON f.id_formation = rfn.id_formation
                          GROUP BY f.id_formation
                          ORDER BY f.libelle");
while ($row = mysqli_fetch_assoc($res)) {
    // Traitement des entités liées
    $entites = [];
    if (!empty($row['entites'])) {
        $noms = explode('|', $row['entites']);
        $ids = explode('|', $row['id_entites']);
        $types = explode('|', $row['types_entites']);
        $dates = explode('|', $row['dates_creation']);

        for ($i = 0; $i < count($noms); $i++) {
            $entites[] = [
                'id' => $ids[$i],
                'nom' => $noms[$i],
                'type' => $types[$i],
                'date_creation' => isset($dates[$i]) ? $dates[$i] : ''
            ];
        }
    }

    $row['entites'] = $entites;
    $formations[] = $row;
}

// Récupération des entités pour les select
$entites = [];
$res = mysqli_query($conn, "SELECT e.*, te.libelle as type_entite 
                          FROM entite e
                          JOIN type_entite te ON e.id_type_entite = te.id_type_entite
                          ORDER BY te.libelle, e.nom");
while ($row = mysqli_fetch_assoc($res)) {
    $entites[] = $row;
}
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
    <link rel="icon" href="logo.png" type="image/x-icon">
    <title>EASYTESTS - Gestion Niveaux et Formations</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="Gestion des niveaux et formations" />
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

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #e3e6f0;
        }

        .tab-container {
            margin-bottom: 20px;
        }

        .tab-buttons {
            display: flex;
            border-bottom: 1px solid #d1d3e2;
        }

        .tab-btn {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
            border-bottom: 3px solid transparent;
        }

        .tab-btn.active {
            border-bottom-color: #4e73df;
            color: #4e73df;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .entite-list {
            max-height: 150px;
            overflow-y: auto;
            border: 1px solid #d1d3e2;
            border-radius: 4px;
            padding: 10px;
            margin-top: 10px;
        }

        .entite-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #f8f9fa;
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
            /* Pour toujours afficher vers le haut */
            top: auto;
        }



        .actions-dropdown:hover .dropdown-content {
            display: block;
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

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
            background-color: white;
        }

        .table th,
        .table td {
            padding: 0.75rem;
            vertical-align: top;
            border-top: 1px solid #dee2e6;
        }

        .table thead th {
            vertical-align: bottom;
            border-bottom: 2px solid #dee2e6;
            background-color: rgba(219, 143, 2, 0.8);
            color: white;
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, 0.05);
        }

        .table-bordered {
            border: 1px solid #dee2e6;
        }

        .table-bordered th,
        .table-bordered td {
            border: 1px solid #dee2e6;
        }

        .table-responsive {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .btn-edit {
            background-color: rgb(10, 196, 72) !important;
            color: black;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            transition: all 0.3s;
        }

        .btn-edit:hover {
            background-color: rgba(20, 160, 70, 0.9) !important;
        }

        .btn-delete {
            background-color: #e74a3b !important;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            transition: all 0.3s;
        }

        .btn-delete:hover {
            background-color: rgba(200, 60, 50, 0.9) !important;
        }

        .table td {
            padding: 12px 8px;
        }

        .table td:last-child {
            width: 250px;
        }
    </style>
</head>

<body>
    <?php require_once "../includes/navbar.php" ?>
    <?php require_once "../includes/header.php" ?>

    <div class="pc-container">
        <div class="pc-content">
            <div class="tab-container">
                <div class="tab-buttons">
                    <button class="tab-btn active" onclick="openTab('niveaux')">Niveaux de formation</button>
                    <button class="tab-btn" onclick="openTab('formations')">Formations</button>
                </div>
            </div>

            <!-- Tab Niveaux -->
            <div id="niveaux" class="tab-content active">
                <div class="search-container">
                    <input type="text" id="searchNiveau" class="search-input" placeholder="Rechercher un niveau...">
                    <button class="search-btn" onclick="searchNiveau()"><i class="fas fa-search"></i></button>
                </div>
                <button class="add-btn" onclick="openAddNiveauModal()">
                    <i class="fas fa-plus"></i> Ajouter un niveau
                </button>

                <div class="table-responsive" style="margin-top: 20px;">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width: 60%;">Libellé</th>
                                <th style="width: 40%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="niveauxContainer">
                            <?php foreach ($niveaux as $niveau): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($niveau['libelle']); ?></td>
                                    <td style="text-align: center; padding: 8px;">
                                        <div style="display: flex; justify-content: center; gap: 8px;">
                                            <button class="btn btn-edit" onclick="openEditNiveauModal(<?php echo $niveau['id_niveau']; ?>, '<?php echo htmlspecialchars($niveau['libelle']); ?>')">
                                                <i class="fas fa-edit"></i> Modifier
                                            </button>
                                            <button class="btn btn-delete" onclick="confirmDeleteNiveau(<?php echo $niveau['id_niveau']; ?>)">
                                                <i class="fas fa-trash"></i> Supprimer
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div><br><br><br>

            <!-- Tab Formations -->
            <div id="formations" class="tab-content">

                <div class="search-container">
                    <input type="text" id="searchFormation" class="search-input" placeholder="Rechercher une formation...">
                    <button class="search-btn" onclick="searchFormation()"><i class="fas fa-search"></i></button>
                </div>
                <button class="add-btn" onclick="openAddFormationModal()">
                    <i class="fas fa-plus"></i> Ajouter une formation
                </button>

                <div class="card-container" id="formationsContainer">
                    <?php foreach ($formations as $formation): ?>
                        <div class="card">
                            <div class="card-header"><?php echo htmlspecialchars($formation['libelle']); ?></div>
                            <div class="card-body">
                                <!-- On peut mettre l'ID ainsi: <p>ID: <?php echo htmlspecialchars($formation['id_formation']); ?></p> -->
                                <p>Niveau: <?php
                                            $niveau_libelle = '';
                                            foreach ($niveaux as $n) {
                                                if ($n['id_niveau'] == $formation['id_niveau']) {
                                                    $niveau_libelle = $n['libelle'];
                                                    break;
                                                }
                                            }
                                            echo htmlspecialchars($niveau_libelle);
                                            ?></p>

                                <p>Entités associées:</p>
                                <div class="entite-list">
                                    <?php
                                    // Eliminer les doublons tout en conservant la date la plus récente
                                    $entites_uniques = [];
                                    foreach ($formation['entites'] as $entite) {
                                        $key = $entite['id'] . '-' . $entite['nom'];
                                        if (!isset($entites_uniques[$key])) {
                                            $entites_uniques[$key] = $entite;
                                        } else {
                                            // Si cette relation est plus récente que celle déjà enregistrée, on la remplace
                                            $existing_date = strtotime($entites_uniques[$key]['date_creation']);
                                            $current_date = strtotime($entite['date_creation']);
                                            if ($current_date > $existing_date) {
                                                $entites_uniques[$key] = $entite;
                                            }
                                        }
                                    }
                                    ?>

                                    <?php if (!empty($entites_uniques)): ?>
                                        <?php foreach ($entites_uniques as $entite): ?>
                                            <div class="entite-item">
                                                <div>
                                                    <span><?php echo htmlspecialchars($entite['type'] . ' - ' . $entite['nom']); ?></span><br>
                                                    <small class="text-muted">Ajouté le: <?php
                                                                                            echo !empty($entite['date_creation']) ?
                                                                                                htmlspecialchars(date('d/m/Y H:i', strtotime($entite['date_creation']))) :
                                                                                                'Date inconnue';
                                                                                            ?></small>
                                                </div>
                                                <button class="btn btn-sm btn-danger" onclick="confirmRemoveEntite(<?php echo $formation['id_formation']; ?>, <?php echo $entite['id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted">Aucune entité associée</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="actions-dropdown">
                                    <button class="actions-btn">
                                        <i class="fas fa-cog"></i> Actions
                                    </button>
                                    <div class="dropdown-content">
                                        <a href="#" onclick="openEditFormationModal(<?php echo $formation['id_formation']; ?>, '<?php echo htmlspecialchars($formation['libelle']); ?>', <?php echo $formation['id_niveau']; ?>)">Modifier</a>
                                        <a href="#" onclick="confirmDeleteFormation(<?php echo $formation['id_formation']; ?>)">Supprimer</a>
                                        <a href="#" onclick="openAffectFormationModal(<?php echo $formation['id_formation']; ?>)">Affecter à une autre entité</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>


            </div><br><br><br>
        </div>
    </div>
    </div>
    </div>

    <!-- Modals pour les niveaux -->

    <!-- Modal d'ajout de Niveau -->
    <div id="addNiveauModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Ajouter un niveau</h3>
                <button class="close-btn" onclick="closeModal('addNiveauModal')">&times;</button>
            </div>
            <form id="addNiveauForm" method="post">
                <input type="hidden" name="action_niveau" value="ajouter">
                <div class="form-group">
                    <label class="form-label required" for="libelle_niveau">Libellé du niveau</label>
                    <input type="text" class="form-control" id="libelle_niveau" name="libelle_niveau" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('addNiveauModal')">Annuler</button>
                    <button type="submit" class="btn btn-success">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de modification de Niveau -->
    <div id="editNiveauModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Modifier un niveau</h3>
                <button class="close-btn" onclick="closeModal('editNiveauModal')">&times;</button>
            </div>
            <form id="editNiveauForm" method="post">
                <input type="hidden" name="action_niveau" value="modifier">
                <input type="hidden" id="edit_id_niveau" name="id_niveau">
                <div class="form-group">
                    <label class="form-label required" for="edit_libelle_niveau">Libellé du niveau</label>
                    <input type="text" class="form-control" id="edit_libelle_niveau" name="libelle_niveau" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('editNiveauModal')">Annuler</button>
                    <button type="submit" class="btn btn-success">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de Confirmation de la Suppression d'un Niveau -->
    <div id="deleteNiveauModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirmer la suppression</h3>
                <button class="close-btn" onclick="closeModal('deleteNiveauModal')">&times;</button>
            </div>
            <form id="deleteNiveauForm" method="post">
                <input type="hidden" name="action_niveau" value="supprimer">
                <input type="hidden" id="delete_id_niveau" name="id_niveau">
                <p>Êtes-vous sûr de vouloir supprimer ce niveau ? Cette action est irréversible.</p>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="closeModal('deleteNiveauModal')">Annuler</button>
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modals pour les formations -->

    <!-- Modal d'ajout de Formation -->
    <div id="addFormationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Ajouter une formation</h3>
                <button class="close-btn" onclick="closeModal('addFormationModal')">&times;</button>
            </div>
            <form id="addFormationForm" method="post">
                <input type="hidden" name="action_formation" value="ajouter">
                <div class="form-group">
                    <label class="form-label required" for="libelle_formation">Libellé de la formation</label>
                    <input type="text" class="form-control" id="libelle_formation" name="libelle_formation" required>
                </div>
                <div class="form-group">
                    <label class="form-label required" for="id_niveau">Niveau</label>
                    <select class="form-control" id="id_niveau" name="id_niveau" required>
                        <option value="">Sélectionnez un niveau</option>
                        <?php foreach ($niveaux as $niveau): ?>
                            <option value="<?php echo $niveau['id_niveau']; ?>"><?php echo htmlspecialchars($niveau['libelle']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required" for="id_entite">Entité</label>
                    <select class="form-control" id="id_entite" name="id_entite" required>
                        <option value="">Sélectionnez une entité</option>
                        <?php foreach ($entites as $entite): ?>
                            <option value="<?php echo $entite['id_entite']; ?>"><?php echo htmlspecialchars($entite['type_entite'] . ' - ' . $entite['nom']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('addFormationModal')">Annuler</button>
                    <button type="submit" class="btn btn-success">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de modification de Formation -->
    <div id="editFormationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Modifier une formation</h3>
                <button class="close-btn" onclick="closeModal('editFormationModal')">&times;</button>
            </div>
            <form id="editFormationForm" method="post">
                <input type="hidden" name="action_formation" value="modifier">
                <input type="hidden" id="edit_id_formation" name="id_formation">
                <div class="form-group">
                    <label class="form-label required" for="edit_libelle_formation">Libellé de la formation</label>
                    <input type="text" class="form-control" id="edit_libelle_formation" name="libelle_formation" required>
                </div>
                <div class="form-group">
                    <label class="form-label required" for="edit_id_niveau">Niveau</label>
                    <select class="form-control" id="edit_id_niveau" name="id_niveau" required>
                        <option value="">Sélectionnez un niveau</option>
                        <?php foreach ($niveaux as $niveau): ?>
                            <option value="<?php echo $niveau['id_niveau']; ?>"><?php echo htmlspecialchars($niveau['libelle']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('editFormationModal')">Annuler</button>
                    <button type="submit" class="btn btn-success">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de Confirmation de la Suppression d'une Formation -->
    <div id="deleteFormationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirmer la suppression</h3>
                <button class="close-btn" onclick="closeModal('deleteFormationModal')">&times;</button>
            </div>
            <form id="deleteFormationForm" method="post">
                <input type="hidden" name="action_formation" value="supprimer">
                <input type="hidden" id="delete_id_formation" name="id_formation">
                <p>Êtes-vous sûr de vouloir supprimer cette formation ? Cette action est irréversible.</p>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="closeModal('deleteFormationModal')">Annuler</button>
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Affectation d'une Formation à une entité -->
    <div id="affectFormationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Affecter la formation à une entité</h3>
                <button class="close-btn" onclick="closeModal('affectFormationModal')">&times;</button>
            </div>
            <form id="affectFormationForm" method="post">
                <input type="hidden" name="action_formation" value="affecter">
                <input type="hidden" id="affect_id_formation" name="id_formation">
                <div class="form-group">
                    <label class="form-label required" for="affect_id_entite">Entité</label>
                    <select class="form-control" id="affect_id_entite" name="id_entite" required>
                        <option value="">Sélectionnez une entité</option>
                        <?php foreach ($entites as $entite): ?>
                            <option value="<?php echo $entite['id_entite']; ?>"><?php echo htmlspecialchars($entite['type_entite'] . ' - ' . $entite['nom']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('affectFormationModal')">Annuler</button>
                    <button type="submit" class="btn btn-success">Affecter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Confirmation du retrait d'une Entité -->
    <div id="removeEntiteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirmer le retrait</h3>
                <button class="close-btn" onclick="closeModal('removeEntiteModal')">&times;</button>
            </div>
            <form id="removeEntiteForm" method="post">
                <input type="hidden" name="action_formation" value="retirer">
                <input type="hidden" id="remove_id_formation" name="id_formation">
                <input type="hidden" id="remove_id_entite" name="id_entite">
                <p>Êtes-vous sûr de vouloir retirer cette formation de l'entité sélectionnée ?</p>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="closeModal('removeEntiteModal')">Annuler</button>
                    <button type="submit" class="btn btn-danger">Retirer</button>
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
        // Fonctions pour les onglets
        function openTab(tabName) {
            const tabContents = document.getElementsByClassName('tab-content');
            for (let i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }

            const tabButtons = document.getElementsByClassName('tab-btn');
            for (let i = 0; i < tabButtons.length; i++) {
                tabButtons[i].classList.remove('active');
            }

            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');
        }

        // Fonctions pour les modals
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Fonctions pour les niveaux
        function openAddNiveauModal() {
            document.getElementById('libelle_niveau').value = '';
            openModal('addNiveauModal');
        }

        function openEditNiveauModal(id, libelle) {
            document.getElementById('edit_id_niveau').value = id;
            document.getElementById('edit_libelle_niveau').value = libelle;
            openModal('editNiveauModal');
        }

        function confirmDeleteNiveau(id) {
            document.getElementById('delete_id_niveau').value = id;
            openModal('deleteNiveauModal');
        }

        function searchNiveau() {
            const searchTerm = document.getElementById('searchNiveau').value.toLowerCase();
            const rows = document.querySelectorAll('#niveauxContainer tr');

            rows.forEach(row => {
                const libelle = row.querySelector('td:first-child').textContent.toLowerCase();
                if (libelle.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Fonctions pour les formations
        function openAddFormationModal() {
            document.getElementById('libelle_formation').value = '';
            document.getElementById('id_niveau').value = '';
            document.getElementById('id_entite').value = '';
            openModal('addFormationModal');
        }

        function openEditFormationModal(id, libelle, id_niveau) {
            document.getElementById('edit_id_formation').value = id;
            document.getElementById('edit_libelle_formation').value = libelle;
            document.getElementById('edit_id_niveau').value = id_niveau;
            openModal('editFormationModal');
        }

        function confirmDeleteFormation(id) {
            document.getElementById('delete_id_formation').value = id;
            openModal('deleteFormationModal');
        }

        function openAffectFormationModal(id) {
            document.getElementById('affect_id_formation').value = id;
            document.getElementById('affect_id_entite').value = '';
            openModal('affectFormationModal');
        }

        function confirmRemoveEntite(id_formation, id_entite) {
            document.getElementById('remove_id_formation').value = id_formation;
            document.getElementById('remove_id_entite').value = id_entite;
            openModal('removeEntiteModal');
        }

        function searchFormation() {
            const searchTerm = document.getElementById('searchFormation').value.toLowerCase();
            const cards = document.querySelectorAll('#formationsContainer .card');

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


