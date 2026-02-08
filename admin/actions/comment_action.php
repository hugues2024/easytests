<?php
require_once "../../includes/db.php";
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

if (!isset($_SESSION['loggedin']) && ($_POST['action'] ?? '') === 'add_comment') {
    echo json_encode(['success' => false, 'message' => 'Connectez-vous pour commenter']);
    exit;
}

$action = $_POST['action'] ?? '';
$epreuve_id = (int)($_POST['epreuve_id'] ?? 0);
$corrige_id = (int)($_POST['corrige_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');
$user_id = (int)($_SESSION['user_data']['id'] ?? 0);
$user_type = $_SESSION['user_data']['role_libelle'] ?? '';

try {
    if ($action === 'add_comment') {
        if (strlen($comment) < 2) {
            throw new Exception('Le commentaire doit contenir au moins 2 caractères');
        }

        
        if ($epreuve_id === 0 && $corrige_id === 0) {
            throw new Exception('ID épreuve ou corrigé requis');
        }

        
        $sql = "INSERT INTO commentaire (contenu, date_commentaire, ";
        $params = "s";
        $values = [$comment];
        
        
        if ($epreuve_id > 0) {
            $sql .= "id_epreuve, ";
            $params .= "i";
            $values[] = $epreuve_id;
        }
        
        if ($corrige_id > 0) {
            $sql .= "id_corrige, ";
            $params .= "i";
            $values[] = $corrige_id;
        }
        
        // Ajouter la colonne utilisateur selon le rôle
        if ($user_type === 'admin') {
            $sql .= "id_administrateur) VALUES (?, NOW(), " . str_repeat("?, ", count($values) - 1) . "?)";
            $params .= "i";
            $values[] = $user_id;
        } elseif ($user_type === 'moderateur') {
            $sql .= "id_moderateur) VALUES (?, NOW(), " . str_repeat("?, ", count($values) - 1) . "?)";
            $params .= "i";
            $values[] = $user_id;
        } else {
            $sql .= "id_utilisateur) VALUES (?, NOW(), " . str_repeat("?, ", count($values) - 1) . "?)";
            $params .= "i";
            $values[] = $user_id;
        }

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($params, ...$values);

        if (!$stmt->execute()) {
            throw new Exception("Erreur d'insertion: " . $conn->error);
        }

        // Récupération des infos auteur des commentaires
        $auteur_sql = "SELECT ";
        if ($user_type === 'admin') {
            $auteur_sql .= "username AS nom, 'Admin' AS role, 'assets/images/user/admin_avatar.jpg' AS avatar FROM administrateur WHERE id_administrateur = ?";
        } elseif ($user_type === 'moderateur') {
            $auteur_sql .= "username AS nom, 'Modérateur' AS role, 'assets/images/user/moderator_avatar.jpg' AS avatar FROM moderateur WHERE id_moderateur = ?";
        } else {
            $auteur_sql .= "CONCAT(prenom, ' ', nom) AS nom, 'Utilisateur' AS role, COALESCE(profil, 'assets/images/user/avatar-2.jpg') AS avatar FROM utilisateur WHERE id_utilisateur = ?";
        }

        $stmt = $conn->prepare($auteur_sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $auteur = $stmt->get_result()->fetch_assoc();

        echo json_encode([
            'success' => true,
            'comment' => [
                'contenu' => $comment,
                'date_commentaire' => date('Y-m-d H:i:s')
            ],
            'auteur' => $auteur
        ]);
    } elseif ($action === 'get_comments') {
        if ($epreuve_id === 0 && $corrige_id === 0) {
            throw new Exception('ID épreuve ou corrigé requis');
        }

        $sql = "SELECT 
                c.id_commentaire,
                c.contenu,
                c.date_commentaire,
                CASE
                    WHEN c.id_administrateur IS NOT NULL THEN a.username
                    WHEN c.id_moderateur IS NOT NULL THEN m.username
                    WHEN c.id_utilisateur IS NOT NULL THEN CONCAT(u.prenom, ' ', u.nom)
                    ELSE 'Anonyme'
                END AS nom_complet,
                CASE
                    WHEN c.id_administrateur IS NOT NULL THEN 'Admin'
                    WHEN c.id_moderateur IS NOT NULL THEN 'Modérateur'
                    ELSE 'Utilisateur'
                END AS role,
                CASE
                    WHEN c.id_administrateur IS NOT NULL THEN 'assets/images/user/admin_avatar.jpg'
                    WHEN c.id_moderateur IS NOT NULL THEN 'assets/images/user/moderator_avatar.jpg'
                    WHEN c.id_utilisateur IS NOT NULL THEN COALESCE(u.profil, 'assets/images/user/avatar-2.jpg')
                    ELSE 'assets/images/user/avatar-2.jpg'
                END AS avatar
                FROM commentaire c
                LEFT JOIN utilisateur u ON c.id_utilisateur = u.id_utilisateur
                LEFT JOIN moderateur m ON c.id_moderateur = m.id_moderateur
                LEFT JOIN administrateur a ON c.id_administrateur = a.id_administrateur
                WHERE ";

        $params = "";
        $values = [];

        if ($epreuve_id > 0 && $corrige_id > 0) {
            $sql .= "(c.id_epreuve = ? OR c.id_corrige = ?)";
            $params = "ii";
            $values = [$epreuve_id, $corrige_id];
        } elseif ($epreuve_id > 0) {
            $sql .= "c.id_epreuve = ?";
            $params = "i";
            $values = [$epreuve_id];
        } elseif ($corrige_id > 0) {
            $sql .= "c.id_corrige = ?";
            $params = "i";
            $values = [$corrige_id];
        }

        $sql .= " ORDER BY c.date_commentaire DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($params, ...$values);
        $stmt->execute();
        $result = $stmt->get_result();

        echo json_encode([
            'success' => true,
            'comments' => $result->fetch_all(MYSQLI_ASSOC)
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>