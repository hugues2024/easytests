<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
    <link rel="icon" href="logo.png" type="image/x-icon">
    <title>Corrigés | EASYTESTS</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="Parcourir les corrigés disponibles sur Easytests" />

    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css" id="main-style-link" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />

    <?php
    session_start();
    require_once "../includes/db.php";

    if (!isset($_SESSION['loggedin'])) {
        header("Location: ../includes/auth.php");
        exit;
    }

    $epreuve_id = (int)($_GET['epreuve_id'] ?? 0);

    // Récupérer les informations de l'épreuve
    $epreuve_sql = "SELECT e.*, m.libelle AS matiere, n.libelle AS niveau, f.libelle AS formation, ent.nom AS entite 
                FROM epreuve e
                JOIN matiere m ON e.id_matiere = m.id_matiere
                JOIN niveau n ON e.id_niveau = n.id_niveau
                JOIN formation f ON e.id_formation = f.id_formation
                JOIN entite ent ON e.id_entite = ent.id_entite
                WHERE e.id_epreuve = $epreuve_id";
    $epreuve_result = mysqli_query($conn, $epreuve_sql);
    $epreuve = mysqli_fetch_assoc($epreuve_result);

    // Récupérer les corrigés validés pour cette épreuve
    $corriges_sql = "SELECT 
                c.id_corrige,
                c.fichier_corrige,
                c.date_publication,
                c.nombre_like,
                c.description AS corrige_description,
                CASE
                    WHEN a.id_administrateur IS NOT NULL THEN ''
                    WHEN m.id_moderateur IS NOT NULL THEN ''
                    WHEN u.id_utilisateur IS NOT NULL THEN u.nom
                    ELSE 'Anonyme'
                END AS auteur_nom,
                CASE
                    WHEN a.id_administrateur IS NOT NULL THEN 'Administrateur'
                    WHEN m.id_moderateur IS NOT NULL THEN 'Modérateur'
                    WHEN u.id_utilisateur IS NOT NULL THEN u.prenom
                    ELSE 'Utilisateur'
                END AS auteur_prenom,
                CASE
                    WHEN a.id_administrateur IS NOT NULL THEN 'assets/images/user/admin_avatar.jpg'
                    WHEN m.id_moderateur IS NOT NULL THEN 'assets/images/user/moderator_avatar.jpg'
                    WHEN u.id_utilisateur IS NOT NULL THEN COALESCE(u.profil, 'assets/images/user/avatar-2.jpg')
                    ELSE 'assets/images/user/avatar-2.jpg'
                END AS auteur_profil,
                gc.date_action,
                (SELECT COUNT(*) FROM commentaire WHERE id_corrige = c.id_corrige) AS nombre_commentaires
            FROM corrige c
                LEFT JOIN gestion_corrige gc ON c.id_corrige = gc.id_corrige AND gc.id_action = 1
                LEFT JOIN administrateur a ON gc.id_administrateur = a.id_administrateur
                LEFT JOIN moderateur m ON gc.id_moderateur = m.id_moderateur
                LEFT JOIN utilisateur u ON gc.id_utilisateur = u.id_utilisateur
                WHERE c.id_epreuve = $epreuve_id AND c.id_statut_validation = 2
                ORDER BY c.date_publication DESC";

    $corriges_result = mysqli_query($conn, $corriges_sql);
    $corriges = mysqli_fetch_all($corriges_result, MYSQLI_ASSOC);

    // For Likes and favoris
    $user_likes = [];
    $user_saves = [];
    if (isset($_SESSION['user_data'])) {
        $user_id = (int)$_SESSION['user_data']['id'];
        $user_type = $_SESSION['user_data']['role_libelle'];

        // Récupérer les likes pour les corrigés
        $user_likes_sql = "SELECT id_corrige FROM likes WHERE ";
        if ($user_type === 'admin') {
            $user_likes_sql .= "id_administrateur = $user_id";
        } elseif ($user_type === 'moderateur') {
            $user_likes_sql .= "id_moderateur = $user_id";
        } else {
            $user_likes_sql .= "id_utilisateur = $user_id";
        }
        $user_likes_sql .= " AND id_corrige IS NOT NULL";

        $user_likes_result = mysqli_query($conn, $user_likes_sql);
        while ($row = mysqli_fetch_assoc($user_likes_result)) {
            $user_likes[] = $row['id_corrige'];
        }

        // Récupérer les favoris pour les corrigés
        $user_saves_sql = "SELECT id_corrige FROM sauvegarde WHERE ";
        if ($user_type === 'admin') {
            $user_saves_sql .= "id_administrateur = $user_id";
        } elseif ($user_type === 'moderateur') {
            $user_saves_sql .= "id_moderateur = $user_id";
        } else {
            $user_saves_sql .= "id_utilisateur = $user_id";
        }
        $user_saves_sql .= " AND id_corrige IS NOT NULL";

        $user_saves_result = mysqli_query($conn, $user_saves_sql);
        while ($row = mysqli_fetch_assoc($user_saves_result)) {
            $user_saves[] = $row['id_corrige'];
        }
    }
    ?>

    <style>
        :root {
            --orange: #f5a425;
            --orange-dark: #e08c0c;
            --orange-light: #f8b348;
        }

        .card-corrige {
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            transition: all 0.2s ease;
            margin-bottom: 20px;
            height: 100%;
        }

        .card-corrige:hover {
            box-shadow: 0 5px 15px rgba(245, 164, 37, 0.15);
        }

        .card-header-corrige {
            background: var(--orange);
            color: white;
            border-radius: 8px 8px 0 0;
            padding: 12px 15px;
        }

        .badge-corrige {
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
        }
    </style>
</head>

<body>
    <?php require_once "../includes/navbar.php" ?>
    <?php require_once "../includes/header.php" ?>

    <div class="pc-container">
        <div class="pc-content">
            <!-- Bouton Retour -->
            <div class="mb-3">
                <a href="parcourir_epreuves.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Retour aux épreuves
                </a>
            </div>

            <!-- Titre -->
            <div class="mb-4">
                <h3>Corrigés pour: <?= htmlspecialchars($epreuve['matiere']) ?> - <?= htmlspecialchars($epreuve['niveau']) ?></h3>
                <p class="text-muted"><?= htmlspecialchars($epreuve['formation']) ?> • <?= htmlspecialchars($epreuve['entite']) ?> • <?= htmlspecialchars($epreuve['annee']) ?></p>
                <?php if (!empty($epreuve['description'])): ?>
                    <p class="small"><?= htmlspecialchars($epreuve['description']) ?></p>
                <?php endif; ?>
            </div>

            <!-- Liste des corrigés -->
            <div class="row compact-grid">
                <?php if (count($corriges) > 0): ?>
                    <?php foreach ($corriges as $corrige): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card card-corrige">
                                <div class="card-header card-header-corrige">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span>Corrigé</span>
                                        <span class="badge badge-corrige"><?= htmlspecialchars($epreuve['niveau']) ?></span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Info auteur du corrigé-->
                                    <div class="user-info">
                                        <img src="<?= htmlspecialchars($corrige['auteur_profil']) ?>" class="user-avatar" alt="Profil">
                                        <div class="user-names">
                                            <?= htmlspecialchars($corrige['auteur_prenom']) ?> <?= htmlspecialchars($corrige['auteur_nom']) ?>
                                            <div class="small text-muted">Publié le <?= date('d/m/Y', strtotime($corrige['date_publication'])) ?></div>
                                        </div>
                                    </div>

                                    <div class="text-center mb-2">
                                        <i class="fas fa-file-pdf pdf-icon"></i>
                                    </div>

                                    <!-- Description du corrigé -->
                                    <?php if (!empty($corrige['corrige_description'])): ?>
                                        <div class="mb-3">
                                            <p class="small"><?= nl2br(htmlspecialchars($corrige['corrige_description'])) ?></p>
                                        </div>
                                    <?php else: ?>
                                        <div class="mb-3">
                                            <p class="small text-muted">Aucune description disponible pour ce corrigé</p>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Actions (Like, Consulter, Télécharger) -->
                                    <div class="action-buttons">
                                        <div class="like-section">
                                            <?php if (isset($_SESSION['loggedin'])): ?>
                                                <form method="POST" action="actions/like_corrige.php">
                                                    <input type="hidden" name="like_corrige" value="1">
                                                    <input type="hidden" name="id_corrige" value="<?= $corrige['id_corrige'] ?>">
                                                    <button type="submit" class="like-btn <?= in_array($corrige['id_corrige'], $user_likes) ? 'liked' : '' ?>" title="J'aime">
                                                        <i class="fas fa-thumbs-up"></i>
                                                        <span class="like-count"><?= $corrige['nombre_like'] ?></span>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="like-btn" title="Connectez-vous pour aimer">
                                                    <i class="fas fa-thumbs-up"></i>
                                                    <span class="like-count"><?= $corrige['nombre_like'] ?></span>
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="file-actions">
                                            <button class="btn btn-view consult-btn"
                                                data-id="<?= $corrige['id_corrige'] ?>"
                                                data-title="<?= htmlspecialchars($epreuve['matiere'] . ' - ' . $epreuve['formation'] . ' (' . $epreuve['annee'] . ') - Corrigé') ?>"
                                                data-url="../<?= htmlspecialchars($corrige['fichier_corrige']) ?>">
                                                <i class="fas fa-eye"></i> Consulter
                                            </button>

                                            <a href="download_corrige.php?id=<?= $corrige['id_corrige'] ?>" class="btn btn-download">
                                                <i class="fas fa-download"></i> Télécharger
                                            </a>
                                        </div>
                                    </div>

                                    <!-- Actions Favoris/Commenter -->
                                    <div class="action-buttons-container">
                                        <button class="favorite-btn <?= in_array($corrige['id_corrige'], $user_saves) ? 'favorited' : '' ?>"
                                            data-id="<?= $corrige['id_corrige'] ?>" data-type="corrige">
                                            <i class="<?= in_array($corrige['id_corrige'], $user_saves) ? 'fas' : 'far' ?> fa-star"></i>
                                            <span><?= in_array($corrige['id_corrige'], $user_saves) ? 'Favori' : 'Favoris' ?></span>
                                        </button>

                                        <button class="comment-toggle" data-id="<?= $corrige['id_corrige'] ?>" data-type="corrige">
                                            <i class="far fa-comment"></i>
                                            <span>Commentaires (<?= $corrige['nombre_commentaires'] ?>)</span>
                                        </button>
                                    </div>

                                    <!-- Section Commentaires -->
                                    <div class="comment-section" id="comments-<?= $corrige['id_corrige'] ?>">
                                        <?php if (isset($_SESSION['loggedin'])): ?>
                                            <div class="comment-input-container">
                                                <!-- <img src=" //<?= $_SESSION['user_data']['profil_img'] ?? 'assets/images/user/avatar-2.jpg' ?>" alt="Profil"> -->
                                                <div class="comment-input">
                                                    <textarea placeholder="Ajouter un commentaire..." rows="1"></textarea>
                                                    <button class="comment-submit" data-id="<?= $corrige['id_corrige'] ?>" data-type="corrige">Envoyer</button>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="comment-list" id="comment-list-<?= $corrige['id_corrige'] ?>"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="card card-corrige">
                            <div class="card-body text-center py-4">
                                <i class="fas fa-file-alt fa-3x mb-3" style="color: #95a5a6;"></i>
                                <h4>Aucun corrigé disponible pour cette épreuve</h4>
                                <p class="text-muted">Revenez plus tard ou contactez l'administrateur</p>
                            </div>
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

        // Gestion des commentaires
        $(document).ready(function() {
            // Variables PHP vers JS
            const userLikes = <?= json_encode($user_likes) ?>;
            const userSaves = <?= json_encode($user_saves) ?>;

            // Gestion des commentaires
            $(document).on('click', '.comment-toggle', function() {
                const id = $(this).data('id');
                const type = $(this).data('type');
                const $section = $(`#comments-${id}`);
                $section.slideToggle();
                if ($section.is(':visible')) {
                    loadComments(id, type);
                }
            });

            $(document).on('click', '.comment-submit', function(e) {
                e.preventDefault();
                const $btn = $(this);
                const corrigeId = $btn.data('id');
                const type = $btn.data('type');
                const $textarea = $btn.siblings('textarea');
                const comment = $textarea.val().trim();

                if (comment.length < 2) return;

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

                $.ajax({
                    url: 'actions/comment_action.php',
                    type: 'POST',
                    data: {
                        action: 'add_comment',
                        corrige_id: corrigeId,
                        comment: comment,
                        user_id: <?= isset($_SESSION['user_data']['id']) ? (int)$_SESSION['user_data']['id'] : 0 ?>,
                        user_type: '<?= isset($_SESSION['user_data']['role_libelle']) ? $_SESSION['user_data']['role_libelle'] : '' ?>'
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $textarea.val('');
                            addNewComment(corrigeId, response.comment, response.auteur, type);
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

            function loadComments(id, type) {
                const $container = $(`#comment-list-${id}`);
                $container.html('<div class="text-center py-2"><i class="fas fa-spinner fa-spin"></i></div>');

                $.ajax({
                    url: 'actions/comment_action.php',
                    type: 'POST',
                    data: {
                        action: 'get_comments',
                        [type === 'corrige' ? 'corrige_id' : 'epreuve_id']: id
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

            function addNewComment(id, comment, auteur, type) {
                const $list = $(`#comment-list-${id}`);

                if ($list.find('.no-comments').length) {
                    $list.empty();
                }

                const commentHtml = buildCommentHtml({
                    ...comment,
                    nom: auteur.nom || auteur.pseudo,
                    prenom: auteur.prenom || '',
                    role: auteur.role,
                    avatar: auteur.avatar
                });

                $list.prepend(commentHtml);
                $(`#comments-${id}`).show();
                $list.find('.comment-item:first').hide().fadeIn(500);
            }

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
                const id = $btn.data('id');
                const type = $btn.data('type');
                const isFavorite = $btn.hasClass('favorited');

                $btn.prop('disabled', true);

                $.ajax({
                    url: 'actions/favorite_action.php',
                    type: 'POST',
                    data: {
                        action: isFavorite ? 'remove' : 'add',
                        [type === 'corrige' ? 'corrige_id' : 'epreuve_id']: id
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $btn.toggleClass('favorited');
                            $btn.find('i').toggleClass('fas far');
                            $btn.find('span').text(response.is_favorite ? 'Favori' : 'Favoris');

                            // Mettre à jour le tableau userSaves
                            const index = userSaves.indexOf(id);
                            if (response.is_favorite && index === -1) {
                                userSaves.push(id);
                            } else if (!response.is_favorite && index !== -1) {
                                userSaves.splice(index, 1);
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