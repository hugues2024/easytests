<?php
session_start(); 
?>
<!doctype html>
<html lang="fr" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-direction="ltr" dir="ltr" data-pc-theme="light">
  <head>
    <title>Inscription | Easytests</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta
      name="description"
      content="Easytests est votre plateforme dédiée aux épreuves et corrigés. Inscrivez-vous pour accéder à une vaste bibliothèque de ressources éducatives."
    />
    <meta
      name="keywords"
      content="Easytests, inscription, enregistrement, compte, épreuves, corrigés, éducation, formation, plateforme"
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
      /* Nos Styles pour le fond de la page */
      body {
        background-color: #1a1a2e; 
      }

      .form-control {
        padding: 0.75rem 1rem; 
        font-size: 1rem; 
        border-radius: 6px; 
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
        max-width: 450px; 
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

      
      .gender-options {
        display: flex;
        justify-content: space-around;
        margin-bottom: 15px; 
        color: #ffffff; 
      }
      .gender-options .form-check {
        display: flex;
        align-items: center;
        gap: 5px; 
      }
      .gender-options .form-check-input {
        
        width: 1.2em; 
        height: 1.2em;
        vertical-align: middle;
        margin-top: -0.125em; 
        background-color: #fff;
        border: 1px solid #ced4da;
        border-radius: 50%;
        appearance: none;
        -webkit-appearance: none;
        outline: none;
        cursor: pointer;
        transition: background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
      }
      .gender-options .form-check-input:checked {
        background-color: #f5a425; 
        border-color: #f5a425;
        box-shadow: 0 0 0 0.25rem rgba(245, 164, 37, 0.25);
      }
      .gender-options .form-check-label {
        margin-bottom: 0; 
      }

      /* Réduire l'espace en bas de la carte pour la version mobile */
      @media (max-width: 576px) {
        .card-body {
          padding: 1.5rem !important; 
        }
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
                <h4 class="text-center font-medium mb-4">Inscription</h4>

                <?php
                if (isset($_SESSION['message'])) {
                    $msg_type = $_SESSION['message']['type'];
                    $msg_text = $_SESSION['message']['text'];
                    echo '<div class="alert alert-' . htmlspecialchars($msg_type) . '">' . htmlspecialchars($msg_text) . '</div>';
                    unset($_SESSION['message']); 
                }
                ?>

                <form action="register_process.php" method="POST">
                    <div class="grid grid-cols-12 gap-3 mb-3">
                        <div class="col-span-12 sm:col-span-6">
                            <input type="text" name="prenom" class="form-control" placeholder="Prénom" required>
                        </div>
                        <div class="col-span-12 sm:col-span-6">
                            <input type="text" name="nom" class="form-control" placeholder="Nom" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <input type="email" name="email" class="form-control" placeholder="Adresse Email" required>
                    </div>
                    <div class="mb-3">
                        <input type="password" name="password" class="form-control" placeholder="Mot de passe" required>
                    </div>
                    <div class="mb-4">
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirmer le mot de passe" required>
                    </div>
                    
                    <div class="mb-4 gender-options">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="sexe" id="sexeMasculin" value="m" required>
                            <label class="form-check-label" for="sexeMasculin">
                                Masculin
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="sexe" id="sexeFemenin" value="f" required>
                            <label class="form-check-label" for="sexeFemenin">
                                Féminin
                            </label>
                        </div>
                    </div>
                    
                    <div class="mt-4 text-center">
                        <button type="submit" class="btn btn-primary mx-auto shadow-2xl">S'inscrire</button>
                    </div>
                </form>
                <div class="flex justify-between items-end flex-wrap mt-4">
                  <h6 class="font-medium mb-0">Vous avez déjà un compte ?</h6>
                  <a href="login.php" class="text-primary-500">Se connecter</a>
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