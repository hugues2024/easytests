<?php
require_once "../../includes/db.php";
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}

if (!isset($_SESSION['loggedin'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}

$id_corrige = (int)($_POST['id_corrige'] ?? 0);
$user_id = (int)($_SESSION['user_data']['id'] ?? 0);
$user_type = $_SESSION['user_data']['role_libelle'] ?? '';

// Vérifier si l'utilisateur a déjà liké
$check_like_sql = "SELECT * FROM likes WHERE id_corrige = $id_corrige AND ";
if ($user_type === 'admin') {
    $check_like_sql .= "id_administrateur = $user_id";
} elseif ($user_type === 'moderateur') {
    $check_like_sql .= "id_moderateur = $user_id";
} else {
    $check_like_sql .= "id_utilisateur = $user_id";
}

$check_like = mysqli_query($conn, $check_like_sql);

if (mysqli_num_rows($check_like) > 0) {
    // Retirer le like
    $delete_like_sql = "DELETE FROM likes WHERE id_corrige = $id_corrige AND ";
    if ($user_type === 'admin') {
        $delete_like_sql .= "id_administrateur = $user_id";
    } elseif ($user_type === 'moderateur') {
        $delete_like_sql .= "id_moderateur = $user_id";
    } else {
        $delete_like_sql .= "id_utilisateur = $user_id";
    }
    mysqli_query($conn, $delete_like_sql);
    mysqli_query($conn, "UPDATE corrige SET nombre_like = nombre_like - 1 WHERE id_corrige = $id_corrige");
} else {
    // Ajouter le like
    $insert_like_sql = "INSERT INTO likes (id_corrige, ";
    if ($user_type === 'admin') {
        $insert_like_sql .= "id_administrateur";
    } elseif ($user_type === 'moderateur') {
        $insert_like_sql .= "id_moderateur";
    } else {
        $insert_like_sql .= "id_utilisateur";
    }
    $insert_like_sql .= ") VALUES ($id_corrige, $user_id)";

    mysqli_query($conn, $insert_like_sql);
    mysqli_query($conn, "UPDATE corrige SET nombre_like = nombre_like + 1 WHERE id_corrige = $id_corrige");
}

header("Location: " . $_SERVER['HTTP_REFERER']);
exit;
?>