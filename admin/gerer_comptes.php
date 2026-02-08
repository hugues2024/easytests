<?php
session_start();

if (!isset($_SESSION['loggedin'])) {
    exit;
}

$user_info = $_SESSION['user_data'];

?>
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

    <style>
        body {
            background-color: #F8F5F1;
            color: #333333;
        }

        .pc-container {
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.08);
            border-radius: 10px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f5a425;
            color: white;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .bg-success {
            background-color: #28a745;
        }

        .bg-danger {
            background-color: #dc3545;
        }

        .dropdown-menu {
            min-width: auto;
        }

        #searchInput {
            border-radius: 20px 0 0 20px;
        }

        #searchButton {
            border-radius: 0 20px 20px 0;
        }

        .action-modal {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
            z-index: 1050;
            width: 400px;
            max-width: 90%;
        }

        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1040;
        }

        .modal-title {
            font-weight: 600;
            color: #333;
        }

        .modal-body {
            padding: 20px 0;
            margin: 20px 0;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
    </style>
</head>

<body>

    <?php require_once "../includes/navbar.php" ?>
    <?php require_once "../includes/header.php" ?>

    <div class="pc-container">
        <div class="pc-content">
            <!-- Titre et barre de recherche -->
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h1 class="mb-3">Gestion des comptes</h1>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group mb-3">
                                <input type="text" id="searchInput" class="form-control" placeholder="Rechercher un utilisateur...">
                                <button class="btn btn-primary" type="button" id="searchButton">
                                    <i class="fas fa-search">&#128269;</i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tableau des comptes -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="accountsTable">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Email</th>
                                    <th>Rôle</th>
                                    <th>Date d'inscription</th>
                                    <th>Nombre de Publications</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                require_once '../includes/db.php';

                                // Requête pour récupérer tous les utilisateurs avec leur nombre de publications valides
                                $users_query = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.date_inscription, 
                                           r.libelle as role, 
                                           (SELECT COUNT(*) FROM gestion_epreuve ge 
                                            JOIN epreuve e ON ge.id_epreuve = e.id_epreuve 
                                            WHERE ge.id_utilisateur = u.id_utilisateur 
                                            AND ge.id_action = 1 
                                            AND e.id_statut_validation = 2) +
                                           (SELECT COUNT(*) FROM gestion_corrige gc 
                                            JOIN corrige c ON gc.id_corrige = c.id_corrige 
                                            WHERE gc.id_utilisateur = u.id_utilisateur 
                                            AND gc.id_action = 1 
                                            AND c.id_statut_validation = 2) as publications_count,
                                           u.statut_profil
                                           FROM utilisateur u
                                           JOIN role r ON u.id_role = r.id_role
                                           ORDER BY u.date_inscription DESC";
                                $users_result = mysqli_query($conn, $users_query);

                                // Requête pour récupérer le modérateur
                                $mods_query = "SELECT m.id_moderateur as id_utilisateur, m.username as nom, '' as prenom, 
                                          m.email, '' as date_inscription, r.libelle as role, 0 as publications_count
                                          FROM moderateur m
                                          JOIN role r ON m.id_role = r.id_role
                                          ORDER BY m.id_moderateur";
                                $mods_result = mysqli_query($conn, $mods_query);

                                // Afficher les utilisateurs
                                while ($user = mysqli_fetch_assoc($users_result)) {
                                    echo '<tr>';
                                    echo '<td>' . htmlspecialchars($user['nom']) . '</td>';
                                    echo '<td>' . htmlspecialchars($user['prenom']) . '</td>';
                                    echo '<td>' . htmlspecialchars($user['email']) . '</td>';
                                    echo '<td>' . htmlspecialchars($user['role']) . '</td>';
                                    echo '<td>' . date('d/m/Y H:i', strtotime($user['date_inscription'])) . '</td>';
                                    echo '<td>' . $user['publications_count'] . '</td>';

                                    $status = $user['statut_profil'] ?? 'actif';
                                    $badgeClass = $status === 'actif' ? 'bg-success' : 'bg-danger';
                                    echo '<td><span class="badge ' . $badgeClass . '">' . ucfirst($status) . '</span></td>';

                                    echo '<td>
                                        <button class="btn btn-sm btn-secondary user-action" 
                                                data-id="' . $user['id_utilisateur'] . '" 
                                                data-status="' . $status . '">
                                            Actions
                                        </button>
                                      </td>';
                                    echo '</tr>';
                                }

                                // Afficher le modérateur (sans actions)
                                while ($mod = mysqli_fetch_assoc($mods_result)) {
                                    echo '<tr>';
                                    echo '<td>' . htmlspecialchars($mod['nom']) . '</td>';
                                    echo '<td>' . htmlspecialchars($mod['prenom']) . '</td>';
                                    echo '<td>' . htmlspecialchars($mod['email']) . '</td>';
                                    echo '<td>' . htmlspecialchars($mod['role']) . '</td>';
                                    echo '<td>N/A</td>';
                                    echo '<td>0</td>';
                                    echo '<td><span class="badge bg-success">Actif</span></td>';
                                    echo '<td>-</td>';
                                    echo '</tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour les actions -->
    <div id="actionModal" style="display: none;">
        <div class="action-modal">
            <div class="modal-header">
                <h5 class="modal-title">Actions sur l'utilisateur</h5>
            </div>
            <div class="modal-body">
                <div class="action-buttons">
                    <button type="button" class="btn btn-warning toggle-status-btn">
                        <i class="fas fa-power-off"></i> <span id="toggleStatusText">Activer/Désactiver</span>
                    </button>
                    <button type="button" class="btn btn-danger delete-user-btn">
                        <i class="fas fa-trash-alt"></i> Supprimer
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelAction">Annuler</button>
            </div>
        </div>
        <div class="modal-backdrop"></div>
    </div>

    <style>
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: space-between;
        }

        .action-buttons .btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 10px;
        }

        .action-modal {
            width: 450px;
            max-width: 95%;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <?php require_once "../includes/footer.php" ?>

    <script src="assets/js/plugins/simplebar.min.js"></script>
    <script src="assets/js/plugins/popper.min.js"></script>
    <script src="assets/js/icon/custom-icon.js"></script>
    <script src="assets/js/plugins/feather.min.js"></script>
    <script src="assets/js/component.js"></script>
    <script src="assets/js/theme.js"></script>
    <script src="assets/js/script.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Définition des Variables
            let currentUserId = null;
            let currentStatus = null;
            const actionModal = document.getElementById('actionModal');
            const modalBackdrop = actionModal.querySelector('.modal-backdrop');
            const cancelBtn = document.getElementById('cancelAction');
            const toggleStatusBtn = document.querySelector('.toggle-status-btn');
            const deleteUserBtn = document.querySelector('.delete-user-btn');
            const toggleStatusText = document.getElementById('toggleStatusText');

            // Gestion des clics sur les boutons Actions
            document.querySelectorAll('.user-action').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    currentUserId = this.getAttribute('data-id');
                    currentStatus = this.getAttribute('data-status');

                    toggleStatusText.textContent = currentStatus === 'actif' ?
                        'Désactiver le compte' :
                        'Activer le compte';

                    actionModal.style.display = 'block';
                });
            });

            // Gestion: Activation/Désactivation
            toggleStatusBtn.addEventListener('click', function() {
                if (!currentUserId) return;

                const action = currentStatus === 'actif' ? 'deactivate' : 'activate';
                const actionName = currentStatus === 'actif' ? 'désactiver' : 'activer';

                if (confirm(`Voulez-vous vraiment ${actionName} ce compte ?`)) {
                    performAction(action);
                }
            });

            // Suppression
            deleteUserBtn.addEventListener('click', function() {
                if (!currentUserId) return;

                if (confirm('ATTENTION : Cette action supprimera définitivement le compte et toutes ses données.\n\nConfirmer la suppression ?')) {
                    performAction('delete');
                }
            });

            // Annulation
            cancelBtn.addEventListener('click', closeModal);
            modalBackdrop.addEventListener('click', closeModal);

            // Fonction pour effectuer les requêtes AJAX
            function performAction(action) {
                fetch('actions/manage_account_action.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest' // Ajouté pour la sécurité
                        },
                        body: JSON.stringify({
                            user_id: currentUserId,
                            action: action
                        })
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.text().then(text => {
                                throw new Error(text || 'Erreur serveur');
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (!data || !data.success) {
                            throw new Error(data.message || 'Action échouée');
                        }
                        showToast('Action effectuée avec succès', 'success');
                        setTimeout(() => location.reload(), 1500);
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        showToast(error.message || 'Une erreur est survenue', 'error');
                        closeModal();
                    });
            }

            // Fonction pour afficher des notifications
            function showToast(message, type = 'info') {
                const toast = document.createElement('div');
                toast.style.position = 'fixed';
                toast.style.bottom = '20px';
                toast.style.right = '20px';
                toast.style.padding = '15px';
                toast.style.backgroundColor = type === 'error' ? '#dc3545' :
                    (type === 'success' ? '#28a745' : '#17a2b8');
                toast.style.color = 'white';
                toast.style.borderRadius = '5px';
                toast.style.zIndex = '9999';
                toast.style.boxShadow = '0 0 10px rgba(0,0,0,0.2)';
                toast.textContent = message;

                document.body.appendChild(toast);

                setTimeout(() => {
                    toast.style.transition = 'opacity 0.5s';
                    toast.style.opacity = '0';
                    setTimeout(() => toast.remove(), 500);
                }, 3000);
            }

            function closeModal() {
                actionModal.style.display = 'none';
            }

            // Fonction de recherche

            // Récupération des éléments
            const searchInput = document.getElementById('searchInput');
            const searchButton = document.getElementById('searchButton');

            // Fonction de recherche améliorée
            function searchUsers() {
                const filter = searchInput.value.toUpperCase().trim();
                const table = document.getElementById('accountsTable');
                const tbody = table.getElementsByTagName('tbody')[0];
                const rows = tbody.getElementsByTagName('tr');

                // Parcourir toutes les lignes du tableau
                for (let i = 0; i < rows.length; i++) {
                    let found = false;
                    const cells = rows[i].getElementsByTagName('td');

                    // Rechercher dans les cellules importantes (nom, prénom, email, rôle)
                    for (let j = 0; j < Math.min(cells.length - 1, 4); j++) { // Exclure la colonne Actions
                        if (cells[j]) {
                            const cellText = cells[j].textContent || cells[j].innerText;
                            if (cellText.toUpperCase().indexOf(filter) > -1) {
                                found = true;
                                break;
                            }
                        }
                    }

                    // Afficher ou masquer la ligne
                    rows[i].style.display = found ? '' : 'none';
                }
            }

            // Événements pour la recherche
            if (searchInput && searchButton) {
                // Recherche en temps réel pendant la saisie
                searchInput.addEventListener('input', searchUsers);

                // Recherche au clic sur le bouton
                searchButton.addEventListener('click', searchUsers);

                // Recherche avec la touche Entrée
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        searchUsers();
                    }
                });
            };
        });
    </script>

    <div class="floting-button fixed bottom-[50px] right-[30px] z-[1030]">
    </div>

    <script>
        layout_change('false');
        layout_theme_sidebar_change('dark');
        change_box_container('false');
        layout_caption_change('true');
        layout_rtl_change('false');
        preset_change('preset-1');
        main_layout_change('vertical');
    </script>

</body>

</html>