<?php
/**
 * Fonctions utilitaires pour l'application EasyTests
 */

/**
 * Redirige vers une URL avec un message flash
 * @param string $url URL de destination
 * @param string $type Type de message (success, error, warning, info)
 * @param string $message Message à afficher
 */
function redirect_with_message($url, $type = 'success', $message = '') {
    if (!empty($message)) {
        $_SESSION['message'] = [
            'type' => $type,
            'text' => $message
        ];
    }
    header("Location: $url");
    exit;
}

/**
 * Affiche un message flash et le supprime de la session
 */
function display_flash_message() {
    if (isset($_SESSION['message'])) {
        $type = $_SESSION['message']['type'];
        $text = $_SESSION['message']['text'];
        
        echo '<div class="alert alert-' . htmlspecialchars($type) . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($text);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
        
        unset($_SESSION['message']);
    }
}

/**
 * Valide et nettoie une entrée utilisateur
 * @param string $data Donnée à nettoyer
 * @return string Donnée nettoyée
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Vérifie si un fichier uploadé est valide (type et taille)
 * @param array $file Fichier $_FILES
 * @param array $allowed_types Types MIME autorisés
 * @param int $max_size Taille maximale en octets
 * @return bool|string True si valide, message d'erreur sinon
 */
function validate_uploaded_file($file, $allowed_types = ['application/pdf'], $max_size = 2097152) { // 2MB par défaut
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return "Erreur lors du téléchargement du fichier";
    }

    if (!in_array($file['type'], $allowed_types)) {
        return "Type de fichier non autorisé. Seuls les PDF sont acceptés";
    }

    if ($file['size'] > $max_size) {
        return "Le fichier est trop volumineux (max " . ($max_size / 1024 / 1024) . "MB)";
    }

    return true;
}

/**
 * Génère un nom de fichier unique pour éviter les collisions
 * @param string $filename Nom original du fichier
 * @return string Nouveau nom unique
 */
function generate_unique_filename($filename) {
    $extension = pathinfo($filename, PATHINFO_EXTENSION);
    return uniqid() . '_' . md5(time()) . '.' . $extension;
}

/**
 * Vérifie si l'utilisateur a le rôle requis
 * @param string $required_role Role requis (admin, moderateur, user)
 * @return bool
 */
function check_user_role($required_role) {
    if (!isset($_SESSION['user_data']['role_libelle'])) {
        return false;
    }
    return $_SESSION['user_data']['role_libelle'] === $required_role;
}

/**
 * Récupère les données d'une épreuve
 * @param int $id_epreuve ID de l'épreuve
 * @return array|false Données de l'épreuve ou false si non trouvée
 */
function get_epreuve_data($id_epreuve) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT e.*, m.libelle as matiere, n.libelle as niveau, 
                           f.libelle as formation, en.nom as entite, te.libelle as type_entite
                           FROM epreuve e
                           JOIN matiere m ON e.id_matiere = m.id_matiere
                           JOIN niveau n ON e.id_niveau = n.id_niveau
                           JOIN formation f ON e.id_formation = f.id_formation
                           JOIN entite en ON e.id_entite = en.id_entite
                           JOIN type_entite te ON en.id_type_entite = te.id_type_entite
                           WHERE e.id_epreuve = ?");
    $stmt->bind_param("i", $id_epreuve);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

/**
 * Vérifie si l'utilisateur courant est propriétaire de l'épreuve
 * @param int $id_epreuve ID de l'épreuve
 * @return bool
 */
function is_epreuve_owner($id_epreuve) {
    if (!isset($_SESSION['user_data'])) {
        return false;
    }
    
    global $conn;
    $user_id = $_SESSION['user_data']['id'];
    $role = $_SESSION['user_data']['role_libelle'];
    
    $query = "SELECT id_epreuve FROM epreuve WHERE id_epreuve = ? AND (";
    
    if ($role === 'admin') {
        $query .= "id_administrateur = ?";
    } elseif ($role === 'moderateur') {
        $query .= "id_moderateur = ?";
    } else {
        $query .= "id_utilisateur = ?";
    }
    
    $query .= ")";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $id_epreuve, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0;
}