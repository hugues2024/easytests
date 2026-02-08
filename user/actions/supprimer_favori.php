<?php
session_start();
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

// C'est pour vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_data'])) {
    header('Location: ../../login.php');
    exit;
}


if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'ID de favori invalide'];
    header('Location: ../gestion_favoris.php');
    exit;
}

$id_sauvegarde = (int)$_GET['id'];


$user_id = $_SESSION['user_data']['id'];
$user_role = $_SESSION['user_data']['role_libelle'];


if ($user_role === 'admin') {
    $id_field = 'id_administrateur';
} elseif ($user_role === 'moderateur') {
    $id_field = 'id_moderateur';
} else {
    $id_field = 'id_utilisateur';
}


$stmt_check = $conn->prepare("SELECT id_sauvegarde FROM sauvegarde WHERE id_sauvegarde = ? AND $id_field = ?");
$stmt_check->bind_param("ii", $id_sauvegarde, $user_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows === 0) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Favori introuvable ou non autorisé'];
    header('Location: ../gestion_favoris.php');
    exit;
}

// Supprimer le favori
$stmt = $conn->prepare("DELETE FROM sauvegarde WHERE id_sauvegarde = ?");
$stmt->bind_param("i", $id_sauvegarde);

if ($stmt->execute()) {
    
} else {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Erreur lors de la suppression du favori'];
}

header('Location: ../gestion_favoris.php');
exit;