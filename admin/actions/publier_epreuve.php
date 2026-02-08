<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_data'])) {
    header('Location: ../../login.php');
    exit;
}

// Initialisation des variables qui serons utilisées pour stocker les erreurs et le succès
$errors = [];
$success = false;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et validation des données
    $id_entite = filter_input(INPUT_POST, 'entite', FILTER_VALIDATE_INT);
    $id_matiere = filter_input(INPUT_POST, 'matiere', FILTER_VALIDATE_INT);
    $id_niveau = filter_input(INPUT_POST, 'niveau', FILTER_VALIDATE_INT);
    $id_formation = filter_input(INPUT_POST, 'formation', FILTER_VALIDATE_INT);
    $annee = trim($_POST['annee']);
    $description = trim($_POST['description']);
    
    // Récupérer les noms pour le nom de fichier
    $entite_info = get_entite_info($id_entite);
    $matiere_info = get_matiere_info($id_matiere);
    $niveau_info = get_niveau_info($id_niveau);
    $formation_info = get_formation_info($id_formation);
    
    if (!isset($_FILES['fichier_epreuve']) || $_FILES['fichier_epreuve']['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = "Le fichier est requis";
    $_SESSION['errors'] = $errors;
    $_SESSION['old_data'] = $_POST;
    header('Location: ../gerer_epreuves.php');
    exit;
}

$fichier = $_FILES['fichier_epreuve'];
    $upload_dir = '../../uploads/epreuves/'; // Chemin physique
    $file_extension = pathinfo($fichier['name'], PATHINFO_EXTENSION);
    
    // Générer le nom de fichier 
    $clean_entite = preg_replace('/[^A-Za-z0-9]/', '_', $entite_info['nom']);
    $clean_matiere = preg_replace('/[^A-Za-z0-9]/', '_', $matiere_info['libelle']);
    $clean_niveau = preg_replace('/[^A-Za-z0-9]/', '_', $niveau_info['libelle']);
    $clean_formation = preg_replace('/[^A-Za-z0-9]/', '_', $formation_info['libelle']);
    
    $fichier_name = sprintf('%s_%s_%s_%s_%s.%s',
        $clean_entite,
        $clean_niveau,
        $clean_formation,
        $clean_matiere,
        $annee,
        $file_extension
    );
    
    $fichier_path_physique = $upload_dir . $fichier_name;
    $fichier_path_db = 'uploads/epreuves/' . $fichier_name; // Chemin pour l'upload physique des épreuves
    
    // Validation des données
    if (empty($id_entite)) $errors[] = "L'entité est requise";
    if (empty($id_matiere)) $errors[] = "La matière est requise";
    if (empty($id_niveau)) $errors[] = "Le niveau est requis";
    if (empty($id_formation)) $errors[] = "La formation est requise";
    if (empty($annee)) $errors[] = "L'année est requise";
    if ($fichier['error'] !== UPLOAD_ERR_OK) $errors[] = "Erreur lors du téléchargement du fichier";
    
    // Vérifier si l'épreuve existe déjà
$stmt_check = $conn->prepare("SELECT id_epreuve FROM epreuve
                                WHERE id_entite = ? AND id_matiere = ? AND id_niveau = ?
                                AND id_formation = ? AND annee = ?");
$stmt_check->bind_param("iiiis", $id_entite, $id_matiere, $id_niveau, $id_formation, $annee);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    $errors[] = "Désolé, cette épreuve est déjà publiée sur la plateforme";
    $_SESSION['errors'] = $errors;
    $_SESSION['old_data'] = $_POST;
    header('Location: ../gerer_epreuves.php');
    exit; 
}
$stmt_check->close();
    
    // Si jusque là, il n'y a pas d'erreurs, procéder à l'enregistrement
    if (empty($errors)) {
        // Créer le dossier uploads s'il n'existe pas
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
            
            // Insertion dans la table epreuve
            $stmt = $conn->prepare("INSERT INTO epreuve 
                                  (id_entite, id_matiere, id_niveau, id_formation, 
                                   id_statut_validation, id_administrateur, id_moderateur,
                                   annee, fichier_epreuve, description, date_publication) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("iiiiiiisss", 
                $id_entite, $id_matiere, $id_niveau, $id_formation,
                $id_statut, $id_admin, $id_moderateur,
                $annee, $fichier_path_db, $description);
            
            if ($stmt->execute()) {
                $id_epreuve = $stmt->insert_id;
                
                // Enregistrer l'action dans gestion_epreuve
                $id_action = 1; // 1 = publier
                
                $stmt_action = $conn->prepare("INSERT INTO gestion_epreuve 
                                            (id_epreuve, id_administrateur, id_moderateur, id_utilisateur, id_action, date_action) 
                                            VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt_action->bind_param("iiiii", $id_epreuve, $id_admin, $id_moderateur, $id_utilisateur, $id_action);
                $stmt_action->execute();
                $stmt_action->close();
                
                $success = true;
                $_SESSION['message'] = ['type' => 'success', 'text' => 'Épreuve publiée avec succès!'];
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
    
    // Si des erreurs sont survenues, les stocker en session
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old_data'] = $_POST;
    }
    
    // Redirection
    header('Location: ../gerer_epreuves.php');
    exit;
} else {
    // Si tentative d'accès direct au fichier
    header('Location: ../gerer_epreuves.php');
    exit;
}

//Fonctions pour récupérer les informations nécessaires
function get_entite_info($id_entite) {
    global $conn;
    $stmt = $conn->prepare("SELECT nom FROM entite WHERE id_entite = ?");
    $stmt->bind_param("i", $id_entite);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_matiere_info($id_matiere) {
    global $conn;
    $stmt = $conn->prepare("SELECT libelle FROM matiere WHERE id_matiere = ?");
    $stmt->bind_param("i", $id_matiere);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_niveau_info($id_niveau) {
    global $conn;
    $stmt = $conn->prepare("SELECT libelle FROM niveau WHERE id_niveau = ?");
    $stmt->bind_param("i", $id_niveau);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_formation_info($id_formation) {
    global $conn;
    $stmt = $conn->prepare("SELECT libelle FROM formation WHERE id_formation = ?");
    $stmt->bind_param("i", $id_formation);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}


