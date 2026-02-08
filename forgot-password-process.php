<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "includes/db.php";

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// Génération de token(lien)
function generateToken($length = 50) {
    return bin2hex(random_bytes($length));
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["email"])) {
    $email = trim($_POST["email"]);

    // Vérifier si l'email existe
    $stmt = $conn->prepare("SELECT id_utilisateur, prenom FROM utilisateur WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $user_id = $user["id_utilisateur"];
        $prenom = $user["prenom"];
        $token = generateToken(20);
        $expiry = date("Y-m-d H:i:s", strtotime("+2 hour"));

        // Créer la table si elle n'existe pas
        $conn->query("CREATE TABLE IF NOT EXISTS reset_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(100) NOT NULL,
            expires_at DATETIME NOT NULL,
            FOREIGN KEY (user_id) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
        )");

        // Supprimer anciens tokens pour cet utilisateur
        $del = $conn->prepare("DELETE FROM reset_tokens WHERE user_id = ?");
        $del->bind_param("i", $user_id);
        $del->execute();

        // Insérer le nouveau token
        $insert = $conn->prepare("INSERT INTO reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
        $insert->bind_param("iss", $user_id, $token, $expiry);
        $insert->execute();

        // Lien de réinitialisation avec le token
        $reset_link = "http://localhost/easytests/reset-password.php?token=$token";

        // Préparer l'email
        $subject = "Reinitialisation de votre mot de passe - Easytests";
        $body = <<<HTML
        <p>Bonjour <strong>$prenom</strong>,</p>
        <p>Nous avons reçu une demande de réinitialisation de votre mot de passe.</p>
        <p>Veuillez cliquer sur le lien ci-dessous pour créer un nouveau mot de passe :</p>
        <p><a href="$reset_link" style="color:blue; font-weight:bold;">Réinitialiser mon mot de passe</a></p>
        <p><em>Ce lien est valable pendant 1 heure.</em></p>
        <hr>
        <p>Si vous n'avez pas demandé cette action, ignorez cet e-mail.</p>
        <p style="color:gray;font-size:13px;">- L'équipe Easytests</p>
        HTML;

        // Envoyer l'e-mail
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'huguesmariehounkpatin1@gmail.com'; // Ton email
            $mail->Password   = 'zijl dsyb qxyp lklk'; // Mot de passe d’application
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            $mail->setFrom('no-reply@easytests.com', 'Easytests');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            $mail->send();

            $_SESSION['message'] = [
                'type' => 'success',
                'text' => "Un lien de réinitialisation a été envoyé à votre adresse email."
            ];
        } catch (Exception $e) {
            $_SESSION['message'] = [
                'type' => 'error',
                'text' => "L'e-mail n'a pas pu être envoyé. Réessayez"
            ];
        }
    } else {
        $_SESSION['message'] = [
            'type' => 'error',
            'text' => "Aucun compte ne correspond à cet email."
        ];
    }

    header("Location: forgot-password.php");
    exit;
} else {
    $_SESSION['message'] = [
        'type' => 'error',
        'text' => "Veuillez entrer une adresse email."
    ];
    header("Location: forgot-password.php");
    exit;
}
?>
