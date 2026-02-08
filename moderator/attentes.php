<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_data'])) {
    exit;
}

$user_info = $_SESSION['user_data'];

require_once '../includes/db.php';

// Récupérer les statistiques générales
$sql_stats = "SELECT 
    (SELECT COUNT(*) FROM epreuve WHERE id_statut_validation = 1) AS nb_epreuves,
    (SELECT COUNT(*) FROM corrige WHERE id_statut_validation = 1) AS nb_corriges";

$stats = mysqli_fetch_assoc(mysqli_query($conn, $sql_stats));

// Récupérer années distinctes pour permettre un bon filtre(pour pas que des années qui n'existent pas dans la base s'affichent inutilement)
$annees_res = mysqli_query($conn, "SELECT DISTINCT annee FROM epreuve ORDER BY annee DESC");

// Récupérer entités (id + nom) pour le filtre
$entites_res = mysqli_query($conn, "SELECT id_entite, nom FROM entite ORDER BY nom");

// Fonction pour récupérer documents avec filtres
function get_documents($conn, $filters = [])
{
    $conds_epreuve = ["e.id_statut_validation = 1"];
    $conds_corrige = ["c.id_statut_validation = 1"];

    if (!empty($filters['annee'])) {
        $annee = (int)$filters['annee'];
        $conds_epreuve[] = "e.annee = $annee";
    }

    if (!empty($filters['type_doc'])) {
        if ($filters['type_doc'] === 'epreuve') {
            $conds_corrige[] = "1=0"; // exclure corrigés
        } elseif ($filters['type_doc'] === 'corrige') {
            $conds_epreuve[] = "1=0"; // exclure épreuves
        }
    }

    if (!empty($filters['entite'])) {
        $entite_id = (int)$filters['entite'];
        $conds_epreuve[] = "e.id_entite = $entite_id";
        $conds_corrige[] = "e.id_entite = $entite_id";
    }

    $where_epreuve = implode(" AND ", $conds_epreuve);
    $where_corrige = implode(" AND ", $conds_corrige);

    $base_url = 'http://localhost/easytests/';
    $docs = [];

    // Récupérer les épreuves
    $query_epreuves = "
    SELECT e.id_epreuve, 'Épreuve' AS type_doc, m.libelle AS matiere, f.libelle AS formation, 
           e.annee, e.description, e.date_publication, e.fichier_epreuve, e.id_statut_validation, 
           e.id_entite, en.nom AS entite
    FROM epreuve e
    LEFT JOIN matiere m ON e.id_matiere = m.id_matiere
    LEFT JOIN formation f ON e.id_formation = f.id_formation
    LEFT JOIN entite en ON e.id_entite = en.id_entite
    WHERE $where_epreuve
";
    $res_epreuves = mysqli_query($conn, $query_epreuves);
    while ($r = mysqli_fetch_assoc($res_epreuves)) {
        $r['date_pub_ts'] = strtotime($r['date_publication']);

        // Nettoyer les caractères invisibles et insécables
        $fichier = trim($r['fichier_epreuve']);
        $fichier = preg_replace('/\x{00A0}/u', ' ', $fichier); // remplacer espace insécable par espace normal
        $fichier = mb_convert_encoding($fichier, 'UTF-8'); // encodage UTF-8 propre
        $r['fichier_epreuve'] = $base_url . str_replace('%2F', '/', rawurlencode($fichier));

        $docs[] = $r;
    }

    // Récupérer les corrigés
    $query_corriges = "
    SELECT c.id_corrige, 'Corrigé' AS type_doc, m.libelle AS matiere, f.libelle AS formation, 
           e.annee, c.date_publication, c.fichier_corrige, c.id_statut_validation, 
           c.id_epreuve, e.id_entite, en.nom AS entite
    FROM corrige c
    LEFT JOIN epreuve e ON c.id_epreuve = e.id_epreuve
    LEFT JOIN matiere m ON e.id_matiere = m.id_matiere
    LEFT JOIN formation f ON e.id_formation = f.id_formation
    LEFT JOIN entite en ON e.id_entite = en.id_entite
    WHERE $where_corrige
";
    $res_corriges = mysqli_query($conn, $query_corriges);
    while ($r = mysqli_fetch_assoc($res_corriges)) {
        $r['date_pub_ts'] = strtotime($r['date_publication']);

        $fichier = trim($r['fichier_corrige']);
        $fichier = preg_replace('/\x{00A0}/u', ' ', $fichier);
        $fichier = mb_convert_encoding($fichier, 'UTF-8');
        $r['fichier_corrige'] = $base_url . str_replace('%2F', '/', rawurlencode($fichier));

        $docs[] = $r;
    }

    // Trier du plus récent au plus ancien (Important pour l'affichage)
    usort($docs, fn($a, $b) => $b['date_pub_ts'] <=> $a['date_pub_ts']);
    return $docs;
}


// Gestion du filtre POST (ajax)
$filters = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
    $filters = [
        'annee' => $_POST['annee'] ?? '',
        'type_doc' => $_POST['type_doc'] ?? '',
        'entite' => $_POST['entite'] ?? '',
    ];
    $documents = get_documents($conn, $filters);

    header('Content-Type: application/json');
    echo json_encode($documents);
    exit;
}

// Chargement normal (sans filtre, l'initial quoi)
$documents = get_documents($conn);
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
    <link rel="icon" href="logo.png" type="image/x-icon">
    <title>EASYTESTS - Publications en attente</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        .stats {
            display: flex;
            gap: 30px;
            margin: 20px 0;
            font-weight: 700;
            font-size: 1.2rem;
            color: #F5A425;
        }

        .filter-form {
            margin-bottom: 20px;
        }

        label {
            font-weight: 600;
            margin-right: 10px;
        }

        select {
            padding: 5px 8px;
            margin-right: 15px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        button#btnFilter {
            padding: 6px 15px;
            background-color: #F5A425;
            border: none;
            border-radius: 4px;
            color: white;
            font-weight: 700;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-family: 'Open Sans', sans-serif;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 10px;
            vertical-align: middle;
            text-align: left;
        }

        th {
            background-color: #f5a425;
            color: white;
        }

        .btn-consult {
            background-color: #007bff;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            border: none;
            pointer-events: auto;
        }

        /* Modal */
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
            width: 90%;
            max-width: 1000px;
            height: 530px;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #modalHeader {
            padding: 10px 15px;
            background-color: #f5a425;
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

        #modalFooter {
            padding: 10px;
            text-align: right;
            border-top: 1px solid #ddd;
        }

        #modalFooter button {
            margin-left: 10px;
            padding: 8px 16px;
            font-weight: 700;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        #btnAccept {
            background-color: #28a745;
            color: white;
        }

        #btnReject {
            background-color: #dc3545;
            color: white;
        }

        #modalClose {
            cursor: pointer;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .action-buttons::-webkit-scrollbar {
            height: 5px;
        }

        .action-buttons::-webkit-scrollbar-thumb {
            background: #f5a425;
            border-radius: 10px;
        }

        .action-buttons button {
            white-space: nowrap;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            border: none;
        }

        .btn-consult {
            background-color: #007bff;
            color: white;
        }

        .btn-accept {
            background-color: #28a745;
            color: white;
        }

        .btn-reject {
            background-color: #dc3545;
            color: white;
        }

        td {
            vertical-align: middle;
        }

        #rejectModal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 10000;
            justify-content: center;
            align-items: center;
        }

        #rejectModalContent {
            background: white;
            padding: 20px;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
        }

        #rejectModalContent h3 {
            margin-top: 0;
            color: #dc3545;
        }

        #rejectModalContent textarea {
            width: 100%;
            height: 100px;
            margin: 10px 0;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            resize: vertical;
        }

        #rejectModalContent .modal-buttons {
            text-align: right;
            margin-top: 15px;
        }

        #rejectModalContent .modal-buttons button {
            margin-left: 10px;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        #confirmReject {
            background-color: #dc3545;
            color: white;
        }

        #cancelReject {
            background-color: #6c757d;
            color: white;
        }
    </style>
</head>

<body>

    <?php require_once "../includes/navbar.php"; ?>
    <?php require_once "../includes/header.php"; ?>

    <div class="pc-container">
        <div class="pc-content">

            <!-- Statistiques -->
            <div class="stats">
                <div>Épreuves en attente : <span id="statEpreuves"><?= $stats['nb_epreuves'] ?></span></div>
                <div>Corrigés en attente : <span id="statCorriges"><?= $stats['nb_corriges'] ?></span></div>
            </div>

            <!-- Formulaire de filtrage -->
            <form id="filterForm" class="filter-form" method="post" action="">
                <label for="annee">Année :</label>
                <select id="annee" name="annee">
                    <option value="">Toutes</option>
                    <?php while ($row = mysqli_fetch_assoc($annees_res)): ?>
                        <option value="<?= $row['annee'] ?>"><?= $row['annee'] ?></option>
                    <?php endwhile; ?>
                </select>

                <label for="type_doc">Type :</label>
                <select id="type_doc" name="type_doc">
                    <option value="">Tous</option>
                    <option value="epreuve">Épreuves</option>
                    <option value="corrige">Corrigés</option>
                </select>

                <label for="entite">Entité :</label>
                <select id="entite" name="entite">
                    <option value="">Toutes</option>
                    <?php while ($row = mysqli_fetch_assoc($entites_res)): ?>
                        <option value="<?= $row['id_entite'] ?>"><?= htmlspecialchars($row['nom']) ?></option>
                    <?php endwhile; ?>
                </select>

                <button type="submit" id="btnFilter">Filtrer</button>
            </form>

            <!-- Tableau des documents -->
            <div id="tableContainer">
                <!-- Le tableau sera, (évidemment), généré par le JS au chargement -->
            </div>

        </div>
    </div>

    <!-- Modal popup pour consultation -->
    <div id="modalOverlay">
        <div id="modalContent">
            <div id="modalHeader">
                <div id="modalTitle">Document</div>
                <div id="modalClose">&times;</div>
            </div>
            <div id="modalBody">
                <!-- iframe se chargera d'afficher le doc -->
                <iframe src="" id="modalIframe"></iframe>
            </div>
            <div id="modalFooter">
                <button id="btnAccept">Accepter</button>
                <button id="btnReject">Rejeter</button>
            </div>
        </div>
    </div>

    <!-- Modal de rejet avec motif -->
    <div id="rejectModal">
        <div id="rejectModalContent">
            <h3>Motif de rejet</h3>
            <p>Veuillez indiquer le motif du rejet :</p>
            <textarea id="rejectMotif" placeholder="Saisissez le motif du rejet..." required></textarea>
            <div class="modal-buttons">
                <button id="cancelReject">Annuler</button>
                <button id="confirmReject">Confirmer le rejet</button>
            </div>
        </div>
    </div>

    <?php require_once "../includes/footer.php"; ?>

    <script>
        // Initialisation des éléments DOM
        const tableContainer = document.getElementById('tableContainer');
        const modalOverlay = document.getElementById('modalOverlay');
        const modalIframe = document.getElementById('modalIframe');
        const modalTitle = document.getElementById('modalTitle');
        const modalClose = document.getElementById('modalClose');
        const btnAccept = document.getElementById('btnAccept');
        const btnReject = document.getElementById('btnReject');
        const filterForm = document.getElementById('filterForm');
        const statEpreuves = document.getElementById('statEpreuves');
        const statCorriges = document.getElementById('statCorriges');

        // Modal de rejet
        const rejectModal = document.getElementById('rejectModal');
        const rejectMotif = document.getElementById('rejectMotif');
        const confirmReject = document.getElementById('confirmReject');
        const cancelReject = document.getElementById('cancelReject');

        let currentDoc = null; // garde le doc en cours dans le modal
        let documentsData = []; // stocke tous les documents

        // Fonction pour échapper les caractères HTML afin d'éviter les erreurs de lecture
        // et les injections XSS
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Fonction pour ouvrir le modal avec le document
        function openModal(doc) {
            const modalTitle = document.getElementById('modalTitle');
            const modalIframe = document.getElementById('modalIframe');
            const modalOverlay = document.getElementById('modalOverlay');

            modalTitle.textContent = `${doc.type_doc} - ${doc.matiere || ''} (${doc.annee || ''})`;
            const fileUrl = doc.type_doc === 'Épreuve' ? doc.fichier_epreuve : doc.fichier_corrige;

            console.log('Chargement du document:', fileUrl);
            modalIframe.src = fileUrl;
            modalOverlay.style.display = 'flex';
            window.scrollTo(0, 0);
        }

        // Fonction pour construire le tableau HTML
        function buildTable(documents) {
            // Stocker les documents pour y accéder via l'index
            documentsData = documents;

            if (documents.length === 0) {
                tableContainer.innerHTML = '<p>Aucun document trouvé.</p>';
                return;
            }

            let html = '<table><thead><tr><th>Type</th><th>Matière</th><th>Année</th><th>Formation</th><th>Entité</th><th>Description</th><th>Date</th><th>Actions</th></tr></thead><tbody>';

            documents.forEach((doc, index) => {
                html += '<tr>';
                html += '<td>' + escapeHtml(doc.type_doc || '') + '</td>';
                html += '<td>' + escapeHtml(doc.matiere || 'N/A') + '</td>';
                html += '<td>' + escapeHtml(doc.annee || 'N/A') + '</td>';
                html += '<td>' + escapeHtml(doc.formation || 'N/A') + '</td>';
                html += '<td>' + escapeHtml(doc.entite || 'N/A') + '</td>';
                html += '<td>' + escapeHtml(doc.description ? doc.description.replace(/\n/g, '<br>') : '') + '</td>';
                const dateFormat = new Date(doc.date_publication);
                html += '<td>' + dateFormat.toLocaleDateString('fr-FR') + ' ' + dateFormat.toLocaleTimeString('fr-FR') + '</td>';

                // Boutons d'action avec index plutôt que JSON stringifié
                html += `<td>
            <div class="action-buttons" style="display: flex; overflow-x: auto; gap: 5px; max-width: 200px;">
                <button class="btn-consult" data-index="${index}">Consulter</button>


                <!--Ce n'est pas forcer oooh, mais on peut mettre les boutons là ici aussi:
                    <button class="btn-accept" data-index="${index}">Accepter</button>
                    <button class="btn-reject" data-index="${index}">Rejeter</button>-->

                    
            </div>
        </td>`;

                html += '</tr>';
            });

            html += '</tbody></table>';
            tableContainer.innerHTML = html;

            // Ajouter listeners sur boutons consulter
            document.querySelectorAll('.btn-consult').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const index = parseInt(btn.getAttribute('data-index'));
                    if (index >= 0 && index < documentsData.length) {
                        currentDoc = documentsData[index];
                        console.log('Document sélectionné:', currentDoc);
                        openModal(currentDoc);
                    } else {
                        console.error('Index invalide:', index);
                        alert('Erreur: document non trouvé');
                    }
                });
            });

            // Ajouter listeners sur boutons accepter
            document.querySelectorAll('.btn-accept').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const index = parseInt(btn.getAttribute('data-index'));
                    if (index >= 0 && index < documentsData.length) {
                        currentDoc = documentsData[index];
                        sendAction('accept');
                    } else {
                        console.error('Index invalide:', index);
                        alert('Erreur: document non trouvé');
                    }
                });
            });

            // Ajouter listeners sur boutons rejeter
            document.querySelectorAll('.btn-reject').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const index = parseInt(btn.getAttribute('data-index'));
                    if (index >= 0 && index < documentsData.length) {
                        currentDoc = documentsData[index];
                        // Ouvrir le modal de rejet pour demander le motif
                        rejectMotif.value = '';
                        rejectModal.style.display = 'flex';
                    } else {
                        console.error('Index invalide:', index);
                        alert('Erreur: document non trouvé');
                    }
                });
            });
        }

        // Fermer modal de consultation
        modalClose.onclick = () => {
            modalOverlay.style.display = 'none';
            modalIframe.src = '';
            currentDoc = null;
        };

        // Fermer modal de rejet
        cancelReject.onclick = () => {
            rejectModal.style.display = 'none';
            rejectMotif.value = '';
        };

        // Confirmer le rejet avec motif
        confirmReject.onclick = () => {
            const motif = rejectMotif.value.trim();
            if (!motif) {
                alert('Veuillez saisir un motif de rejet.');
                return;
            }
            rejectModal.style.display = 'none';
            sendAction('reject', motif);
        };

        // Accepter ou rejeter
        function sendAction(action, motif = '') {
            if (!currentDoc) {
                alert('Aucun document sélectionné.');
                return;
            }

            const payload = {
                doc_type: currentDoc.type_doc === 'Épreuve' ? 'epreuve' : 'corrige',
                doc_id: currentDoc.type_doc === 'Épreuve' ? currentDoc.id_epreuve : currentDoc.id_corrige,
                action: action
            };

            // Ajouter le motif si c'est un rejet
            if (action === 'reject' && motif) {
                payload.motif = motif;
            }

            // Log pour débogage, afin d'un suivi propre de l'envoi en backend
            console.log('Envoi de l\'action:', payload);
            console.log('URL complète:', window.location.origin + window.location.pathname.replace('attentes.php', 'actions.php'));

            // Construire l'URL absolue pour actions.php
            const actionsUrl = window.location.origin + window.location.pathname.replace('attentes.php', 'actions.php');

            fetch(actionsUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                })
                .then(response => {
                    console.log('Status de la réponse:', response.status);
                    console.log('Headers de la réponse:', response.headers);

                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }

                    // Vérifier le content-type
                    const contentType = response.headers.get('content-type');
                    if (!contentType || !contentType.includes('application/json')) {
                        throw new Error('La réponse n\'est pas du JSON valide');
                    }

                    return response.json();
                })
                .then(data => {
                    console.log('Réponse reçue:', data);
                    if (data.success) {
                        const actionText = action === 'accept' ? 'validé' : 'rejeté';
                        alert(`Document ${actionText} avec succès`);
                        modalOverlay.style.display = 'none';
                        modalIframe.src = '';
                        currentDoc = null;
                        fetchDocuments(); // Recharger tableau + stats
                    } else {
                        alert('Erreur : ' + (data.message || 'Erreur inconnue'));
                    }
                })
                .catch(error => {
                    console.error('Erreur détaillée:', error);
                    console.error('Stack trace:', error.stack);
                    alert('Erreur réseau lors de l\'envoi de l\'action: ' + error.message);
                });
        }

        // Event listeners pour les boutons du modal de consultation
        btnAccept.onclick = () => sendAction('accept');
        btnReject.onclick = () => {
            // Ouvrir le modal de rejet pour demander le motif
            rejectMotif.value = '';
            rejectModal.style.display = 'flex';
        };

        // Charger documents avec filtres via ajax POST
        function fetchDocuments() {
            const formData = new FormData(filterForm);
            formData.append('filter', '1');

            fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    console.log('Documents reçus:', data);
                    buildTable(data);
                    // Mettre à jour stats
                    let nbEpreuves = data.filter(d => d.type_doc === 'Épreuve').length;
                    let nbCorriges = data.filter(d => d.type_doc === 'Corrigé').length;
                    statEpreuves.textContent = nbEpreuves;
                    statCorriges.textContent = nbCorriges;
                })
                .catch(error => {
                    console.error('Erreur lors du chargement:', error);
                    tableContainer.innerHTML = '<p>Erreur lors du chargement des documents.</p>';
                });
        }

        // Gestion filtre formulaire
        filterForm.addEventListener('submit', e => {
            e.preventDefault();
            fetchDocuments();
        });

        // Chargement initial du tableau
        document.addEventListener('DOMContentLoaded', function() {
            fetchDocuments();
        });

        // Si le DOM est déjà chargé, exécuter immédiatement
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fetchDocuments);
        } else {
            fetchDocuments();
        }
    </script>

    <script src="assets/js/plugins/simplebar.min.js"></script>
    <script src="assets/js/plugins/popper.min.js"></script>
    <script src="assets/js/icon/custom-icon.js"></script>
    <script src="assets/js/plugins/feather.min.js"></script>
    <script src="assets/js/component.js"></script>
    <script src="assets/js/theme.js"></script>
    <script src="assets/js/script.js"></script>

</body>

</html>


