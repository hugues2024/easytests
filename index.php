<?php
require_once 'includes/db.php';
?>
<!DOCTYPE html>
<html lang="fr">

<head>

  <link rel="icon" href="logo.png" type="image/x-icon">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="https://fonts.googleapis.com/css?family=Montserrat:100,200,300,400,500,600,700,800,900" rel="stylesheet">

  <title>Easytests</title>

  <link href="vendor_1/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets_1/css/fontawesome.css">
  <link rel="stylesheet" href="assets_1/css/templatemo-grad-school.css">
  <link rel="stylesheet" href="assets_1/css/owl.css">
  <link rel="stylesheet" href="assets_1/css/lightbox.css">

</head>

<body>

  <header class="main-header clearfix" role="header">
    <div class="logo">
      <a href="#"><em>Easy</em>tests</a>
    </div>
    <a href="#menu" class="menu-link"><i class="fa fa-bars"></i></a>
    <nav id="menu" class="main-nav" role="navigation">
      <ul class="main-menu">
        <li><a href="#section1">Acceuil</a></li>
        <li class="has-submenu"><a href="#section2">A propos de nous</a>
          <ul class="sub-menu">
            <li><a href="#section2" style="font-size: 11px;">Qui sommes nous?</a></li>
            <li><a href="#section3" style="font-size: 9px;">Comment ça marche?</a></li>
          </ul>
        </li>
        <li><a href="#section4">Epreuves</a></li>
        <li><a href="#section6">Contact</a></li>
        <li><a href="login.php" class="external">Se connecter</a></li>
      </ul>
    </nav>
  </header>

  <section class="section main-banner" id="top" data-section="section1">
    <video autoplay muted loop id="bg-video">
      <source src="assets_1/images/istockphoto-1133069476-640_adpp_is.mp4" type="video/mp4" />
    </video>

    <div class="video-overlay header-text">
      <div class="caption">
        <h6>Bienvenue sur</h6>
        <h2><em>EASY</em>TESTS</h2>
        <h6>Votre plateforme d'épreuves</h6><br><br><br>
        <div class="main-button">
          <div class="scroll-to-section"><a href="#section2">En savoir plus</a></div>
        </div>
      </div>
    </div>
  </section>

  <section class="section why-us" data-section="section2">
    <div class="container">
      <div class="row">
        <div class="col-md-12">
          <div class="section-heading">
            <h2>Pourquoi choisir Easytests ?</h2>
          </div>
        </div>
        <div class="col-md-12">
          <div id='tabs'>
            <ul>
              <li><a href='#tabs-1'>Notre Mission</a></li>
              <li><a href='#tabs-2'>La Solution</a></li>
              <li><a href='#tabs-3'>Pour Qui ?</a></li>
            </ul>
            <section class='tabs-content'>
              <article id='tabs-1'>
                <div class="row">
                  <div class="col-md-6">
                    <img src="assets_1/images/choose-us-image-01.png" alt="">
                  </div>
                  <div class="col-md-6">
                    <h4>Combler un vide essentiel</h4>
                    <p>Easytests est née d'un constat simple : la difficulté pour les apprenants de trouver facilement
                      et rapidement des épreuves spécifiques (par exemple, une épreuve précise sur une matière donnée à
                      un moment précis). Notre mission est de centraliser, organiser et rendre accessibles des épreuves
                      issues de tous les domaines d'éducation et de formation, permettant ainsi une recherche, une
                      consultation et un téléchargement simplifiés.</p>
                  </div>
                </div>
              </article>
              <article id='tabs-2'>
                <div class="row">
                  <div class="col-md-6">
                    <img src="assets_1/images/choose-us-image-02.png" alt="">
                  </div>
                  <div class="col-md-6">
                    <h4>Une plateforme intuitive et robuste</h4>
                    <p>La solution proposée est une plateforme web agissant comme un référentiel centralisé pour une
                      multitude d'épreuves et de leurs corrigés (si disponibles). Elle est conçue pour offrir un accès
                      libre aux ressources éducatives et de formation, en proposant une expérience riche et des
                      fonctionnalités complètes pour tous ses utilisateurs.</p>
                  </div>
                </div>
              </article>
              <article id='tabs-3'>
                <div class="row">
                  <div class="col-md-6">
                    <img src="assets_1/images/choose-us-image-03.png" alt="">
                  </div>
                  <div class="col-md-6">
                    <h4>Des rôles bien définis pour une qualité optimale</h4>
                    <p>Easytests est conçue pour vous, les apprenants, qui cherchez à accéder facilement à une vaste
                      bibliothèque d'épreuves et de corrigés. Vous pourrez rechercher, consulter et télécharger
                      n'importe quelle épreuve disponible pour enrichir vos connaissances et vous préparer efficacement.
                      De plus, une fois inscrit et connecté, vous aurez la possibilité de contribuer à notre communauté
                      en publiant vos propres épreuves, en commentant celles des autres, et en sauvegardant vos
                      ressources favorites. Notre objectif est de faciliter votre parcours éducatif en vous offrant un
                      accès structuré et aisé à des ressources diversifiées.</p>
                  </div>
                </div>
              </article>
            </section>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section coming-soon" data-section="section3">
    <div class="container">
      <div class="row">
        <div class="col-md-7 col-xs-12">
          <div class="continer centerIt">
            <div>
              <h4>Comment <em>ça marche ?</em></h4>
              <div style="color: white; font-size: 16px; line-height: 1.6;">
                <p>Easytests simplifie l'accès aux épreuves et corrigés. Voici comment en tirer le meilleur parti :</p>
                <ul>
                  <li><strong>1. Inscription et Connexion :</strong> Pour accéder à toutes les fonctionnalités et
                    interagir avec la plateforme, vous devez vous inscrire gratuitement et vous connecter.</li>
                  <li><strong>2. Recherche d'Épreuves :</strong> Une fois connecté, utilisez notre moteur de recherche
                    pour trouver des épreuves spécifiques par matière, formation, niveau ou entité.</li>
                  <li><strong>3. Consultation et Téléchargement :</strong> Visualisez les épreuves et leurs corrigés (si
                    disponibles) directement en ligne, ou téléchargez-les pour les consulter hors ligne.</li>
                  <li><strong>4. Contribution :</strong> Partagez vos propres épreuves et corrigés avec la communauté.
                  </li>
                  <li><strong>5. Interagissez :</strong> Commentez, "likez" et sauvegardez vos ressources favorites pour
                    les retrouver facilement.</li>
                </ul>
                <p>Nous rendons la préparation de vos examens plus simple que jamais !</p>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-5">
          <div class="right-content">
            <div class="top-content">
              <h6>Inscrivez-vous et <em>accédez immédiatement</em> aux ressources !</h6>
            </div>
            <form id="contact" method="get">
              <div class="row">
                <div class="col-md-12">
                  <fieldset>
                    <a href="login.php" class="button">S'inscrire / Se connecter</a>
                  </fieldset>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section courses" data-section="section4">
    <div class="container-fluid">
      <div class="row">
        <div class="col-md-12">
          <div class="section-heading">
            <h2>Nos <em>Épreuves</em> Disponibles</h2>
          </div>
        </div>

        <?php
        require_once 'includes/db.php';

        // Requête pour compter le nombre d'épreuves VALIDÉES (statut = 2)
        $count_sql = "SELECT COUNT(*) as total FROM epreuve WHERE id_statut_validation = 2";
        $count_result = mysqli_query($conn, $count_sql);
        $count_row = mysqli_fetch_assoc($count_result);
        $total_epreuves = $count_row['total'];

        if ($total_epreuves > 0) {
          // Requête pour récupérer uniquement les épreuves VALIDÉES (statut = 2)
          $sql = "SELECT 
            e.id_epreuve, 
            e.description, 
            e.fichier_epreuve,
            m.libelle AS matiere,
            n.libelle AS niveau,
            f.libelle AS formation,
            e.annee
          FROM epreuve e
          JOIN matiere m ON e.id_matiere = m.id_matiere
          JOIN niveau n ON e.id_niveau = n.id_niveau
          JOIN formation f ON e.id_formation = f.id_formation
          WHERE e.id_statut_validation = 2
          ORDER BY e.date_publication DESC";

          $result = mysqli_query($conn, $sql);

          // Déterminer la classe de colonne en fonction du nombre d'épreuves,
          // Tout ca c'est pour pourquoi arranger et afficher les épreuves de manière plus propre et ordonné.
          $col_class = '';
          if ($total_epreuves == 1) {
            $col_class = 'col-md-6 offset-md-3'; // Centrer une seule épreuve,
          } elseif ($total_epreuves == 2) {
            $col_class = 'col-md-6'; // Deux épreuves côte à côte,
          } else {
            $col_class = 'col-md-4'; // Trois ou plus, en grille,
          }
        ?>
          <div class="row justify-content-center">
            <?php
            while ($row = mysqli_fetch_assoc($result)) {
              $fichier = htmlspecialchars($row['fichier_epreuve']);
              $titre = "Épreuve de " . htmlspecialchars($row['matiere']) . " (" . htmlspecialchars($row['niveau']) . " - " . htmlspecialchars($row['formation']) . ") " . htmlspecialchars($row['annee']);
            ?>
              <div class="<?php echo $col_class; ?> mb-4">
                <div class="item-single text-center">
                  <div class="pdf-icon">
                    <i class="fa fa-file-pdf-o fa-5x" style="color: #e74c3c;"></i>
                  </div>
                  <div class="down-content">
                    <h4><?php echo $titre; ?></h4>
                    <?php if (!empty($row['description'])): ?>
                      <p><?php echo htmlspecialchars($row['description']); ?></p>
                    <?php endif; ?>
                    <div class="text-button-free">
                      <a href="login.php" class="btn btn-primary">
                        Voir épreuve
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            <?php
            }
            ?>
          </div>
        <?php
        } else {
          // Dans le cas ou l'on n'aurais aucune épreuve validée
        ?>
          <div class="col-md-12 text-center" style="color: #333; padding: 50px;">
            <i class="fa fa-file-text-o fa-5x" style="color: #95a5a6;"></i>
            <h3>Aucune épreuve disponible actuellement</h3>
            <p>Revenez bientôt pour découvrir nos nouvelles épreuves.</p>
          </div>
        <?php
        }
        mysqli_close($conn);
        ?>
      </div>
    </div>
  </section>
  <style>
    .pdf-icon {
      text-align: center;
      margin-bottom: 15px;
    }

    .item-single {
      background: #fff;
      padding: 20px;
      border-radius: 5px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      height: 100%;
      transition: transform 0.3s ease;
    }

    .item-single:hover {
      transform: translateY(-5px);
    }

    .down-content {
      padding: 15px;
    }
  </style>


  <section class="section contact" data-section="section6">
    <div class="container">
      <div class="row">
        <div class="col-md-12">
          <div class="section-heading">
            <h2>Contactez-nous</h2>
          </div>
        </div>

        <div class="col-md-8 offset-md-2">
          <form id="contact" action="mailto:quenumdaniel32@gmail.com" method="post" enctype="text/plain">
            <div class="row">
              <div class="col-md-6">
                <fieldset>
                  <input name="name" type="text" class="form-control" id="name" placeholder="Votre nom" required>
                </fieldset>
              </div>
              <div class="col-md-6">
                <fieldset>
                  <input name="email" type="email" class="form-control" id="email" placeholder="Votre email" required>
                </fieldset>
              </div>
              <div class="col-md-12">
                <fieldset>
                  <textarea name="message" rows="6" class="form-control" id="message" placeholder="Votre message..." required></textarea>
                </fieldset>
              </div>
              <div class="col-md-12 text-center">
                <fieldset>
                  <button type="submit" class="button mr-3">
                    <i class="fa fa-envelope"></i> Envoyer ce message par Email
                  </button>
                  <a href="https://wa.me/22945899738" class="button whatsapp-btn" target="_blank">
                    <i class="fa fa-whatsapp"></i>Nous Contacter sur WhatsApp
                  </a>
                </fieldset>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>
  <style>
    .button {
      display: inline-block;
      padding: 12px 24px;
      color: white;
      background-color: #f5a425;
      border: none;
      border-radius: 5px;
      font-size: 16px;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      margin: 5px;
    }

    .button:hover {
      background-color: #d18b1f;
      transform: translateY(-2px);
    }

    .whatsapp-btn {
      background-color: #25D366 !important;
    }

    .whatsapp-btn:hover {
      background-color: #128C7E !important;
    }

    .fa {
      margin-right: 8px;
    }
  </style>

  <footer>
    <div class="container">
      <div class="row">
        <div class="col-md-12">
          <p><i class="fa fa-copyright"></i> Copyright 2025 by Easytests | All rights reserved.
            <br>Designed by <a rel="nofollow" href="#">EASYTESTS</a>
          </p>
          </p>
        </div>
      </div>
    </div>
  </footer>

  <script src="vendor_1/jquery/jquery.min.js"></script>
  <script src="vendor_1/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets_1/js/isotope.min.js"></script>
  <script src="assets_1/js/owl-carousel.js"></script>
  <script src="assets_1/js/lightbox.js"></script>
  <script src="assets_1/js/tabs.js"></script>
  <script src="assets_1/js/video.js"></script>
  <script src="assets_1/js/slick-slider.js"></script>
  <script src="assets_1/js/custom.js"></script>
  
  <script>
    $('.nav li:first').addClass('active');

    var showSection = function showSection(section, isAnimate) {
      var
        direction = section.replace(/#/, ''),
        reqSection = $('.section').filter('[data-section="' + direction + '"]'),
        reqSectionPos = reqSection.offset().top - 0;

      if (isAnimate) {
        $('body, html').animate({
            scrollTop: reqSectionPos
          },
          800);
      } else {
        $('body, html').scrollTop(reqSectionPos);
      }

    };

    var checkSection = function checkSection() {
      $('.section').each(function() {
        var
          $this = $(this),
          topEdge = $this.offset().top - 80,
          bottomEdge = topEdge + $this.height(),
          wScroll = $(window).scrollTop();
        if (topEdge < wScroll && bottomEdge > wScroll) {
          var
            currentId = $this.data('section'),
            reqLink = $('a').filter('[href*=\\#' + currentId + ']');
          reqLink.closest('li').addClass('active').
          siblings().removeClass('active');
        }
      });
    };

    $('.main-menu, .scroll-to-section').on('click', 'a', function(e) {
      if ($(e.target).hasClass('external')) {
        return;
      }
      e.preventDefault();
      $('#menu').removeClass('active');
      showSection($(this).attr('href'), true);
    });

    $(window).scroll(function() {
      checkSection();
    });
  </script>
</body>

</html>