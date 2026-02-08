<?php
session_start();
require_once "includes/db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST['token'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_password !== $confirm_password) {
        $_SESSION['message'] = [
            'type' => 'error',
            'text' => "Les mots de passe ne correspondent pas."
        ];
        header("Location: reset-password.php?token=" . urlencode($token));
        exit;
    }

    // Vérifier que le token est valide et non expiré
    $stmt = $conn->prepare("SELECT * FROM reset_tokens WHERE token = ? AND expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        $_SESSION['message'] = [
            'type' => 'error',
            'text' => "Code invalide ou expiré."
        ];
        header("Location: reset-password.php?token=" . urlencode($token));
        exit;
    }

    $token_data = $result->fetch_assoc();
    $user_id = $token_data['user_id'];

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE utilisateur SET password = ? WHERE id_utilisateur = ?");
    $stmt->bind_param("si", $hashed_password, $user_id);
    $stmt->execute();

    // Suppression du token après utilisation complète
    $del = $conn->prepare("DELETE FROM reset_tokens WHERE user_id = ?");
    $del->bind_param("i", $user_id);
    $del->execute();

    $_SESSION['message'] = [
        'type' => 'success',
        'text' => "Votre mot de passe a été mis à jour avec succès. Vous pouvez maintenant vous connecter."
    ];
    header("Location: login.php");
    exit;

} else {
    $_SESSION['message'] = [
        'type' => 'error',
        'text' => "Requête invalide."
    ];
    header("Location: forgot-password.php");
    exit;
}
?>
