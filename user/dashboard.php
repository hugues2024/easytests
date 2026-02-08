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

// Récupération des statistiques de base
$res = mysqli_query($conn, "SELECT 
    (SELECT COUNT(*) FROM epreuve WHERE id_statut_validation = 2) AS epreuves_validees,
    (SELECT COUNT(*) FROM corrige WHERE id_statut_validation = 2) AS corriges_valides");

$stats = mysqli_fetch_assoc($res);

// Récupération des entités
$res = mysqli_query($conn, "SELECT 
    COUNT(*) AS total_entites,
    SUM(CASE WHEN id_type_entite = 1 THEN 1 ELSE 0 END) AS facultes,
    SUM(CASE WHEN id_type_entite = 2 THEN 1 ELSE 0 END) AS ecoles,
    SUM(CASE WHEN id_type_entite = 3 THEN 1 ELSE 0 END) AS centres_formation
    FROM entite");

$entites = mysqli_fetch_assoc($res);

// Récupération des formations et matières
$res = mysqli_query($conn, "SELECT COUNT(*) AS total_formations FROM formation");
$formations = mysqli_fetch_assoc($res);

$res = mysqli_query($conn, "SELECT COUNT(*) AS total_matieres FROM matiere");
$matieres = mysqli_fetch_assoc($res);

// Récupération des statistiques utilisateurs
$total_utilisateurs = 0;
$utilisateurs_actifs = 0;
$utilisateurs_inactifs = 0;

if ($user_info['role_libelle'] === 'admin' || $user_info['role_libelle'] === 'moderateur') {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total_utilisateurs FROM utilisateur");
    $result = mysqli_fetch_assoc($res);
    $total_utilisateurs = $result['total_utilisateurs'];

    if ($user_info['role_libelle'] === 'admin') {
        $res = mysqli_query($conn, "SELECT 
            SUM(CASE WHEN statut_profil = 'actif' THEN 1 ELSE 0 END) AS utilisateurs_actifs,
            SUM(CASE WHEN statut_profil = 'inactif' THEN 1 ELSE 0 END) AS utilisateurs_inactifs
            FROM utilisateur");
        $result = mysqli_fetch_assoc($res);
        $utilisateurs_actifs = $result['utilisateurs_actifs'];
        $utilisateurs_inactifs = $result['utilisateurs_inactifs'];
    }
}

// Statistiques et données réservées spécialement pour l'administrateur
$admin_stats = [];
$recent_activities = [];
$pending_validations = [];

if ($user_info['role_libelle'] === 'admin') {
    // Statistiques avancées pour admin
    $res = mysqli_query($conn, "SELECT 
        (SELECT COUNT(*) FROM epreuve WHERE id_statut_validation = 1) AS epreuves_en_attente,
        (SELECT COUNT(*) FROM corrige WHERE id_statut_validation = 1) AS corriges_en_attente");

    $admin_stats = mysqli_fetch_assoc($res);

    // Dernières activités
    $res = mysqli_query($conn, "(
        SELECT 'epreuve' as type, id_epreuve as id, e.date_publication as date, 
               CONCAT('Épreuve publiée - ', m.libelle) as description
        FROM epreuve e JOIN matiere m ON e.id_matiere = m.id_matiere
        ORDER BY e.date_publication DESC LIMIT 3
    ) UNION (
        SELECT 'corrige' as type, id_corrige as id, c.date_publication as date,
               CONCAT('Corrigé publié - ', m.libelle) as description
        FROM corrige c JOIN epreuve e ON c.id_epreuve = e.id_epreuve
        JOIN matiere m ON e.id_matiere = m.id_matiere
        ORDER BY c.date_publication DESC LIMIT 3
    ) ORDER BY date DESC LIMIT 5");
    $recent_activities = mysqli_fetch_all($res, MYSQLI_ASSOC);

    // Validations en attente
    $res = mysqli_query($conn, "(
        SELECT 'epreuve' as type, e.id_epreuve as id, e.date_publication as date, 
               CONCAT('Épreuve en attente - ', m.libelle) as description
        FROM epreuve e JOIN matiere m ON e.id_matiere = m.id_matiere
        WHERE e.id_statut_validation = 1
        ORDER BY e.date_publication DESC LIMIT 3
    ) UNION (
        SELECT 'corrige' as type, c.id_corrige as id, c.date_publication as date,
               CONCAT('Corrigé en attente - ', m.libelle) as description
        FROM corrige c JOIN epreuve e ON c.id_epreuve = e.id_epreuve
        JOIN matiere m ON e.id_matiere = m.id_matiere
        WHERE c.id_statut_validation = 1
        ORDER BY c.date_publication DESC LIMIT 3
    ) ORDER BY date DESC LIMIT 5");
    $pending_validations = mysqli_fetch_all($res, MYSQLI_ASSOC);
}
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
    <link rel="icon" href="logo.png" type="image/x-icon">
    <title>EASYTESTS - Tableau de bord</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="Tableau de bord Easytest" />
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

        .welcome-banner {
            background: linear-gradient(135deg, #FFFFFF, #FDF9F6);
            padding: 15px 25px;
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .welcome-banner h1 {
            font-size: 1.5rem;
            color: #F5A425;
            margin: 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            border-top: 4px solid;
        }

        .stat-card.publications {
            border-top-color: #4CAF50;
        }

        .stat-card.entites {
            border-top-color: #2196F3;
        }

        .stat-card.formations {
            border-top-color: #9C27B0;
        }

        .stat-card.matieres {
            border-top-color: #FF9800;
        }

        .stat-card.utilisateurs {
            border-top-color: #FF5722;
        }

        .stat-card h3 {
            margin-top: 0;
            color: #555;
            font-size: 1.1rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
            margin: 10px 0;
        }

        .stat-details {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        .stat-detail {
            background: #f5f5f5;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .stat-detail span {
            font-weight: bold;
        }

        .publications .stat-detail span {
            color: #4CAF50;
        }

        .entites .stat-detail span {
            color: #2196F3;
        }

        .formations .stat-detail span {
            color: #9C27B0;
        }

        .matieres .stat-detail span {
            color: #FF9800;
        }

        .utilisateurs .stat-detail span {
            color: #FF5722;
        }

        .admin-section {
            background: rgba(255, 255, 255, 0.9);
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid #F5A425;
        }

        .activity-card,
        .validation-card {
            flex: 1;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
        }

        .activity-card h4,
        .validation-card h4 {
            font-size: 1.2rem;
            margin-bottom: 15px;
        }

        .btn-sm {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .row {
                flex-direction: column;
                gap: 20px;
            }
        }
    </style>
</head>

<body>
    <?php require_once "../includes/navbar.php" ?>
    <?php require_once "../includes/header.php" ?>

    <div class="pc-container">
        <div class="pc-content">

            <div class="welcome-banner">
                <h1>
                    <?php
                    if ($user_info['role_libelle'] === 'moderateur') {
                        echo 'Bonjour Modérateur';
                    } elseif ($user_info['role_libelle'] === 'admin') {
                        echo 'Bonjour Cher Administrateur';
                    } else {
                        echo 'Bonjour, ' . htmlspecialchars($user_info['nom_display']);
                    }
                    ?>
                </h1>
            </div>

            <!-- Grille de statistiques -->
            <div class="stats-grid">
                <!-- Publications -->
                <div class="stat-card publications">
                    <h3>Publications sur la plateforme</h3>
                    <div class="stat-value">Total: <?= $stats['epreuves_validees'] + $stats['corriges_valides'] ?></div>
                    <div class="stat-details">
                        <div class="stat-detail">Épreuves: <span><?= $stats['epreuves_validees'] ?></span></div>
                        <div class="stat-detail">Corrigés: <span><?= $stats['corriges_valides'] ?></span></div>
                    </div>
                </div>

                <!-- Entités -->
                <div class="stat-card entites">
                    <h3>Entités présentes sur la plateforme</h3>
                    <div class="stat-value">Total: <?= $entites['total_entites'] ?></div>
                    <div class="stat-details">
                        <div class="stat-detail">Facultés: <span><?= $entites['facultes'] ?></span></div>
                        <div class="stat-detail">Écoles: <span><?= $entites['ecoles'] ?></span></div>
                        <div class="stat-detail">Centres: <span><?= $entites['centres_formation'] ?></span></div>
                    </div>
                </div>

                <!-- Formations -->
                <div class="stat-card formations">
                    <h3>Formations concernées</h3>
                    <div class="stat-value">Total: <?= $formations['total_formations'] ?></div>
                    <div class="stat-detail">Informatique de Gestion, <br> Comptabilité et Finances, <br> Sciences des plantes, <br> Bureatique, </span></div>
                    <div class="stat-detail">...</span></div>
                </div>

                <!-- Matières -->
                <div class="stat-card matieres">
                    <h3>Matières</h3>
                    <div class="stat-value">Total: <?= $matieres['total_matieres'] ?></div>
                </div>

                <!-- Utilisateurs (réservé seulement pour admin et modérateur) -->
                <?php if ($user_info['role_libelle'] === 'admin' || $user_info['role_libelle'] === 'moderateur'): ?>
                    <div class="stat-card utilisateurs">
                        <h3>Utilisateurs de la plateforme</h3>
                        <div class="stat-value">Total: <?= $total_utilisateurs ?></div>
                        <div class="stat-details">
                            <?php if ($user_info['role_libelle'] === 'admin'): ?>
                                <div class="stat-detail">Actifs: <span><?= $utilisateurs_actifs ?></span></div>
                                <div class="stat-detail">Inactifs: <span><?= $utilisateurs_inactifs ?></span></div>
                            <?php else: ?>
                                <div class="stat-detail">Tous utilisateurs</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Cette section est spécialement admin -->
            <?php if ($user_info['role_libelle'] === 'admin'): ?>
                <div class="admin-section">
                    <h2 style="color: #F5A425; border-bottom: 2px solid #F5A425; padding-bottom: 10px; margin-bottom: 20px;">
                        <i class="fas fa-shield-alt me-2"></i> Administration
                    </h2>

                    <!-- Autres Statistiques -->
                    <div class="stats-grid" style="margin-bottom: 30px;">
                        <div class="stat-card" style="border-top-color: #E91E63;">
                            <h3>Validations en attente</h3>
                            <div class="stat-value">Total: <?= $admin_stats['epreuves_en_attente'] + $admin_stats['corriges_en_attente'] ?></div>
                            <div class="stat-details">
                                <div class="stat-detail">Épreuves: <span><?= $admin_stats['epreuves_en_attente'] ?></span></div>
                                <div class="stat-detail">Corrigés: <span><?= $admin_stats['corriges_en_attente'] ?></span></div>
                            </div>
                            <a href="../admin/gestion_publication.php" class="btn btn-sm btn-danger mt-2" style="width: 100%;">
                                Gérer les validations
                            </a>
                        </div>

                        <div class="stat-card" style="border-top-color: #607D8B;">
                            <h3>Utilisateurs inactifs</h3>
                            <div class="stat-value"><?= $utilisateurs_inactifs ?></div>
                            <div class="stat-detail">Comptes désactivés</div>
                            <a href="gerer_comptes.php" class="btn btn-sm btn-secondary mt-2" style="width: 100%;">
                                Gérer les utilisateurs
                            </a>
                        </div>
                    </div>

                    <!-- Activités récentes et validations en attente -->
                    <div class="row" style="display: flex; gap: 20px; margin-bottom: 30px;">
                        <div class="activity-card">
                            <h4 style="color: #4CAF50; margin-top: 0;">
                                <i class="fas fa-history me-2"></i> Dernières activités
                            </h4>
                            <ul style="list-style: none; padding: 0;">
                                <?php foreach ($recent_activities as $activity): ?>
                                    <li style="padding: 8px 0; border-bottom: 1px solid #eee;">
                                        <small style="color: #888;"><?= date('d/m/Y H:i', strtotime($activity['date'])) ?></small><br>
                                        <?= htmlspecialchars($activity['description']) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="validation-card">
                            <h4 style="color: #FF5722; margin-top: 0;">
                                <i class="fas fa-clock me-2"></i> Validations en attente
                            </h4>
                            <ul style="list-style: none; padding: 0;">
                                <?php foreach ($pending_validations as $validation): ?>
                                    <li style="padding: 8px 0; border-bottom: 1px solid #eee;">
                                        <small style="color: #888;"><?= date('d/m/Y H:i', strtotime($validation['date'])) ?></small><br>
                                        <?= htmlspecialchars($validation['description']) ?>
                                        <a href="../admin/valider_<?= $validation['type'] ?>.php?id=<?= $validation['id'] ?>" class="btn btn-sm btn-warning" style="float: right; padding: 0 8px;">
                                            Voir
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                                <?php if (empty($pending_validations)): ?>
                                    <li style="padding: 8px 0; color: #888;">
                                        Aucune validation en attente
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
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