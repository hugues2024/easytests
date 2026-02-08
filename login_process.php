<?php
session_start();
require_once 'includes/db.php';

function redirect($url, $message = null, $type = 'error')
{
    if ($message) {
        $_SESSION['message'] = ['text' => $message, 'type' => $type];
    }
    header("Location: $url");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $identifier = $_POST['identifier'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        redirect('login.php', 'Veuillez remplir tous les champs.', 'error');
    }

    $isAuthenticated = false;
    $user_data_session = [];

    // 1. Vérification dans la table 'utilisateur' (avec email)
    $stmt = $conn->prepare("SELECT id_utilisateur, email, password, nom, prenom, sexe, profil, id_role, statut_profil 
                           FROM utilisateur WHERE email = ?");
    if (!$stmt) {
        error_log("Erreur préparation requête utilisateur: " . $conn->error);
        redirect('login.php', 'Erreur interne du serveur.', 'error');
    }
    $stmt->bind_param("s", $identifier);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            if ($user['statut_profil'] === 'inactif') {
                redirect('login.php', 'Votre compte a été désactivé par l\'administrateur.', 'error');
            }
            $isAuthenticated = true;
            $user_data_session = [
                'id' => $user['id_utilisateur'],
                'email' => $user['email'],
                'nom_display' => $user['prenom'] . ' ' . $user['nom'],
                'role_id' => $user['id_role'],
                'profil_img' => $user['profil'] ?? '', 
                'statut' => $user['statut_profil'],
                'sexe' => $user['sexe'], 
            ];
        }
    }
    $stmt->close();

    // 2. Vérification dans la table 'moderateur' (avec username)
    if (!$isAuthenticated) {
        $stmt = $conn->prepare("SELECT id_moderateur, username, email, password, id_role, 'actif' as statut_profil 
                               FROM moderateur WHERE username = ?");
        if (!$stmt) {
            error_log("Erreur préparation requête modérateur: " . $conn->error);
            redirect('login.php', 'Erreur interne du serveur.', 'error');
        }
        $stmt->bind_param("s", $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $isAuthenticated = true;
                $user_data_session = [
                    'id' => $user['id_moderateur'],
                    'email' => $user['email'],
                    'nom_display' => $user['username'],
                    'role_id' => $user['id_role'],
                    'profil_img' => 'assets/images/user/moderator_avatar.jpg',
                    'statut' => $user['statut_profil']
                ];
            }
        }
        $stmt->close();
    }

    // 3. Vérification dans la table 'administrateur' (avec username)
    if (!$isAuthenticated) {
        $stmt = $conn->prepare("SELECT id_administrateur, username, email, password, id_role, 'actif' as statut_profil 
                               FROM administrateur WHERE username = ?");
        if (!$stmt) {
            error_log("Erreur préparation requête administrateur: " . $conn->error);
            redirect('login.php', 'Erreur interne du serveur.', 'error');
        }
        $stmt->bind_param("s", $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $isAuthenticated = true;
                $user_data_session = [
                    'id' => $user['id_administrateur'],
                    'email' => $user['email'],
                    'nom_display' => $user['username'],
                    'role_id' => $user['id_role'],
                    'profil_img' => 'assets/images/user/admin_avatar.jpg',
                    'statut' => $user['statut_profil']
                ];
            }
        }
        $stmt->close();
    }

    // Finalisation de la connexion
    if ($isAuthenticated) {
        $_SESSION['loggedin'] = true;

        $stmt_role = $conn->prepare("SELECT libelle FROM role WHERE id_role = ?");
        if ($stmt_role) {
            $stmt_role->bind_param("i", $user_data_session['role_id']);
            $stmt_role->execute();
            $role_result = $stmt_role->get_result();
            $user_data_session['role_libelle'] = $role_result->fetch_assoc()['libelle'] ?? 'Inconnu';
            $stmt_role->close();
        } else {
            $user_data_session['role_libelle'] = 'Erreur rôle';
        }

        $_SESSION['user_data'] = $user_data_session;

        $redirectMap = [
            'user' => 'user/dashboard.php',
            'moderateur' => 'moderator/dashboard.php',
            'admin' => 'admin/dashboard.php'
        ];

        $redirectTo = $redirectMap[$user_data_session['role_libelle']] ?? 'login.php';
        redirect($redirectTo);
    } else {
        redirect('login.php', 'Identifiants incorrects. Veuillez réessayer.', 'error');
    }
} else {
    redirect('login.php', 'Accès non autorisé.', 'error');
}
