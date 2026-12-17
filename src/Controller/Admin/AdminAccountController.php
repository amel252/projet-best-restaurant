<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminAccountController extends AbstractController
{
    #[Route('/admin/mon-profil', name: 'admin_account_profile')]
    public function profile(): Response
    {
        return $this->render('admin/account/profile.html.twig', [
            'user' => $this->getUser(),
        ]);
    }
}
