<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;

use App\Entity\User;
use App\Entity\Category;
use App\Entity\Order;
use App\Entity\Allergen;
use App\Entity\OpeningHour;
use App\Entity\SiteInformation;
use App\Entity\UsefullLink;
use App\Entity\LegalPage;
use App\Entity\Menu;



use App\Controller\Admin\UserCrudController;
use App\Controller\Admin\CategoryCrudController;
use App\Controller\Admin\OpeningHurCrudController;
use App\Controller\Admin\SiteInformationCrudController;
use App\Controller\Admin\UsefullLinkCrudController;
use App\Controller\Admin\LegalPageCrudController;

use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;

use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use Symfony\Component\Security\Core\User\UserInterface;

// Cette classe permet de fabriquer des URLs vers une page EasyAdmin.

#[IsGranted('ROLE_ADMIN')]
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{

    /*stylisation en tete */ 
    public function configureUserMenu(UserInterface $user): UserMenu
    {
        return parent::configureUserMenu($user)
            ->displayUserName(false)
            ->displayUserAvatar(true)
            ->addMenuItems([
                MenuItem::linkToRoute(
                    'Mon profil',
                    'fas fa-user',
                    'admin_account_profile'
                ),
            ]);
    }
        public function configureAssets(): Assets
    {
        return Assets::new()
            ->addCssFile('css/admin.css');
    }
    // ce fichier est le point d'entrée de mon interface d'admin 
    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig');

    }

    public function configureDashboard(): Dashboard
    {
          // Config générale du tableau de bord
        return Dashboard::new()
        // Le texte affiché en haut à gauche de l'administration
            ->setTitle('Vite&Gourmand')
            ->disableDarkMode();
    }

    public function configureMenuItems(): iterable
    {
         // Les éléments qui s'affcihent dans le menu vertical à gauche
    
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::linkToRoute('Utilisateurs', 'fas fa-user','admin_user_index');
        yield MenuItem::linkToRoute('Categories', 'fas fa-list', 'admin_category_index');

        yield MenuItem::subMenu('Gestion du catalogue', 'fas fa-utensils')
        ->setSubItems([
            MenuItem::linkToRoute('Menus', 'fas fa-book-open', 'admin_menu_index'),
            MenuItem::linkToRoute('Plats', 'fas fa-utensils', 'admin_product_index'),
            
        
    ]); 
        
        yield MenuItem::linkToRoute('Commandes', 'fas fa-sort', 'admin_order_index');
        yield MenuItem::linkToRoute('Allergènes', 'fas fa-leaf', 'admin_allergen_index');
    
        // Gestion du contenu du site
        yield MenuItem::subMenu('Footer', 'fas fa-shoe-prints')
            ->setSubItems([
                MenuItem::linkToRoute("Horaires d'ouvertures", 'fas fa-clock', 'admin_opening_hour_index'),
                MenuItem::linkToRoute("Information du site", 'fas fa-info-circle', 'admin_site_information_index'),
                MenuItem::linkToRoute('Liens utiles','fas fa-link','admin_usefull_link_index'
                ),
                MenuItem::linkToRoute('Gestion des pages juridiques','fas fa-balance-scale','admin_legal_page_index'
                ),

            ]);
    }
}
