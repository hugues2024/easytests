<?php
// Vérification admin avant tout output
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
    die(json_encode(['success' => false, 'message' => 'Accès direct interdit']));
}

session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['user_data']['role_libelle'] !== 'admin') {
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'Permissions insuffisantes']));
}

require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json');

try {
    $json = file_get_contents('php://input');
    if (empty($json)) {
        throw new Exception('Données manquantes');
    }

    $data = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Données JSON invalides');
    }

    $user_id = (int)($data['user_id'] ?? 0);
    $action = $data['action'] ?? '';

    if (!$user_id || !in_array($action, ['activate', 'deactivate', 'delete'])) {
        throw new Exception('Paramètres invalides');
    }

    $conn->begin_transaction();

    if ($action === 'activate' || $action === 'deactivate') {
        // Activation/désactivation de l'utilisateur
        $status = $action === 'activate' ? 'actif' : 'inactif';
        $stmt = $conn->prepare("UPDATE utilisateur SET statut_profil = ? WHERE id_utilisateur = ?");
        $stmt->bind_param("si", $status, $user_id);
        $stmt->execute();
    } elseif ($action === 'delete') {
        // 1. Supprimer les interactions (gestion_epreuve et gestion_corrige)
        $tables = [
            'gestion_epreuve' => 'id_utilisateur',
            'gestion_corrige' => 'id_utilisateur',
            'commentaire' => 'id_utilisateur',
            'likes' => 'id_utilisateur',
            'sauvegarde' => 'id_utilisateur'
        ];

        foreach ($tables as $table => $column) {
            $stmt = $conn->prepare("DELETE FROM $table WHERE $column = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
        }

        // 2. Supprimer les fichiers des épreuves/corrigés créés par l'utilisateur
        $files_to_delete = [];

        // Épreuves publiées par l'utilisateur
        $epreuves = $conn->query("
            SELECT e.fichier_epreuve 
            FROM epreuve e
            JOIN gestion_epreuve ge ON e.id_epreuve = ge.id_epreuve
            WHERE ge.id_utilisateur = $user_id AND ge.id_action = 1
        ");

        while ($row = $epreuves->fetch_assoc()) {
            if (!empty($row['fichier_epreuve'])) {
                $files_to_delete[] = $row['fichier_epreuve'];
            }
        }

        // Corrigés publiés par l'utilisateur
        $corriges = $conn->query("
            SELECT c.fichier_corrige 
            FROM corrige c
            JOIN gestion_corrige gc ON c.id_corrige = gc.id_corrige
            WHERE gc.id_utilisateur = $user_id AND gc.id_action = 1
        ");

        while ($row = $corriges->fetch_assoc()) {
            if (!empty($row['fichier_corrige'])) {
                $files_to_delete[] = $row['fichier_corrige'];
            }
        }

        // Suppression des fichiers physiques
        foreach ($files_to_delete as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }

        // 3. Supprimer l'utilisateur
        $conn->query("DELETE FROM utilisateur WHERE id_utilisateur = $user_id");
    }

    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    error_log("Erreur gestion compte: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
