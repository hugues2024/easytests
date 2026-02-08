<?php
require_once "../../includes/db.php";
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

if (!isset($_SESSION['loggedin'])) {
    echo json_encode(['success' => false, 'message' => 'Connectez-vous pour gérer vos favoris']);
    exit;
}

$action = $_POST['action'] ?? '';
$epreuve_id = (int)($_POST['epreuve_id'] ?? 0);
$corrige_id = (int)($_POST['corrige_id'] ?? 0);
$user_id = (int)($_SESSION['user_data']['id'] ?? 0);
$user_type = $_SESSION['user_data']['role_libelle'] ?? '';

try {
    // Déterminer si c'est pour une épreuve ou un corrigé
    $id_field = '';
    $id_value = 0;
    
    if ($epreuve_id > 0) {
        $id_field = 'id_epreuve';
        $id_value = $epreuve_id;
    } elseif ($corrige_id > 0) {
        $id_field = 'id_corrige';
        $id_value = $corrige_id;
    } else {
        throw new Exception("Aucun ID valide fourni");
    }

    $where_condition = "$id_field = $id_value AND ";
    if ($user_type === 'admin') {
        $where_condition .= "id_administrateur = $user_id";
    } elseif ($user_type === 'moderateur') {
        $where_condition .= "id_moderateur = $user_id";
    } else {
        $where_condition .= "id_utilisateur = $user_id";
    }

    if ($action === 'add') {
        // Vérifier si c'est déjà en favoris
        $check_fav = $conn->query("SELECT id_sauvegarde FROM sauvegarde WHERE $where_condition");
        
        if ($check_fav->num_rows === 0) {
            // Ajouter aux favoris
            $insert_sql = "INSERT INTO sauvegarde ($id_field, ";
            if ($user_type === 'admin') {
                $insert_sql .= "id_administrateur";
            } elseif ($user_type === 'moderateur') {
                $insert_sql .= "id_moderateur";
            } else {
                $insert_sql .= "id_utilisateur";
            }
            $insert_sql .= ") VALUES (?, ?)";
            
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param("ii", $id_value, $user_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Erreur lors de l'ajout aux favoris");
            }
        }
        
        echo json_encode(['success' => true, 'is_favorite' => true]);
    } elseif ($action === 'remove') {
        // Retirer des favoris
        $delete_sql = "DELETE FROM sauvegarde WHERE $where_condition";
        if (!$conn->query($delete_sql)) {
            throw new Exception("Erreur lors de la suppression des favoris");
        }
        
        echo json_encode(['success' => true, 'is_favorite' => false]);
    } else {
        throw new Exception("Action non reconnue");
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>


