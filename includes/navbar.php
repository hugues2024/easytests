<?php
// Assurez-vous que la session est démarrée pour accéder aux informations de rôle
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Récupérer le rôle de l'utilisateur depuis la session
$user_role = isset($_SESSION['user_data']['role_libelle']) ? $_SESSION['user_data']['role_libelle'] : 'user';

// --- Base de la navigation pour tous les utilisateurs ('user') ---
$pages_nav = [
    'navigation_section' => [
        'type' => 'caption',
        'title' => 'Naviguation'
    ],
    'dashboard' => [
        'url' => 'dashboard.php',
        'title' => 'Accueil Dashboard',
        'icon' => 'home',
        'type' => 'item'
    ],
    'profil' => [
        'url' => 'profil.php',
        'title' => 'Profil',
        'icon' => 'user',
        'type' => 'item'
    ],
    'parcourir_epreuves' => [
        'url' => 'parcourir_epreuves.php',
        'title' => 'Parcourir épreuves',
        'icon' => 'book-open',
        'type' => 'item'
    ],
    'gestion_epreuves' => [
        'url' => 'gerer_epreuves.php',
        'title' => 'Gestion épreuves',
        'icon' => 'edit-3',
        'type' => 'item'
    ],
    'gestion_corriges' => [
        'url' => 'gerer_corriges.php',
        'title' => 'Gestion corrigés',
        'icon' => 'check-square',
        'type' => 'item'
    ],
    'gestion_favoris' => [
        'url' => 'gestion_favoris.php',
        'title' => 'Gestion favoris',
        'icon' => 'save',
        'type' => 'item'
    ],
    'contacter_probleme' => [
        'url' => 'mailto:quenumdaniel32@gmail.com?subject=Problème%20depuis%20NOTRE%20ECOLE',
        'title' => 'Signaler un problème',
        'icon' => 'help-circle',
        'type' => 'item'
    ]
];

// --- Ajouter les éléments spécifiques au rôle de 'moderateur' et 'admin' ---
if ($user_role === 'moderateur' || $user_role === 'admin') {
    $moderator_specific_items = [
        'gestion_publication' => [
            'url' => 'gestion_publication.php',
            'title' => 'Gestion publications',
            'icon' => 'check-circle',
            'type' => 'item'
        ],
        'notifications' => [
            'url' => 'notifications.php',
            'title' => 'Notifications',
            'icon' => 'bell',
            'type' => 'item'
        ]
    ];

    $new_pages_nav = [];
    foreach ($pages_nav as $key => $item) {
        $new_pages_nav[$key] = $item;
        if ($key === 'profil') {
            foreach ($moderator_specific_items as $mod_key => $mod_item) {
                $new_pages_nav[$mod_key] = $mod_item;
            }
        }
    }
    $pages_nav = $new_pages_nav;
}

// --- Ajouter les éléments spécifiques au rôle 'admin' ---
if ($user_role === 'admin') {
    $admin_specific_items = [
        'gestion_comptes' => [
            'url' => 'gerer_comptes.php',
            'title' => 'Gestion des comptes',
            'icon' => 'users',
            'type' => 'item'
        ],
        'gestion_entite' => [
            'url' => 'gerer_type_et_entite.php',
            'title' => 'Gestion Type-entités et Entités',
            'icon' => 'grid',
            'type' => 'item'
        ],
        'gestion_niveau' => [
            'url' => 'gerer_niveau_formation.php',
            'title' => 'Gestion Niveau et Formation',
            'icon' => 'award',
            'type' => 'item'
        ],
        'gestion_matiere' => [
            'url' => 'gerer_matiere.php',
            'title' => 'Gestion Matière',
            'icon' => 'clipboard',
            'type' => 'item'
        ]
    ];
    
    $pages_nav = array_merge($pages_nav, $admin_specific_items);
}

function estSurPage($pageUrl) {
    $current_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $current_path = ltrim($current_path, '/');
    $pageUrl = ltrim($pageUrl, '/');

    if ($pageUrl === 'dashboard.php' && ($current_path === '' || $current_path === 'dashboard.php')) {
        return true;
    }

    return $current_path === $pageUrl;
}

function genererNavItems($items, $parentClass = 'pc-navbar') {
    echo '<ul class="' . htmlspecialchars($parentClass) . '">';
    foreach ($items as $key => $item) {
        $li_class = 'pc-item';
        $link_class = 'pc-link';

        if (isset($item['type'])) {
            if ($item['type'] === 'caption') {
                echo '<li class="pc-item pc-caption">';
                echo '<h5 style="color: white;">' . htmlspecialchars($item['title']) . '</h5>';
                echo '<br>';
                if (isset($item['icon'])) {
                    echo '<i data-feather="' . htmlspecialchars($item['icon']) . '"></i>';
                }
                echo '</li>';
                echo '<li class="pc-item"><div style="height: 10px;"></div></li>';
                continue;
            }
            if (isset($item['url']) && estSurPage($item['url'])) {
                $li_class .= ' active';
            }
        }

        echo '<li class="' . htmlspecialchars($li_class) . '">';
        echo '<a href="' . htmlspecialchars($item['url']) . '" class="' . htmlspecialchars($link_class) . '"' . (isset($item['target']) ? ' target="' . htmlspecialchars($item['target']) . '"' : '') . '>';

        if (isset($item['icon'])) {
            echo '<span class="pc-micon">';
            echo '<i data-feather="' . htmlspecialchars($item['icon']) . '"></i>';
            echo '</span>';
        }

        echo '<span class="pc-mtext" ;">' . htmlspecialchars($item['title']) . '</span>';
        echo '</a>';
        echo '</li>';
    }
    echo '</ul>';
    if ($parentClass === 'pc-navbar') {
        echo '<br><br><br><br><br>';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Navigation du Tableau de Bord</title>
    <style>
        .navbar-content {
            overflow-x: auto;
            white-space: nowrap;
        }
        .navbar-content::-webkit-scrollbar {
            height: 5px;
        }
        .navbar-content::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        .navbar-content::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        .navbar-content::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        .pc-mtext {
            display: inline-block;
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        @media (min-width: 768px) {
            .pc-mtext {
                max-width: none;
                white-space: normal;
            }
        }
    </style>
</head>

<body>
    <nav class="pc-sidebar">
        <div class="navbar-wrapper"><br><br>
            <div class="m-header flex items-center py-4 px-6 h-header-height">
                <a href="../index.php" class="b-brand flex items-center gap-3">
                    <img src="logo.png" alt="logo" />
                </a>
            </div><br>
            <div class="navbar-content h-[calc(100vh_-_74px)] py-2.5" style="overflow-x: auto;">
                <?php genererNavItems($pages_nav); ?>
            </div>
        </div>
    </nav>
    <script src="../assets/js/feather.min.js"></script>
    <script>
        feather.replace();
    </script>
</body>

</html>