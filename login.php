<?php
session_start(); 
?>
<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">
  <head>
    <title>Connexion | Easytests</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta
      name="description"
      content="Connectez-vous à votre compte Easytests pour accéder aux épreuves et corrigés."
    />
    <meta
      name="keywords"
      content="Easytests, connexion, login, compte, épreuves, corrigés, éducation, plateforme"
    />
    <meta name="author" content="Easytests" />

    <link rel="icon" href="logo.png" type="image/x-icon" />
    
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets_2/fonts/phosphor/duotone/style.css" />
    <link rel="stylesheet" href="assets_2/fonts/tabler-icons.min.css" />
    <link rel="stylesheet" href="assets_2/fonts/feather.css" />
    <link rel="stylesheet" href="assets_2/fonts/fontawesome.css" />
    <link rel="stylesheet" href="assets_2/fonts/material.css" />
    <link rel="stylesheet" href="assets_2/css/style.css" id="main-style-link" />

    <style>
      body {
        background-color: #1a1a2e;
      }

      .form-control {
        padding: 1rem 1.25rem;
        font-size: 1.1rem;
        border-radius: 8px;
        border: 1px solid #ccc;
        background-color: rgba(255, 255, 255, 0.9);
        color: #333;
      }

      .form-control::placeholder {
        color: #666;
      }

      .form-control:focus {
        border-color: #f5a425;
        box-shadow: 0 0 0 0.25rem rgba(245, 164, 37, 0.25);
      }

      .btn-primary {
        background-color: #f5a425;
        border-color: #f5a425;
        padding: 0.8rem 2rem;
        font-size: 1.1rem;
        border-radius: 8px;
        transition: background-color 0.3s ease, border-color 0.3s ease, transform 0.3s ease;
      }

      .btn-primary:hover {
        background-color: #d18b1f;
        border-color: #d18b1f;
        transform: translateY(-2px);
      }

      .auth-form > div {
        width: 100%;
        max-width: 450px; /* Augmenté pour le formulaire */
      }

      .card {
        background-color: rgba(0, 0, 0, 0.6);
        border: none;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
      }

      .card-body {
        color: #ffffff;
      }

      .card-body h4, .card-body h6, .card-body p {
        color: #ffffff;
      }

      .card-body a {
        color: #f5a425 !important;
      }

      @media (max-width: 576px) {
        .card-body {
          padding: 1.5rem !important;
        }
      }

      /* Styles pour les messages d'erreur/succès */
      .alert {
        padding: 1rem;
        margin-bottom: 1rem;
        border-radius: 8px;
        font-weight: bold;
        text-align: center;
      }
      .alert-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
      }
      .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
      }
    </style>
  </head>
  <body>
    <div class="loader-bg fixed inset-0 bg-white dark:bg-themedark-cardbg z-[1034]">
      <div class="loader-track h-[5px] w-full inline-block absolute overflow-hidden top-0">
        <div class="loader-fill w-[300px] h-[5px] bg-primary-500 absolute top-0 left-0 animate-[hitZak_0.6s_ease-in-out_infinite_alternate]"></div>
      </div>
    </div>
    <div class="auth-main relative">
      <div class="auth-wrapper v1 flex items-center w-full h-full min-h-screen">
        <div class="auth-form flex items-center justify-center grow flex-col min-h-screen relative p-6 ">
          <div class="w-full max-w-[450px] relative">
            <div class="auth-bg ">
              <span class="absolute top-[-100px] right-[-100px] w-[300px] h-[300px] block rounded-full bg-theme-bg-1 animate-[floating_7s_infinite]"></span>
              <span class="absolute top-[150px] right-[-150px] w-5 h-5 block rounded-full bg-primary-500 animate-[floating_9s_infinite]"></span>
              <span class="absolute left-[-150px] bottom-[150px] w-5 h-5 block rounded-full bg-theme-bg-1 animate-[floating_7s_infinite]"></span>
              <span class="absolute left-[-100px] bottom-[-100px] w-[300px] h-[300px] block rounded-full bg-theme-bg-2 animate-[floating_9s_infinite]"></span>
            </div>
            <div class="card sm:my-12 w-full shadow-none">
              <div class="card-body !p-10">
                <h4 class="text-center font-medium mb-4">Connexion</h4>
                
                <!-- <?php
                // Afficher les messages de session s'il y en a
                if (isset($_SESSION['message'])) {
                    $msg_type = $_SESSION['message']['type'];
                    $msg_text = $_SESSION['message']['text'];
                    echo '<div class="alert alert-' . htmlspecialchars($msg_type) . '">' . htmlspecialchars($msg_text) . '</div>';
                    unset($_SESSION['message']); 
                }
                ?> -->

                <form action="login_process.php" method="POST">
                  <div class="mb-3">
                    <input type="text" name="identifier" class="form-control" placeholder="Email ou Nom d'utilisateur" required>
                  </div>
                  <div class="mb-3">
                    <input type="password" name="password" class="form-control" placeholder="Mot de passe" required>
                  </div>
                  <div class="flex mt-1 justify-between items-center flex-wrap">

                    <a href="forgot-password.php" class="text-primary-500">Mot de passe oublié ?</a>
                  </div>
                  <div class="d-grid mt-4 text-center">
                    <button type="submit" class="btn btn-primary mx-auto shadow-2xl">Se connecter</button>
                  </div>
                </form>
                <div class="flex justify-between items-end flex-wrap mt-4">
                  <h6 class="font-medium mb-0">Vous n'avez pas de compte ?</h6>
                  <a href="inscription.php" class="text-primary-500">S'inscrire</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <script src="assets_2/js/plugins/simplebar.min.js"></script>
    <script src="assets_2/js/plugins/popper.min.js"></script>
    <script src="assets_2/js/icon/custom-icon.js"></script>
    <script src="assets_2/js/plugins/feather.min.js"></script>
    <script src="assets_2/js/component.js"></script>
    <script src="assets_2/js/theme.js"></script>
    <script src="assets_2/js/script.js"></script>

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