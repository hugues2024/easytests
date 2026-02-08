<?php

session_start();

require_once "../includes/db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['loggedin'])) {
    header('Location: ../login.php');
    exit;
}

$user = $_SESSION['user_data'];
$id = $user['id'];
$role_id = $user['role_id'];

$info = [];

switch ($role_id) {
    case 1:
        $sql = "SELECT * FROM administrateur WHERE id_administrateur = ?";
        break;
    case 2:
        $sql = "SELECT * FROM moderateur WHERE id_moderateur = ?";
        break;
    case 3:
        $sql = "SELECT * FROM utilisateur WHERE id_utilisateur = ?";
        break;
    default:
        exit;
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$info = $result->fetch_assoc();

// Déterminer l'avatar par défaut selon le rôle
switch ($role_id) {
    case 1: // Administrateur
        $default_avatar = 'assets/images/user/admin_avatar.jpg';
        break;
    case 2: // Modérateur
        $default_avatar = 'assets/images/user/moderator_avatar.jpg';
        break;
    case 3: // Utilisateur
        $default_avatar = (isset($info['sexe']) && $info['sexe'] == 'f') ? 
            'assets/images/user/avatar-1.jpg' : 
            'assets/images/user/avatar-2.jpg';
        break;
    default:
        $default_avatar = 'assets/images/user/avatar-2.jpg';
}

// Si le connecté n'a pas de photo de profil, l'on utilise l'avatar par défaut
$profil_img = !empty($info['profil']) ? $info['profil'] : $default_avatar;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Initialiser le message de succès
    $_SESSION['toast_message'] = "Aucune modification détectée.";
    
    // Gestion du mot de passe si les champs sont remplis
    if (!empty($_POST['current_password']) && !empty($_POST['new_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        
        // Vérifier le mot de passe actuel
        switch ($role_id) {
            case 1:
                $check_sql = "SELECT password FROM administrateur WHERE id_administrateur = ?";
                break;
            case 2:
                $check_sql = "SELECT password FROM moderateur WHERE id_moderateur = ?";
                break;
            case 3:
                $check_sql = "SELECT password FROM utilisateur WHERE id_utilisateur = ?";
                break;
        }
        
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $db_password = $check_result->fetch_assoc()['password'];
        
        if (password_verify($current_password, $db_password)) {
            // Mettre à jour le mot de passe
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            switch ($role_id) {
                case 1:
                    $update_sql = "UPDATE administrateur SET password = ? WHERE id_administrateur = ?";
                    break;
                case 2:
                    $update_sql = "UPDATE moderateur SET password = ? WHERE id_moderateur = ?";
                    break;
                case 3:
                    $update_sql = "UPDATE utilisateur SET password = ? WHERE id_utilisateur = ?";
                    break;
            }
            
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $hashed_password, $id);
            
            if ($update_stmt->execute()) {
                $_SESSION['toast_message'] = "Mot de passe mis à jour avec succès.";
            } else {
                $_SESSION['toast_message'] = "Erreur lors de la mise à jour du mot de passe.";
            }
        } else {
            $_SESSION['toast_message'] = "Mot de passe actuel incorrect.";
        }
    }

    // Upload image s'il y en a et si c'est un utilisateur normal (role_id = 3)
    if (!empty($_FILES['profile_img']['name']) && $role_id == 3) {
        $target_dir = "../uploads/profil/";

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        // Vérifier si le fichier est une image
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $file_extension = strtolower(pathinfo($_FILES['profile_img']['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $_SESSION['toast_message'] = "Type de fichier non autorisé. Utilisez : jpg, jpeg, png, gif, webp";
        } else {
            if (!empty($info['profil']) && $info['profil'] != $default_avatar) {
                if (file_exists($info['profil'])) {
                    unlink($info['profil']);
                }
            }

            // Nouveau nom au fichier : nom_prenom_id_date_heure
            $prefix = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $info['nom'])) . '_' . 
                      strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $info['prenom'])) . '_' . $id . '_';
            $date = date("Ymd_His");
            $new_filename = $prefix . $date . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES['profile_img']['tmp_name'], $target_file)) {
                $updateImg = $conn->prepare("UPDATE utilisateur SET profil = ? WHERE id_utilisateur = ?");
                $updateImg->bind_param("si", $target_file, $id);
                
                if ($updateImg->execute()) {
                    $info['profil'] = $target_file;
                    $profil_img = $target_file;
                    $_SESSION['user_data']['profil_img'] = $target_file;
                    $_SESSION['toast_message'] = "Photo de profil mise à jour avec succès.";
                } else {
                    $_SESSION['toast_message'] = "Erreur lors de la mise à jour en base de données.";
                }
            } else {
                $_SESSION['toast_message'] = "Erreur lors de l'upload de l'image.";
            }
        }
    }

    // Infos texte (toujours mises à jour, sauf si c'est juste un changement de mot de passe)
    if (empty($_POST['current_password']) || empty($_POST['new_password'])) {
        if ($role_id == 3) {
            $nom = $_POST['nom'];
            $prenom = $_POST['prenom'];
            $sexe = $_POST['sexe'];
            $email = $_POST['email'];

            $sql_update = "UPDATE utilisateur SET nom = ?, prenom = ?, sexe = ?, email = ? WHERE id_utilisateur = ?";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("ssssi", $nom, $prenom, $sexe, $email, $id);
            $stmt->execute();

            $_SESSION['user_data']['email'] = $email;
            $_SESSION['user_data']['nom_display'] = $prenom . ' ' . $nom;
            $_SESSION['toast_message'] = "Vos informations ont été mises à jour avec succès.";
        } else {
            $username = $_POST['username'];
            $email = $_POST['email'];
            $table = ($role_id == 1) ? 'administrateur' : 'moderateur';
            $id_field = ($role_id == 1) ? 'id_administrateur' : 'id_moderateur';

            $sql_update = "UPDATE $table SET username = ?, email = ? WHERE $id_field = ?";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("ssi", $username, $email, $id);
            $stmt->execute();

            $_SESSION['user_data']['email'] = $email;
            $_SESSION['user_data']['nom_display'] = $username;
            $_SESSION['toast_message'] = "Vos informations ont été mises à jour avec succès.";
        }
    }

    // Redirection avec message
    header("Location: profil.php");
    exit;
}
?>

<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
  <link rel="icon" href="logo.png" type="image/x-icon">
  <title>EASYTESTS - Profil</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="description" content="Easytest Dashboard - A modern and responsive dashboard template." />

  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" id="main-style-link" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
</head>

<body>
  <?php require_once "../includes/navbar.php" ?>
  <?php require_once "../includes/header.php" ?>

  <style>
    .profile-container {
      max-width: 700px;
      margin: auto;
      padding: 2rem;
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
    }

    .profile-pic {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      object-fit: cover;
      position: relative;
      cursor: pointer;
      border: 3px solid #f5a425;
    }

    .pic-wrapper {
      position: relative;
      display: inline-block;
      margin-bottom: 1rem;
    }

    .pic-wrapper:hover::after {
      content: "Changer";
      position: absolute;
      bottom: 0;
      left: 0;
      width: 100%;
      background: rgba(0, 0, 0, 0.6);
      color: white;
      text-align: center;
      padding: 0.5rem;
      border-radius: 0 0 50% 50%;
    }

    .form-group {
      margin-bottom: 1.5rem;
    }

    .form-group label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 600;
      color: #444;
    }

    .form-control {
      width: 100%;
      padding: 0.75rem;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 1rem;
    }

    .form-control:focus {
      border-color: #f5a425;
      outline: none;
      box-shadow: 0 0 0 2px rgba(245, 164, 37, 0.2);
    }

    select.form-control {
      appearance: none;
      background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
      background-repeat: no-repeat;
      background-position: right 0.75rem center;
      background-size: 1em;
    }

    .btn {
      display: inline-block;
      padding: 0.75rem 2rem;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .btn-warning {
      background-color: #f5a425;
      color: white;
    }

    .btn-warning:hover {
      background-color: #e69500;
    }

    .btn-secondary {
      background-color: #6c757d;
      color: white;
    }

    .btn-secondary:hover {
      background-color: #5a6268;
    }

    .btn-outline-warning {
      background-color: transparent;
      color: #f5a425;
      border: 2px solid #f5a425;
    }

    .btn-outline-warning:hover {
      background-color: #f5a425;
      color: white;
    }

    .role-info {
      text-align: center;
      margin-top: 10px;
      font-weight: 600;
      color: #444;
      font-size: 0.9rem;
      margin-bottom: 2rem;
    }

    .password-btn {
      width: 100%;
      text-align: left;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .password-btn i {
      color: #f5a425;
    }

    /* Modal Styles */
    .modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      display: none;
      z-index: 10000;
      backdrop-filter: blur(5px);
    }

    .modal {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background: white;
      border-radius: 12px;
      padding: 2rem;
      max-width: 500px;
      width: 90%;
      max-height: 80vh;
      overflow-y: auto;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
      z-index: 10001;
    }

    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid #eee;
    }

    .modal-title {
      font-size: 1.5rem;
      font-weight: 600;
      color: #333;
      margin: 0;
    }

    .modal-close {
      background: none;
      border: none;
      font-size: 1.5rem;
      cursor: pointer;
      color: #666;
      padding: 0;
      width: 30px;
      height: 30px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      transition: all 0.2s ease;
    }

    .modal-close:hover {
      background: #f5f5f5;
      color: #333;
    }

    .modal-footer {
      display: flex;
      gap: 1rem;
      justify-content: flex-end;
      margin-top: 2rem;
      padding-top: 1rem;
      border-top: 1px solid #eee;
    }

    .hidden {
      display: none;
    }

    .modal-overlay.show {
      display: block;
      animation: fadeIn 0.3s ease;
    }

    .modal-overlay.show .modal {
      animation: slideIn 0.3s ease;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
      }

      to {
        opacity: 1;
      }
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translate(-50%, -60%);
      }

      to {
        opacity: 1;
        transform: translate(-50%, -50%);
      }
    }
  </style>

  <div class="pc-container">
    <div class="pc-content">
      <div class="profile-container">
        <h2 class="text-center mb-4">Mon Profil</h2>
        <form method="POST" enctype="multipart/form-data" id="profile-form">
          <div class="text-center">
    <div class="pic-wrapper">
        <?php if ($role_id == 3): ?>
            <label for="fileInput">
                <img src="<?= htmlspecialchars($profil_img) ?>" class="profile-pic" alt="Profil">
                <input type="file" id="fileInput" name="profile_img" style="display:none" accept="image/*">
            </label>
        <?php else: ?>
            <img src="<?= htmlspecialchars($profil_img) ?>" class="profile-pic" alt="Profil" style="cursor: default;">
        <?php endif; ?>
    </div>
            <div class="role-info">
              <?php
              // Tableau des rôles
              $roles = [
                1 => "Administrateur",
                2 => "Modérateur",
                3 => "Utilisateur"
              ];
              // Rôle
              $roleLabel = isset($roles[$role_id]) ? $roles[$role_id] : "Rôle inconnu";

              // Date d'inscription formatée (uniquement si utilisateur)
              $dateInscription = "";
              $statutProfil = "";

              if ($role_id == 3 && !empty($info['date_inscription'])) {
                $dateInscription = date("d M Y", strtotime($info['date_inscription']));
                $statutProfil = !empty($info['statut_profil']) ? ucfirst($info['statut_profil']) : "Inconnu";
                echo "$roleLabel | Inscrit le : $dateInscription | Statut : $statutProfil";
              } else {
                echo $roleLabel;
              }
              ?>
            </div>
          </div>

          <?php if ($role_id == 3): ?>
            <div class="form-group">
              <label for="nom">Nom</label>
              <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($info['nom']) ?>" required>
            </div>
            <div class="form-group">
              <label for="prenom">Prénom</label>
              <input type="text" class="form-control" id="prenom" name="prenom" value="<?= htmlspecialchars($info['prenom']) ?>" required>
            </div>
            <div class="form-group">
              <label for="sexe">Sexe</label>
              <select class="form-control" id="sexe" name="sexe" required>
                <option value="m" <?= $info['sexe'] == 'm' ? 'selected' : '' ?>>Masculin</option>
                <option value="f" <?= $info['sexe'] == 'f' ? 'selected' : '' ?>>Féminin</option>
              </select>
            </div>
          <?php else: ?>
            <div class="form-group">
              <label for="username">Nom d'utilisateur</label>
              <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($info['username']) ?>" required>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label for="email">Adresse email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($info['email']) ?>" required>
          </div>

          <div class="form-group">
            <label>Mot de passe</label>
            <button type="button" class="btn btn-outline-warning password-btn" onclick="openPasswordModal()">
              <i class="fas fa-key"></i>
              Changer le mot de passe
            </button>
          </div>

          <div class="text-center">
            <button type="submit" class="btn btn-warning" id="submitBtn" style="display: none;">Enregistrer les modifications</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal pour changer le mot de passe -->
  <div class="modal-overlay" id="passwordModal">
    <div class="modal">
      <div class="modal-header">
        <h3 class="modal-title">Changer le mot de passe</h3>
        <button type="button" class="modal-close" onclick="closePasswordModal()">&times;</button>
      </div>
      <form id="password-form" method="POST">
        <div class="form-group">
          <label for="current_password">Mot de passe actuel</label>
          <input type="password" class="form-control" id="current_password" name="current_password" required>
        </div>
        <div class="form-group">
          <label for="new_password">Nouveau mot de passe</label>
          <input type="password" class="form-control" id="new_password" name="new_password" required>
        </div>
        <div class="form-group">
          <label for="confirm_password">Confirmer le nouveau mot de passe</label>
          <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closePasswordModal()">Annuler</button>
          <button type="submit" class="btn btn-warning">Changer le mot de passe</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const form = document.getElementById('profile-form');
    const btn = document.getElementById('submitBtn');
    const initialData = new FormData(form);

    // Afficher le bouton seulement si des modifications sont détectées
    form.addEventListener('input', () => {
      const currentData = new FormData(form);
      let modified = false;

      for (const [key, value] of currentData.entries()) {
        if (value !== initialData.get(key)) {
          modified = true;
          break;
        }
      }

      btn.style.display = modified ? 'inline-block' : 'none';
    });

    // Fonctions pour le modal
    function openPasswordModal() {
      document.getElementById('passwordModal').classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closePasswordModal() {
      document.getElementById('passwordModal').classList.remove('show');
      document.body.style.overflow = 'auto';
      // Réinitialiser le formulaire
      document.getElementById('password-form').reset();
    }

    // Fermerture du modal en cliquant à l'extérieur
    document.getElementById('passwordModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closePasswordModal();
      }
    });

    // Fermer le modal avec la touche Échap aussi (juste un ajout de fonctionnalité, rien de grand)
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && document.getElementById('passwordModal').classList.contains('show')) {
        closePasswordModal();
      }
    });

    // Validation du formulaire de mot de passe
    document.getElementById('password-form').addEventListener('submit', function(e) {
      const new_password = document.getElementById('new_password').value;
      const confirm_password = document.getElementById('confirm_password').value;

      if (new_password !== confirm_password) {
        alert('Les nouveaux mots de passe ne correspondent pas');
        e.preventDefault();
        return;
      }

      if (new_password.length < 6) {
        alert('Le mot de passe doit contenir au moins 8 caractères');
        e.preventDefault();
        return;
      }
    });

    // Prévisualisation de l'image
    document.getElementById('fileInput').addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(event) {
          document.querySelector('.profile-pic').src = event.target.result;
          document.getElementById('submitBtn').style.display = 'inline-block';
        };
        reader.readAsDataURL(file);
      }
    });
  </script>

  <?php if (isset($_SESSION['toast_message'])): ?>
    <div id="toast-msg" style="
            position: fixed;
            bottom: 20px;
            right: 30px;
            background: #4CAF50;
            color: white;
            padding: 1rem 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            z-index: 9999;
            animation: fadeout 4s ease forwards;
        ">
      <?= htmlspecialchars($_SESSION['toast_message']) ?>
    </div>
    <script>
      setTimeout(() => {
        const el = document.getElementById('toast-msg');
        if (el) el.style.display = 'none';
      }, 4000);
    </script>
    <?php unset($_SESSION['toast_message']); ?>
  <?php endif; ?>

  <?php require_once "../includes/footer.php" ?>

  <script src="assets/js/plugins/simplebar.min.js"></script>
  <script src="assets/js/plugins/popper.min.js"></script>
  <script src="assets/js/icon/custom-icon.js"></script>
  <script src="assets/js/plugins/feather.min.js"></script>
  <script src="assets/js/component.js"></script>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/script.js"></script>
</body>

</html>


