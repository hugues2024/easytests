<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['loggedin'])) {
    header('Location: ../login.php');
    exit;
}

$user_info = $_SESSION['user_data'];
$role = $user_info['role_libelle'];
$user_id = $user_info['id'];

// Récupérer les filtres 
$action_filter = isset($_GET['action_filter']) && $_GET['action_filter'] !== '' ? intval($_GET['action_filter']) : null;
$type_filter = isset($_GET['type_filter']) && $_GET['type_filter'] !== '' ? $_GET['type_filter'] : null;

// Construire la requête selon le rôle
if ($role === 'moderateur') {
    // Pour le modérateur, on filtre sur les actions spécifiques
    $actions_filter = "AND ge.id_action IN (1,3,4,9,10)";
    $actions_filter_corrige = "AND gc.id_action IN (1,3,4,9,10)";
} else {
    // Pour l'admin, on affiche tout
    $actions_filter = "";
    $actions_filter_corrige = "";
}

// Ajouter les filtres utilisateur
if ($action_filter !== null) {
    $actions_filter .= " AND ge.id_action = $action_filter";
    $actions_filter_corrige .= " AND gc.id_action = $action_filter";
}

// Construire la requête de base
$query_epreuve = "
    SELECT 
        ge.id_gestion_epreuve as id,
        'epreuve' as type,
        ge.id_action,
        a.libelle_action as action,
        ge.date_action,
        COALESCE(ad.username, mo.username, us.nom) as user_nom,
        COALESCE(us.prenom, '') as user_prenom,
        e.id_epreuve as item_id,
        m.libelle as matiere,
        e.id_statut_validation,
        e.motif,
        e.id_moderateur,
        e.id_administrateur,
        validateur.username as validateur_nom,
        validateur.prenom as validateur_prenom,
        us.nom as auteur_nom,
        us.prenom as auteur_prenom
    FROM gestion_epreuve ge
    JOIN action a ON ge.id_action = a.id_action
    LEFT JOIN administrateur ad ON ge.id_administrateur = ad.id_administrateur
    LEFT JOIN moderateur mo ON ge.id_moderateur = mo.id_moderateur
    LEFT JOIN utilisateur us ON ge.id_utilisateur = us.id_utilisateur
    JOIN epreuve e ON ge.id_epreuve = e.id_epreuve
    JOIN matiere m ON e.id_matiere = m.id_matiere
    LEFT JOIN (
        SELECT id_administrateur as id, username, '' as prenom FROM administrateur
        UNION SELECT id_moderateur as id, username, '' as prenom FROM moderateur
    ) validateur ON (e.id_administrateur = validateur.id OR e.id_moderateur = validateur.id)
    WHERE 1=1 $actions_filter
";

$query_corrige = "
    SELECT 
        gc.id_gestion_corrige as id,
        'corrige' as type,
        gc.id_action,
        a.libelle_action as action,
        gc.date_action,
        COALESCE(ad.username, mo.username, us.nom) as user_nom,
        COALESCE(us.prenom, '') as user_prenom,
        c.id_corrige as item_id,
        m.libelle as matiere,
        c.id_statut_validation,
        c.motif,
        c.id_moderateur,
        c.id_administrateur,
        validateur.username as validateur_nom,
        validateur.prenom as validateur_prenom,
        us.nom as auteur_nom,
        us.prenom as auteur_prenom
    FROM gestion_corrige gc
    JOIN action a ON gc.id_action = a.id_action
    LEFT JOIN administrateur ad ON gc.id_administrateur = ad.id_administrateur
    LEFT JOIN moderateur mo ON gc.id_moderateur = mo.id_moderateur
    LEFT JOIN utilisateur us ON gc.id_utilisateur = us.id_utilisateur
    JOIN corrige c ON gc.id_corrige = c.id_corrige
    JOIN epreuve e ON c.id_epreuve = e.id_epreuve
    JOIN matiere m ON e.id_matiere = m.id_matiere
    LEFT JOIN (
        SELECT id_administrateur as id, username, '' as prenom FROM administrateur
        UNION SELECT id_moderateur as id, username, '' as prenom FROM moderateur
    ) validateur ON (c.id_administrateur = validateur.id OR c.id_moderateur = validateur.id)
    WHERE 1=1 $actions_filter_corrige
";

// Assembler la requête selon le filtre de type
if ($type_filter === 'epreuve') {
    $query = "SELECT * FROM ($query_epreuve) AS notifications ORDER BY date_action DESC LIMIT 50";
} elseif ($type_filter === 'corrige') {
    $query = "SELECT * FROM ($query_corrige) AS notifications ORDER BY date_action DESC LIMIT 50";
} else {
    $query = "
        SELECT * FROM (
            ($query_epreuve)
            UNION ALL
            ($query_corrige)
        ) AS notifications
        ORDER BY date_action DESC
        LIMIT 50
    ";
}

$result = mysqli_query($conn, $query);
if (!$result) {
    die("Erreur dans la requête SQL: " . mysqli_error($conn));
}
$notifications = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
    <link rel="icon" href="logo.png" type="image/x-icon">
    <title>EASYTESTS - Notifications</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="Notifications Easytest" />
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css" id="main-style-link" />
    <style>
        .notifications-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        .notification-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #F5A425;
        }

        .notification-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .notification-action {
            font-weight: bold;
            color: #F5A425;
        }

        .notification-date {
            color: #777;
            font-size: 0.9em;
        }

        .notification-content {
            color: #333;
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .notification-details {
            font-size: 0.9em;
            color: #555;
            background: #f8f8f8;
            padding: 10px;
            border-radius: 5px;
            margin-top: 8px;
        }

        .notification-matiere {
            font-weight: bold;
            color: #333;
        }

        .notification-motif {
            color: #d9534f;
            font-style: italic;
            margin-top: 5px;
            padding: 5px;
            background: #fdf2f2;
            border-left: 3px solid #d9534f;
        }

        .notification-validation {
            color: #5cb85c;
            font-style: italic;
            margin-top: 5px;
        }

        .no-notifications {
            text-align: center;
            padding: 40px;
            color: #777;
        }

        .filter-container {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .filter-select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: white;
        }

        .filter-btn {
            padding: 8px 16px;
            background: #F5A425;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .filter-btn:hover {
            background: #e89413;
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
                                <h5 class="m-b-10" style="font-weight: bold; color: #000;">Notifications</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="notifications-container">
                <!-- Filtres -->
                <div class="filter-container">
                    <form method="GET" action="">
                        <select name="action_filter" class="filter-select">
                            <option value="">Toutes les actions</option>
                            <option value="1" <?= (isset($_GET['action_filter']) && $_GET['action_filter'] == '1') ? 'selected' : '' ?>>Publier</option>
                            <option value="3" <?= (isset($_GET['action_filter']) && $_GET['action_filter'] == '3') ? 'selected' : '' ?>>Supprimer</option>
                            <option value="4" <?= (isset($_GET['action_filter']) && $_GET['action_filter'] == '4') ? 'selected' : '' ?>>Remplacer</option>
                            <option value="9" <?= (isset($_GET['action_filter']) && $_GET['action_filter'] == '9') ? 'selected' : '' ?>>Valider</option>
                            <option value="10" <?= (isset($_GET['action_filter']) && $_GET['action_filter'] == '10') ? 'selected' : '' ?>>Rejeter</option>
                        </select>

                        <select name="type_filter" class="filter-select">
                            <option value="">Tous les types</option>
                            <option value="epreuve" <?= (isset($_GET['type_filter']) && $_GET['type_filter'] == 'epreuve') ? 'selected' : '' ?>>Épreuves</option>
                            <option value="corrige" <?= (isset($_GET['type_filter']) && $_GET['type_filter'] == 'corrige') ? 'selected' : '' ?>>Corrigés</option>
                        </select>

                        <button type="submit" class="filter-btn">Filtrer</button>
                        <a href="?" class="filter-btn" style="text-decoration: none; background: #6c757d;">Réinitialiser</a>
                    </form>
                </div>

                <?php if (!empty($notifications)): ?>
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-card">
                            <div class="notification-header">
                                <span class="notification-action">
                                    <?= htmlspecialchars(ucfirst($notification['action'])) ?>
                                </span>
                                <span class="notification-date">
                                    <?= date('d/m/Y H:i', strtotime($notification['date_action'])) ?>
                                </span>
                            </div>
                            <div class="notification-content">
                                <?php if ($notification['id_action'] == 9): // Action Valider 
                                ?>
                                    <?= htmlspecialchars($notification['validateur_nom'] ?? 'Validateur') ?>
                                    a <?= htmlspecialchars($notification['action'] ?? 'validé') ?>
                                    <?= ($notification['type'] === 'epreuve') ? 'une épreuve' : 'un corrigé' ?>
                                    de <?= htmlspecialchars($notification['auteur_nom'] ?? 'Auteur') ?>
                                    <?= !empty($notification['auteur_prenom']) ? ' ' . htmlspecialchars($notification['auteur_prenom']) : '' ?>
                                    <span class="notification-matiere">**en <?= htmlspecialchars($notification['matiere'] ?? 'Matière') ?>**</span>
                                <?php elseif ($notification['id_action'] == 10): // Action Rejeter 
                                ?>
                                    <?= htmlspecialchars($notification['validateur_nom'] ?? 'Validateur') ?>
                                    a <?= htmlspecialchars($notification['action'] ?? 'rejeté') ?>
                                    <?= ($notification['type'] === 'epreuve') ? 'une épreuve' : 'un corrigé' ?>
                                    de <?= htmlspecialchars($notification['auteur_nom'] ?? 'Auteur') ?>
                                    <?= !empty($notification['auteur_prenom']) ? ' ' . htmlspecialchars($notification['auteur_prenom']) : '' ?>
                                    <span class="notification-matiere">**en <?= htmlspecialchars($notification['matiere'] ?? 'Matière') ?>**</span>
                                <?php else: ?>
                                    <?= htmlspecialchars($notification['user_nom'] ?? 'Utilisateur') ?>
                                    <?= !empty($notification['user_prenom']) ? ' ' . htmlspecialchars($notification['user_prenom']) : '' ?>
                                    a <?= htmlspecialchars($notification['action'] ?? 'effectué une action sur') ?>
                                    <?= ($notification['type'] === 'epreuve') ? 'une épreuve' : 'un corrigé' ?>
                                    <span class="notification-matiere">en <?= htmlspecialchars($notification['matiere'] ?? 'Matière') ?></span>
                                <?php endif; ?>
                            </div>

                            <?php if ($notification['id_action'] == 9): // Validation 
                            ?>
                                <div class="notification-validation">
                                    Validé par <?= htmlspecialchars($notification['validateur_nom'] ?? 'Validateur') ?>
                                </div>
                            <?php elseif ($notification['id_action'] == 10): // Rejet 
                            ?>
                                <div class="notification-motif">
                                    <strong>Rejeté par <?= htmlspecialchars($notification['validateur_nom'] ?? 'Validateur') ?></strong><br>
                                    Motif: <?= !empty($notification['motif']) ? htmlspecialchars($notification['motif']) : 'Aucun motif spécifié' ?>
                                </div>
                            <?php endif; ?>

                            <div class="notification-details">
                                Type: <?= ($notification['type'] === 'epreuve') ? 'Épreuve' : 'Corrigé' ?>
                                |<!--  ID: <?= htmlspecialchars($notification['item_id'] ?? 'N/A') ?> -->
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-notifications">
                        <i class="fas fa-bell-slash fa-2x"></i>
                        <p>Aucune notification disponible</p>
                    </div>
                <?php endif; ?>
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
</body>

</html>


