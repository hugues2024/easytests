<?php
session_start();


// Voir toutes les erreurs PHP
error_reporting(E_ALL);
ini_set('display_errors', 1);


if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_data'])) {
  // Dans le cas ou l'user ne serais pas connecté ou des données seraient manquantes, afficher une page totalement vide et arrêter l'exécution.
  exit;
}

$user_info = $_SESSION['user_data'];
?>


<?php

include '../includes/db.php';

$id_moderateur = $_SESSION['id_moderateur'] ?? 1; // remplace 1 par 0 si aucun login encore géré

// 1. Publications en attente
$nombre_attente_epreuves = 0;
$nombre_attente_corriges = 0;

$res1 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM epreuve WHERE id_statut_validation = 1");
if ($row = mysqli_fetch_assoc($res1)) $nombre_attente_epreuves = $row['total'];

$res2 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM corrige WHERE id_statut_validation = 1");
if ($row = mysqli_fetch_assoc($res2)) $nombre_attente_corriges = $row['total'];

$nombre_attente = $nombre_attente_epreuves + $nombre_attente_corriges;

// 2. Publications validées
$nombre_validees_epreuves = 0;
$nombre_validees_corriges = 0;

$res3 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM epreuve WHERE id_statut_validation = 2");
if ($row = mysqli_fetch_assoc($res3)) $nombre_validees_epreuves = $row['total'];

$res4 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM corrige WHERE id_statut_validation = 2");
if ($row = mysqli_fetch_assoc($res4)) $nombre_validees_corriges = $row['total'];

$nombre_validees = $nombre_validees_epreuves + $nombre_validees_corriges;

// 3. Journal (actions sur épreuves/corrigés validées ou rejetées par le modérateur)
$nombre_journal_epreuves = 0;
$nombre_journal_corriges = 0;

// Épreuves traitées (validees ou rejetées)
$res5 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM epreuve WHERE id_statut_validation IN (2, 3)");
if ($row = mysqli_fetch_assoc($res5)) $nombre_journal_epreuves = $row['total'];

// Corrigés traités
$res6 = mysqli_query($conn, "SELECT COUNT(*) AS total FROM corrige WHERE id_statut_validation IN (2, 3)");
if ($row = mysqli_fetch_assoc($res6)) $nombre_journal_corriges = $row['total'];

$nombre_journal = $nombre_journal_epreuves + $nombre_journal_corriges;
?>


<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">

<head>
  <link rel="icon" href="logo.png" type="image/x-icon">
  <title>EASYTESTS</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="description" content="Easytest Dashboard - A modern and responsive dashboard template." />

  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" id="main-style-link" />

  <style>
    body {
      background-color: #F8F5F1;
      color: #333333;
    }

    .pc-container {
      box-shadow: 0 0 40px rgba(0, 0, 0, 0.08);
      border-radius: 10px;
    }

    .welcome-card {
      background: linear-gradient(135deg, #FFFFFF, #FDF9F6);
      border-radius: 15px;
      box-shadow: 0 10px 35px rgba(0, 0, 0, 0.2);
      padding: 40px;
      text-align: center;
      max-width: 600px;
      margin: 50px auto;
      color: #333333;
      border: 1px solid rgba(0, 0, 0, 0.05);
      animation: fadeInScale 0.8s ease-out;
    }

    .welcome-card h1 {
      font-size: 2.8rem;
      margin-bottom: 20px;
      color: #F5A425;
      font-weight: 700;
      letter-spacing: 1px;
    }

    .welcome-card p {
      font-size: 1.3rem;
      margin-bottom: 15px;
      line-height: 1.6;
      color: #555555;
    }

    .grid-dashboard {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
    }

    .card {
      padding: 20px;
      border-radius: 10px;
      color: white;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
      transition: transform 0.2s ease;
      text-decoration: none;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .card:hover {
      transform: scale(1.02);
      cursor: pointer;
    }

    .card h3 {
      margin: 0;
      font-size: 20px;
      font-weight: 600;
    }

    .card p {
      margin: 5px 0 0;
      font-size: 14px;
      opacity: 0.85;
    }

    .card .stat {
      font-size: 28px;
      font-weight: bold;
      margin-top: 10px;
    }

    .bg-blue {
      background-color: #007bff;
    }

    .bg-green {
      background-color: #28a745;
    }

    .bg-yellow {
      background-color: #ffc107;
      color: #333;
    }

    @keyframes fadeInScale {
      from {
        opacity: 0;
        transform: scale(0.9);
      }

      to {
        opacity: 1;
        transform: scale(1);
      }
    }

    @media (max-width: 768px) {
      .welcome-card {
        margin: 30px 20px;
        padding: 30px;
      }

      .welcome-card h1 {
        font-size: 2.2rem;
      }

      .welcome-card p {
        font-size: 1.1rem;
      }

      .card {
        text-align: left;
      }
    }
  </style>

</head>


<body>

  <?php require_once "../includes/navbar.php" ?>

  <?php require_once "../includes/header.php" ?>



  <div class="pc-container">
    <div class="pc-content">

      <h2 style="font-size: 24px; font-weight: 600; margin-bottom: 25px;">Tableau de bord - Gestion des publications</h2>

      <div class="grid-dashboard">

        <!-- Bloc 1 - En attente -->
        <a href="attentes.php" class="card bg-blue">
          <div>
            <h3>Publications en attente</h3>
            <div class="stat"><?= $nombre_attente ?></div>
            <p>Épreuves : <?= $nombre_attente_epreuves ?> | Corrigés : <?= $nombre_attente_corriges ?></p>
          </div>
        </a>

        <!-- Bloc 2 - Validées -->
        <a href="validees.php" class="card bg-green">
          <div>
            <h3>Publications validées</h3>
            <div class="stat"><?= $nombre_validees ?></div>
            <p>Épreuves : <?= $nombre_validees_epreuves ?> | Corrigés : <?= $nombre_validees_corriges ?></p>
          </div>
        </a>

        <!-- Bloc 3 - Journal -->
        <a href="journal.php" class="card bg-yellow">
          <div>
            <h3>Journal de gestion</h3>
            <div class="stat"><?= $nombre_journal ?></div>
            <p>Épreuves : <?= $nombre_journal_epreuves ?> | Corrigés : <?= $nombre_journal_corriges ?></p>
          </div>
        </a>

      </div>

    </div>
  </div>



  <?php require_once "../includes/footer.php" ?>

  <script src="assets/js/plugins/simplebar.min.js"></script>
  <script src="assets/js/plugins/popper.min.js"></script>
  <script src="assets/js/icon/custom-icon.js"></script>
  <script src="assets/js/plugins/feather.min.js"></script>
  <script src="assets/js/component.js"></script>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/script.js"></script>

  <div class="floting-button fixed bottom-[50px] right-[30px] z-[1030]">
  </div>


  <script>
    layout_change('false');
  </script>


  <script>
    layout_theme_sidebar_change('dark');
  </script>


  <script>
    change_box_container('false');
  </script>

  <script>
    layout_caption_change('true');
  </script>

  <script>
    layout_rtl_change('false');
  </script>

  <script>
    preset_change('preset-1');
  </script>

  <script>
    main_layout_change('vertical');
  </script>


</body>

</html>