<header class="pc-header">
    <div class="header-wrapper flex max-sm:px-[15px] px-[25px] grow">
        <div class="me-auto pc-mob-drp">
            <ul class="inline-flex *:min-h-header-height *:inline-flex *:items-center">
                <li class="pc-h-item pc-sidebar-collapse max-lg:hidden lg:inline-flex">
                    <a href="#" class="pc-head-link ltr:!ml-0 rtl:!mr-0" id="sidebar-hide">
                        <i data-feather="menu"></i>
                    </a>
                </li>
                <li class="pc-h-item pc-sidebar-popup lg:hidden">
                    <a href="#" class="pc-head-link ltr:!ml-0 rtl:!mr-0" id="mobile-collapse">
                        <i data-feather="menu"></i>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="ms-auto">
            <ul class="inline-flex *:min-h-header-height *:inline-flex *:items-center">
                <li class="dropdown pc-h-item header-user-profile">
                    <a class="pc-head-link dropdown-toggle arrow-none me-0" data-pc-toggle="dropdown" href="#" role="button"
                        aria-haspopup="false" data-pc-auto-close="outside" aria-expanded="false">
                        <?php
                        // Déterminer l'avatar à afficher
                        $default_avatar = 'assets/images/user/avatar-2.jpg'; // Par défaut pour admin/modo
                        
                        if (isset($_SESSION['user_data'])) {
                            $role_id = $_SESSION['user_data']['role_id'] ?? 3;
                            
                            // Si utilisateur a une photo de profil
                            if (!empty($_SESSION['user_data']['profil_img'])) {
                                $avatar = $_SESSION['user_data']['profil_img'];
                            } 
                            // Sinon, déterminer l'avatar par défaut selon le rôle et le sexe
                            else {
                                switch ($role_id) {
                                    case 1: // Admin
                                        $default_avatar = 'assets/images/user/admin_avatar.jpg';
                                        break;
                                    case 2: // Modérateur
                                        $default_avatar = 'assets/images/user/moderator_avatar.jpg';
                                        break;
                                    case 3: // Utilisateur
                                        // Vérifier si le sexe est disponible
                                        $sexe = $_SESSION['user_data']['sexe'] ?? 'm';
                                        $default_avatar = ($sexe == 'f') ? 
                                            'assets/images/user/avatar-1.jpg' : 
                                            'assets/images/user/avatar-2.jpg';
                                        break;
                                }
                                $avatar = $default_avatar;
                            }
                        } else {
                            $avatar = $default_avatar;
                        }
                        ?>
                        <img src="<?php echo htmlspecialchars($avatar); ?>" alt="user-image" class="w-8 h-8 rounded-full" />
                    </a>
                    <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown p-2 overflow-hidden">
                        <div class="dropdown-header flex items-center justify-between py-4 px-5 bg-primary-500">
                            <div class="flex mb-1 items-center">
                                <div class="shrink-0">
                                    <img src="<?php echo htmlspecialchars($avatar); ?>" alt="user-image" class="w-10 rounded-full" />
                                </div>
                                <div class="grow ms-3">
                                    <h6 class="mb-1 text-white"><?php echo htmlspecialchars($_SESSION['user_data']['nom_display'] ?? 'Invité'); ?></h6>
                                    <span class="text-white"><?php echo htmlspecialchars($_SESSION['user_data']['role_libelle'] ?? 'Visiteur'); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="dropdown-body py-4 px-5">
                            <div class="profile-notification-scroll position-relative" style="max-height: calc(100vh - 225px)">
                                <div class="grid my-3">
                                    <a href="actions/logout.php" class="btn btn-primary flex items-center justify-center">
                                        <svg class="pc-icon me-2 w-[22px] h-[22px]">
                                            <use xlink:href="#custom-logout-1-outline"></use>
                                        </svg>
                                        Déconnexion
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</header>