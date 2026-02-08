<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_data'])) {
    header('Location: ../../login.php');
    exit;
}

// Initialisation des variables pour les erreurs et le succès
$errors = [];
$success = false;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et validation des données
    $id_epreuve = filter_input(INPUT_POST, 'epreuve', FILTER_VALIDATE_INT);
    
    // Gestion du fichier
    if (!isset($_FILES['fichier_corrige']) || $_FILES['fichier_corrige']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "Le fichier est requis";
        $_SESSION['errors'] = $errors;
        $_SESSION['old_data'] = $_POST;
        header('Location: ../gerer_corriges.php');
        exit;
    }

    $fichier = $_FILES['fichier_corrige'];
    $description = trim($_POST['description']);

    // Récupérer les informations de l'épreuve pour le nom de fichier
    $stmt_epreuve = $conn->prepare("SELECT e.*, m.libelle as matiere, n.libelle as niveau, 
                                   f.libelle as formation, en.nom as entite
                                   FROM epreuve e
                                   JOIN matiere m ON e.id_matiere = m.id_matiere
                                   JOIN niveau n ON e.id_niveau = n.id_niveau
                                   JOIN formation f ON e.id_formation = f.id_formation
                                   JOIN entite en ON e.id_entite = en.id_entite
                                   WHERE e.id_epreuve = ?");
    $stmt_epreuve->bind_param("i", $id_epreuve);
    $stmt_epreuve->execute();
    $epreuve = $stmt_epreuve->get_result()->fetch_assoc();
    $stmt_epreuve->close();

    // Générer un nom de fichier unique avec timestamp
    $upload_dir = '../../uploads/corriges/';
    $file_extension = pathinfo($fichier['name'], PATHINFO_EXTENSION);
    $timestamp = time();

    $clean_entite = preg_replace('/[^A-Za-z0-9]/', '_', $epreuve['entite']);
    $clean_matiere = preg_replace('/[^A-Za-z0-9]/', '_', $epreuve['matiere']);
    $clean_niveau = preg_replace('/[^A-Za-z0-9]/', '_', $epreuve['niveau']);
    $clean_formation = preg_replace('/[^A-Za-z0-9]/', '_', $epreuve['formation']);

    // Nom de fichier avec le timestamp (date et heure) pour éviter les conflits
    $fichier_name = sprintf(
        'Corrige_%s_%s_%s_%s_%s_%d.%s',
        $clean_entite,
        $clean_niveau,
        $clean_formation,
        $clean_matiere,
        $epreuve['annee'],
        $timestamp,
        $file_extension
    );

    $fichier_path_physique = $upload_dir . $fichier_name;
    $fichier_path_db = 'uploads/corriges/' . $fichier_name;

    // Validation des données
    if (empty($id_epreuve)) $errors[] = "L'épreuve associée est requise";
    
    // Vérification détaillée de l'erreur d'upload
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille maximale autorisée par le serveur',
            UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale spécifiée dans le formulaire',
            UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement téléchargé',
            UPLOAD_ERR_NO_FILE => 'Aucun fichier n\'a été téléchargé',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant',
            UPLOAD_ERR_CANT_WRITE => 'Échec de l\'écriture du fichier sur le disque',
            UPLOAD_ERR_EXTENSION => 'Une extension PHP a arrêté le téléchargement du fichier'
        ];
        
        $errors[] = $upload_errors[$fichier['error']] ?? "Erreur inconnue lors du téléchargement";
    }

    // Vérification supplémentaire du type de fichier
    $allowed_types = ['application/pdf'];
    if (!in_array($fichier['type'], $allowed_types)) {
        $errors[] = "Seuls les fichiers PDF sont autorisés";
    }

    // Vérification de la taille du fichier (max 10MB)
    $max_size = 10 * 1024 * 1024;
    if ($fichier['size'] > $max_size) {
        $errors[] = "Le fichier est trop volumineux (max 10MB)";
    }

    // Vérifier si le dossier de destination est accessible en écriture
    if (!is_writable($upload_dir) && !mkdir($upload_dir, 0777, true)) {
        $errors[] = "Le dossier de destination n'est pas accessible en écriture";
    }

    // Vérifier si un corrigé existe déjà pour cette épreuve
    $stmt_check = $conn->prepare("SELECT id_corrige FROM corrige WHERE id_epreuve = ?");
    $stmt_check->bind_param("i", $id_epreuve);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        $errors[] = "Un corrigé existe déjà pour cette épreuve";
    }
    $stmt_check->close();

    // Si pas d'erreurs, procéder à l'enregistrement
    if (empty($errors)) {
        // Créer le dossier uploads/corriges s'il n'existe pas
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Déplacer le fichier
        if (move_uploaded_file($fichier['tmp_name'], $fichier_path_physique)) {
            // Déterminer qui publie (admin, modérateur ou utilisateur)
            $id_admin = ($_SESSION['user_data']['role_libelle'] === 'admin') ? $_SESSION['user_data']['id'] : 0;
            $id_moderateur = ($_SESSION['user_data']['role_libelle'] === 'moderateur') ? $_SESSION['user_data']['id'] : 0;
            $id_utilisateur = ($_SESSION['user_data']['role_libelle'] === 'user') ? $_SESSION['user_data']['id'] : 0;

            // Statut de validation (1 = en attente par défaut, 2 = validée si publiée par admin/moderateur)
            $id_statut = ($_SESSION['user_data']['role_libelle'] === 'user') ? 1 : 2;

            // Insertion dans la table corrige
            $stmt = $conn->prepare("INSERT INTO corrige 
                                  (id_epreuve, id_statut_validation, id_moderateur, id_administrateur,
                                   fichier_corrige, description, date_publication) 
                                  VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param(
                "iiiiss",
                $id_epreuve,
                $id_statut,
                $id_moderateur,
                $id_admin,
                $fichier_path_db,
                $description
            );

            if ($stmt->execute()) {
                $id_corrige = $stmt->insert_id;

                // Enregistrer l'action dans gestion_corrige
                $id_action = 1; // 1 = publier

                $stmt_action = $conn->prepare("INSERT INTO gestion_corrige 
                                            (id_corrige, id_administrateur, id_moderateur, id_utilisateur, id_action, date_action) 
                                            VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt_action->bind_param("iiiii", $id_corrige, $id_admin, $id_moderateur, $id_utilisateur, $id_action);
                $stmt_action->execute();
                $stmt_action->close();

                $success = true;
                $_SESSION['message'] = ['type' => 'success', 'text' => 'Corrigé publié avec succès!'];
            } else {
                $errors[] = "Erreur lors de l'enregistrement en base de données";
                // Supprimer le fichier uploadé si l'enregistrement en base a échoué
                if (file_exists($fichier_path_physique)) {
                    unlink($fichier_path_physique);
                }
            }
            $stmt->close();
        } else {
            $errors[] = "Erreur lors du déplacement du fichier";
        }
    }

    // Si erreurs, les stocker en session
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old_data'] = $_POST;
    }

    // Redirection
    header('Location: ../gerer_corriges.php');
    exit;
} else {
    // Si tentative d'accès direct au fichier
    header('Location: ../gerer_corriges.php');
    exit;
}