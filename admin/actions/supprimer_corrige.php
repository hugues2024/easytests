<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_data'])) {
    header('Location: ../../login.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'ID de corrigé invalide'];
    header('Location: ../gerer_corriges.php');
    exit;
}

$id_corrige = (int)$_GET['id'];

// Récupérer les informations du corrigé
$stmt = $conn->prepare("SELECT fichier_corrige FROM corrige WHERE id_corrige = ?");
$stmt->bind_param("i", $id_corrige);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Corrigé introuvable'];
    header('Location: ../gerer_corriges.php');
    exit;
}

$corrige = $result->fetch_assoc();
$fichier_path = '../../' . $corrige['fichier_corrige'];

// Début de la transaction
$conn->begin_transaction();

try {
    $conn->query("DELETE FROM commentaire WHERE id_corrige = $id_corrige");
    
    $conn->query("DELETE FROM likes WHERE id_corrige = $id_corrige");
    
    $conn->query("DELETE FROM sauvegarde WHERE id_corrige = $id_corrige");
    
    $conn->query("DELETE FROM corrige WHERE id_corrige = $id_corrige");
    
    // 5. Enregistrer l'action de suppression dans gestion_corrige
    $id_action = 3; // 3 = supprimer
    $id_admin = ($_SESSION['user_data']['role_libelle'] === 'admin') ? $_SESSION['user_data']['id'] : 0;
    $id_moderateur = ($_SESSION['user_data']['role_libelle'] === 'moderateur') ? $_SESSION['user_data']['id'] : 0;
    $id_utilisateur = ($_SESSION['user_data']['role_libelle'] === 'user') ? $_SESSION['user_data']['id'] : 0;
    
    $stmt = $conn->prepare("INSERT INTO gestion_corrige 
                          (id_corrige, id_administrateur, id_moderateur, id_utilisateur, id_action, date_action) 
                          VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiiii", $id_corrige, $id_admin, $id_moderateur, $id_utilisateur, $id_action);
    $stmt->execute();
    
    if (file_exists($fichier_path)) {
        unlink($fichier_path);
    }
    
    $conn->commit();
    
    $_SESSION['message'] = ['type' => 'success', 'text' => 'Corrigé supprimé avec succès'];
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $conn->rollback();
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Erreur lors de la suppression : ' . $e->getMessage()];
}

header('Location: ../gerer_corriges.php');
exit;