<?php
session_start(); 

require_once 'includes/db.php'; 

function redirect($url, $message = null, $type = 'error') {
    if ($message) {
        $_SESSION['message'] = ['text' => $message, 'type' => $type];
    }
    header("Location: $url");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $sexe = $_POST['sexe'] ?? '';

    // --- Validation des champs ---
    if (empty($prenom) || empty($nom) || empty($email) || empty($password) || empty($confirm_password) || empty($sexe)) {
        redirect('inscription.php', 'Veuillez remplir tous les champs.', 'error');
    }

    // Valider le format de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirect('inscription.php', 'Format d\'email invalide.', 'error');
    }

    // Vérifier si les mots de passe correspondent
    if ($password !== $confirm_password) {
        redirect('inscription.php', 'Les mots de passe ne correspondent pas.', 'error');
    }

    // Vérifier la longueur du mot de passe (nous avons choisit au minimum 6 caractères)
    if (strlen($password) < 6) {
        redirect('inscription.php', 'Le mot de passe doit contenir au moins 6 caractères.', 'error');
    }
    // Vérifier le sexe
    $valid_sexes = ['m', 'f']; 
    if (!in_array($sexe, $valid_sexes)) {
        redirect('inscription.php', 'Sexe non valide. Veuillez choisir Masculin ou Féminin.', 'error');
    }

    // --- ON vérifie si l'email existe déjà ---
    $stmt_check_email = $conn->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ?");
    if ($stmt_check_email === false) {
        error_log("Failed to prepare email check statement: " . $conn->error);
        redirect('inscription.php', 'Erreur interne du serveur lors de la vérification de l\'email.', 'error');
    }
    $stmt_check_email->bind_param("s", $email);
    $stmt_check_email->execute();
    $stmt_check_email->store_result(); 
    
    if ($stmt_check_email->num_rows > 0) {
        $stmt_check_email->close();
        redirect('inscription.php', 'Cet email est déjà sur la plateforme. Veuillez en choisir un autre.', 'error');
    }
    $stmt_check_email->close();

    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    
    $stmt_insert = $conn->prepare("INSERT INTO utilisateur (nom, prenom, email, password, sexe, id_role) VALUES (?, ?, ?, ?, ?, ?)");

    if ($stmt_insert === false) {
        error_log("Failed to prepare insert statement: " . $conn->error);
        redirect('inscription.php', 'Erreur interne du serveur lors de l\'inscription.', 'error');
    }

    $id_role_utilisateur = 3; 
    $stmt_insert->bind_param("sssssi", $nom, $prenom, $email, $hashed_password, $sexe, $id_role_utilisateur);

    if ($stmt_insert->execute()) {
        redirect('login.php', 'Inscription réussie ! Vous pouvez maintenant vous connecter.', 'success');
    } else {
        error_log("Error inserting user: " . $stmt_insert->error);
        redirect('inscription.php', 'Erreur lors de l\'inscription. Veuillez réessayer.', 'error');
    }

    $stmt_insert->close();

} else {
    redirect('inscription.php', 'Accès non autorisé.', 'error');
}
?>