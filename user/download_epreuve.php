<?php
require_once "../includes/db.php";
session_start();

if (!isset($_SESSION['loggedin'])) {
    header("Location: ../includes/auth.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("ID d'épreuve manquant");
}

$id_epreuve = (int)$_GET['id'];

// Récupérer le nom du fichier
$query = $conn->prepare("SELECT fichier_epreuve FROM epreuve WHERE id_epreuve = ?");
$query->bind_param("i", $id_epreuve);
$query->execute();
$result = $query->get_result();
$epreuve = $result->fetch_assoc();
$query->close();

if (!$epreuve) {
    die("Épreuve non trouvée");
}

// Chemin complet du fichier
$filepath = __DIR__ . '/../uploads/epreuves/' . basename($epreuve['fichier_epreuve']);

// Vérifier que le fichier existe
if (!file_exists($filepath)) {
    die("Fichier non trouvé: " . $filepath);
}

// Vérifier que c'est bien un fichier PDF
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $filepath);
finfo_close($finfo);

if ($mime != 'application/pdf') {
    die("Le fichier n'est pas un PDF valide");
}

// Nom du fichier pour le téléchargement
$filename = basename($filepath);

// Nettoyer tout output précédent
if (ob_get_level()) ob_end_clean();

// Envoyer les headers pour forcer le téléchargement
header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . filesize($filepath));

// Lire le fichier et l'envoyer au navigateur
readfile($filepath);
exit;
?>