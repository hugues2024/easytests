<?php

error_log("=== REQUÊTE REÇUE ===");
error_log("Méthode : " . $_SERVER['REQUEST_METHOD']);
error_log("Headers : " . json_encode(getallheaders()));
error_log("Données POST : " . file_get_contents('php://input'));
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log des requêtes pour debugging
error_log("=== DEBUT actions.php ===");
error_log("Method: " . $_SERVER['REQUEST_METHOD']);
error_log("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'non défini'));
error_log("Raw input: " . file_get_contents('php://input'));


// Forcer le header JSON dès le début
header('Content-Type: application/json; charset=utf-8');


// Vérifier si l'utilisateur est connecté et a les permissions (admin ou modérateur)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_data'])) {
    error_log("Erreur: utilisateur non connecté");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$user_info = $_SESSION['user_data'];
error_log("Utilisateur connecté: " . json_encode($user_info));


if (!in_array($user_info['role_libelle'], ['admin', 'moderateur'])) {
    error_log("Erreur: permissions insuffisantes, rôle: " . $user_info['role_libelle']);
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permissions insuffisantes']);
    exit;
}

require_once '../includes/db.php';

// Récupérer les données 
$input = file_get_contents('php://input');
error_log("Input reçu: " . $input);

if (empty($input)) {
    error_log("Erreur: input vide");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Aucune donnée reçue']);
    exit;
}

$data = json_decode($input, true);
error_log("Données décodées: " . json_encode($data));

if (!$data || json_last_error() !== JSON_ERROR_NONE) {
    error_log("Erreur JSON: " . json_last_error_msg());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données JSON invalides: ' . json_last_error_msg()]);
    exit;
}

$doc_type = $data['doc_type'] ?? '';
$doc_id = (int)($data['doc_id'] ?? 0);
$action = $data['action'] ?? '';
$motif = $data['motif'] ?? '';

error_log("Paramètres extraits - doc_type: $doc_type, doc_id: $doc_id, action: $action, motif: $motif");

// Validation des données
if (!in_array($doc_type, ['epreuve', 'corrige']) || $doc_id <= 0 || !in_array($action, ['accept', 'reject'])) {
    error_log("Erreur: paramètres invalides");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
    exit;
}

// Si c'est un rejet et qu'il n'y a pas de motif, renvoyer une erreur
if ($action === 'reject' && empty(trim($motif))) {
    error_log("Erreur: motif de rejet manquant");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le motif de rejet est obligatoire']);
    exit;
}

try {
    // Déterminer le nouveau statut et les champs à mettre à jour
    $nouveau_statut = ($action === 'accept') ? 2 : 3; // 2 = validé, 3 = rejeté
    
    // Déterminer qui fait l'action entre l'admin et le modérateur)
    $champ_validateur = '';
    $id_validateur = 0;
    
    if ($user_info['role_libelle'] === 'admin') {
        $champ_validateur = 'id_administrateur';
        $id_validateur = (int)$user_info['id'];
    } elseif ($user_info['role_libelle'] === 'moderateur') {
        $champ_validateur = 'id_moderateur';
        $id_validateur = (int)$user_info['id'];
    }
    
    error_log("Validateur: $champ_validateur = $id_validateur");
    
    // Vérifier que l'utilisateur a un ID valide
    if ($id_validateur <= 0) {
        throw new Exception('ID utilisateur invalide');
    }
    
    // Ici on vas au moins vérifier d'abord si le document existe et est en attente 
    if ($doc_type === 'epreuve') {
        $check_sql = "SELECT id_epreuve, id_statut_validation FROM epreuve WHERE id_epreuve = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        if (!$check_stmt) {
            throw new Exception('Erreur de préparation de la requête de vérification: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($check_stmt, "i", $doc_id);
        mysqli_stmt_execute($check_stmt);
        $result = mysqli_stmt_get_result($check_stmt);
        $document = mysqli_fetch_assoc($result);
        mysqli_stmt_close($check_stmt);
        
        if (!$document) {
            throw new Exception('Épreuve non trouvée');
        }
        
        if ($document['id_statut_validation'] != 1) {
            $status_names = [1 => 'en attente', 2 => 'validée', 3 => 'rejetée'];
            $current_status = $status_names[$document['id_statut_validation']] ?? 'inconnu';
            throw new Exception("Cette épreuve est déjà $current_status");
        }
        
    } else { // pour un corrige:
        $check_sql = "SELECT id_corrige, id_statut_validation FROM corrige WHERE id_corrige = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        if (!$check_stmt) {
            throw new Exception('Erreur de préparation de la requête de vérification: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($check_stmt, "i", $doc_id);
        mysqli_stmt_execute($check_stmt);
        $result = mysqli_stmt_get_result($check_stmt);
        $document = mysqli_fetch_assoc($result);
        mysqli_stmt_close($check_stmt);
        
        if (!$document) {
            throw new Exception('Corrigé non trouvé');
        }
        
        if ($document['id_statut_validation'] != 1) {
            $status_names = [1 => 'en attente', 2 => 'validé', 3 => 'rejeté'];
            $current_status = $status_names[$document['id_statut_validation']] ?? 'inconnu';
            throw new Exception("Ce corrigé est déjà $current_status");
        }
    }
    
    error_log("Document trouvé et valide pour traitement");
    
    // Construire la requête selon le type de document
    if ($doc_type === 'epreuve') {
        // Pour les épreuves, on met à jour l'id du validateur selon le rôle
        if ($user_info['role_libelle'] === 'admin') {
            $sql = "UPDATE epreuve SET 
                    id_statut_validation = ?, 
                    id_administrateur = ?";
        } else {
            $sql = "UPDATE epreuve SET 
                    id_statut_validation = ?, 
                    id_moderateur = ?";
        }
        
        $params = [$nouveau_statut, $id_validateur];
        $types = "ii";
        
        // Ajouter le motif si c'est un rejet
        if ($action === 'reject') {
            $sql .= ", motif = ?";
            $params[] = $motif;
            $types .= "s";
        } else {
            // Effacer le motif en cas d'acceptation
            $sql .= ", motif = NULL";
        }
        
        $sql .= " WHERE id_epreuve = ?";
        $params[] = $doc_id;
        $types .= "i";
        
    } else { // corrige
        // Pour les corrigés on fais la même chose mais avec le champ id_moderateur ou id_administrateur
        if ($user_info['role_libelle'] === 'admin') {
            $sql = "UPDATE corrige SET 
                    id_statut_validation = ?, 
                    id_administrateur = ?";
        } else {
            $sql = "UPDATE corrige SET 
                    id_statut_validation = ?, 
                    id_moderateur = ?";
        }
        
        $params = [$nouveau_statut, $id_validateur];
        $types = "ii";
        
        // Ajouter le motif si c'est un rejet
        if ($action === 'reject') {
            $sql .= ", motif = ?";
            $params[] = $motif;
            $types .= "s";
        } else {
            // Effacer le motif en cas d'acceptation
            $sql .= ", motif = NULL";
        }
        
        $sql .= " WHERE id_corrige = ?";
        $params[] = $doc_id;
        $types .= "i";
    }
    
    error_log("Requête SQL à exécuter: $sql");
    error_log("Paramètres: " . json_encode($params));
    
    // Exécuter la requête
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new Exception('Erreur de préparation de la requête: ' . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Erreur d\'exécution de la requête: ' . mysqli_stmt_error($stmt));
    }
    
    $affected_rows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    
    error_log("Lignes affectées: $affected_rows");
    
    if ($affected_rows === 0) {
        throw new Exception('Aucune modification effectuée');
    }
    
    // Enregistrer l'action dans la table de gestion appropriée (gestion_epreuve ou gestion_corrige)
    $action_id = ($action === 'accept') ? 9 : 10; // 9 = valider, 10 = rejeter
    
    if ($doc_type === 'epreuve') {
        $log_sql = "INSERT INTO gestion_epreuve (id_epreuve, " . $champ_validateur . ", id_action) VALUES (?, ?, ?)";
    } else {
        $log_sql = "INSERT INTO gestion_corrige (id_corrige, " . $champ_validateur . ", id_action) VALUES (?, ?, ?)";
    }
    
    $log_stmt = mysqli_prepare($conn, $log_sql);
    if ($log_stmt) {
        mysqli_stmt_bind_param($log_stmt, "iii", $doc_id, $id_validateur, $action_id);
        $log_result = mysqli_stmt_execute($log_stmt);
        error_log("Log de l'action enregistré: " . ($log_result ? 'succès' : 'échec'));
        mysqli_stmt_close($log_stmt);
    }
    
    // Succès
    $action_text = ($action === 'accept') ? 'validé' : 'rejeté';
    $doc_text = ($doc_type === 'epreuve') ? 'Épreuve' : 'Corrigé';
    
    $response = [
        'success' => true, 
        'message' => "$doc_text $action_text avec succès",
        'affected_rows' => $affected_rows,
        'new_status' => $nouveau_statut
    ];
    
    error_log("Réponse de succès: " . json_encode($response));
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Exception: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Error $e) {
    error_log("Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur fatale: ' . $e->getMessage()]);
}

error_log("=== FIN actions.php ===");
?>


