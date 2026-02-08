<?php
require_once "../includes/db.php";
session_start();

if (!isset($_SESSION['loggedin'])) {
    header("Location: ../includes/auth.php");
    exit;
}

$corrige_id = (int)($_GET['id'] ?? 0);

// Récupérer le chemin du fichier
$sql = "SELECT fichier_corrige FROM corrige WHERE id_corrige = ? AND id_statut_validation = 2";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $corrige_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Corrigé non trouvé ou non validé");
}

$corrige = $result->fetch_assoc();
$filepath = '../' . $corrige['fichier_corrige']; 

// Vérifier que le fichier existe
if (!file_exists($filepath)) {
    die("Fichier non trouvé à l'emplacement: " . htmlspecialchars($filepath));
}

// Déterminer le type MIME
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $filepath);
finfo_close($finfo);

// Forcer le téléchargement
header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="'.basename($filepath).'"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filepath));

// Nettoyer tout output précédent et Envoyer le fichier
if (ob_get_level()) ob_end_clean();
readfile($filepath);
exit;
?>