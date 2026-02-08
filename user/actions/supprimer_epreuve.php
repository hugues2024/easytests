<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['user_data'])) {
    header('Location: ../../login.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'ID d\'épreuve invalide'];
    header('Location: ../gerer_epreuves.php');
    exit;
}

$id_epreuve = (int)$_GET['id'];

// Récupérer les informations de l'épreuve
$stmt = $conn->prepare("SELECT fichier_epreuve FROM epreuve WHERE id_epreuve = ?");
$stmt->bind_param("i", $id_epreuve);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Épreuve introuvable'];
    header('Location: ../gerer_epreuves.php');
    exit;
}

$epreuve = $result->fetch_assoc();
$fichier_path = '../../' . $epreuve['fichier_epreuve'];


$conn->begin_transaction();

try {
    // Supprimer les commentaires liés à l'épreuve
    $conn->query("DELETE FROM commentaire WHERE id_epreuve = $id_epreuve");
    
    // Supprimer les likes liés à l'épreuve
    $conn->query("DELETE FROM likes WHERE id_epreuve = $id_epreuve");
    
    // Supprimer les sauvegardes liées à l'épreuve
    $conn->query("DELETE FROM sauvegarde WHERE id_epreuve = $id_epreuve");
    
    // Supprimer les corrigés liés à l'épreuve (et leurs relations)
    $corriges = $conn->query("SELECT id_corrige, fichier_corrige FROM corrige WHERE id_epreuve = $id_epreuve");
    while ($corrige = $corriges->fetch_assoc()) {
        $corrige_path = '../../' . $corrige['fichier_corrige'];
        if (file_exists($corrige_path)) {
            unlink($corrige_path);
        }
        $conn->query("DELETE FROM commentaire WHERE id_corrige = " . $corrige['id_corrige']);
        $conn->query("DELETE FROM likes WHERE id_corrige = " . $corrige['id_corrige']);
        $conn->query("DELETE FROM sauvegarde WHERE id_corrige = " . $corrige['id_corrige']);
        $conn->query("DELETE FROM gestion_corrige WHERE id_corrige = " . $corrige['id_corrige']);
    }
    $conn->query("DELETE FROM corrige WHERE id_epreuve = $id_epreuve");
    
    // Supprimer l'épreuve elle-même
    $conn->query("DELETE FROM epreuve WHERE id_epreuve = $id_epreuve");
    
    // Enregistrer l'action de suppression dans gestion_epreuve
    $id_action = 3; // 3 = supprimer
    $id_admin = ($_SESSION['user_data']['role_libelle'] === 'admin') ? $_SESSION['user_data']['id'] : 0;
    $id_moderateur = ($_SESSION['user_data']['role_libelle'] === 'moderateur') ? $_SESSION['user_data']['id'] : 0;
    $id_utilisateur = ($_SESSION['user_data']['role_libelle'] === 'user') ? $_SESSION['user_data']['id'] : 0;
    
    $stmt = $conn->prepare("INSERT INTO gestion_epreuve 
                          (id_epreuve, id_administrateur, id_moderateur, id_utilisateur, id_action, date_action) 
                          VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiiii", $id_epreuve, $id_admin, $id_moderateur, $id_utilisateur, $id_action);
    $stmt->execute();
    
    // Supprimer le fichier physique
    if (file_exists($fichier_path)) {
        unlink($fichier_path);
    }
    
    // Valider la transaction
    $conn->commit();
    
    $_SESSION['message'] = ['type' => 'success', 'text' => 'Épreuve supprimée avec succès'];
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $conn->rollback();
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Erreur lors de la suppression : ' . $e->getMessage()];
}

header('Location: ../gerer_epreuves.php');
exit;