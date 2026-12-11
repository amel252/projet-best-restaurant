<?php

namespace App\Controller\Account;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use App\Entity\User;
use App\Form\ProfileType;
use App\Form\PasswordUserType;

use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\Address;
use App\Repository\AddressRepository;
use App\Form\AddressUserType;

use Stripe\Stripe;
use Stripe\Checkout\Session;
use App\Repository\OrderRepository;

use App\Entity\Order;
use App\Form\OrderType;
use App\Service\DeliveryDistanceService;
use Symfony\Component\Form\FormError;



final class AccountController extends AbstractController
{

    // pour eviter de mettre entityMan dans chaque route 
    private $entityManager ;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;

    }
    
    // fonction modif mot-de-passe compte
    #[Route('/compte/modifier-mot-de-passe', name:'app_account_edit_password')]
    public function editPassword(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher):response
    {
        //  on cible le user connecté 
        $user=$this->getUser();
        
        // vérif si le user est connecté ? sinon redirection login 
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        //  création de formulaire
        $form = $this->createForm(PasswordUserType::class, $user);
        //  écoute la requette si le formulaire est soumis 
        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()){
        
            //  mettre à jour le MDP 
            $newPassword = $form->get('newPassword')->getData();
            $user->setPassword(
                $passwordHasher->hashPassword($user, $newPassword)
            );
            // on le met à jour dans la BD
            $entityManager->flush();
        
            $this->addFlash(
                'success',
                'Votre mot de passe a été modifié avec succès'
            );
            //  quand tout est ok , redirige vers compte
            return $this->redirectToRoute('app_profile');
        }
        return $this->render('account/password_edit.html.twig',[
            'modifyPwd'=> $form->createView()
        ]);
    }
    /*Route pour afficher les commandes en profile user */ 
    #[Route('/compte/mes-commandes', name: 'app_account_orders', methods: ['GET'])]
    public function orders(OrderRepository $orderRepository): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Récupération des commandes du client connecté
        $orders = $orderRepository->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );

        return $this->render('account/orders.html.twig', [
            'orders' => $orders,
        ]);
    }

    /*Route pour afficher une commande speciale  */ 
    #[Route('/compte/mes-commandes/{id_order}', name: 'app_account_order', methods: ['GET'])]
    public function orderDetails(
        int $id_order,
        OrderRepository $orderRepository
    ): Response {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // On récupère uniquement une commande appartenant au client connecté
        $order = $orderRepository->findOneBy([
            'id' => $id_order,
            'user' => $user,
        ]);

        if (!$order) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        return $this->render('account/order_details.html.twig', [
            'order' => $order,
        ]);
    }

    /*Route pour modifier commande*/ 
    #[Route('/compte/mes-commandes/{id_order}/modifier', name: 'app_account_order_edit', methods: ['GET', 'POST'])]
    public function editOrder(
        int $id_order,
        Request $request,
        OrderRepository $orderRepository,
        DeliveryDistanceService $distanceService
    ): Response {
        // Récup la commande du client connecté 
        $order = $orderRepository->findOneBy([
            'id' => $id_order,
            'user' => $this->getUser(),
        ]);
        // Vérif si commande existe 
        if (!$order) {
            throw $this->createNotFoundException('Commande introuvable.');
        }
        // Verif que commande peut etre modifié 
        if ($order->getState() !== 1) {
            throw $this->createAccessDeniedException(
                'Cette commande ne peut plus être modifiée.'
            );
        }
        // Récup le menu de la commande 
        $menu = $order->getMenu();
        if (!$menu) {
        throw $this->createNotFoundException('Menu introuvable.');
        }
        
        $minimumPeople = (int) $menu->getMinPeople();

        // Sauvegarder les anciennes valeurs de la commande
        $oldNumberOfPeople = $order->getNumberOfPeople();
        $oldPrestationDate = $order->getPrestationDate();
        $oldPrestationTime = $order->getPrestationTime();
        //  Créer le form  de modif avec infos actuelles 
        $form = $this->createForm(OrderType::class, $order, [
            'is_edit' => true,
            'delivery_address' => $order->getDelivery(),
        ]);

        $form->handleRequest($request);

        // Vérif si form est valide 
        if ($form->isSubmitted() && $form->isValid()) {
            $numberOfPeople = (int) $order->getNumberOfPeople();
            // num min de personnes 
            if ($numberOfPeople < $minimumPeople) {
                $this->addFlash(
                    'danger',
                    'Le nombre minimum de personnes n\'est pas respecté.'
                );
            } else {
                // Récupérer la nouvelle adresse
                $deliveryAddress = trim(
                    (string) $form->get('deliveryAddress')->getData()
                );

                try {
                    // Calculer les frais de livraison
                    $deliveryPrice = 5.00;

                    if (!$distanceService->isInBordeauxCommune($deliveryAddress)) {
                    $distance = $distanceService->getDistanceInKm($deliveryAddress);
                    $deliveryPrice = 5.00 + ($distance * 0.59);
                    }

                    // Calculer le prix du menu
                    $pricePerPerson = $menu->getBasePrice() / $menu->getMinPeople();;
                    $menuSubtotal = $pricePerPerson * $numberOfPeople;

                    // Calculer la remise de 10 %
                    $discountAmount = 0;

                    if ($numberOfPeople >= $minimumPeople + 5) {
                        $discountAmount = $menuSubtotal * 0.10;
                    }
                   
                     // Calculer le nouveau prix total
                    $totalPrice = $menuSubtotal - $discountAmount + $deliveryPrice;

                    // Enregistrement temporaire des nouvelles informations
                    $order->setPendingDelivery($deliveryAddress);
                    $order->setPendingNumberOfPeople($numberOfPeople);
                    $order->setPendingPrestationDate($order->getPrestationDate());
                    $order->setPendingPrestationTime($order->getPrestationTime());

                    $order->setPendingMenuSubtotal(round($menuSubtotal, 2));
                    $order->setPendingDiscountAmount(round($discountAmount, 2));
                    $order->setPendingDeliveryPrice(round($deliveryPrice, 2));
                    $order->setPendingTotalPrice(round($totalPrice, 2));

                    // Restaurer les anciennes informations de la commande
                    $order->setNumberOfPeople($oldNumberOfPeople);
                    $order->setPrestationDate($oldPrestationDate);
                    $order->setPrestationTime($oldPrestationTime);
                    // Enregistrer les modifications temporaires en base de données
                    $this->entityManager->flush();
                    // redirect page order
                    $this->addFlash('success', 'Votre commande a bien été modifiée.');

                    return $this->redirectToRoute('app_account_order', [
                        'id_order' => $order->getId()
]);

                    // retour page detail commande
                    return $this->redirectToRoute('app_account_order', [
                        'id_order' => $order->getId(),
                    ]);

                } catch (\Throwable $exception) {
                   $this->addFlash(
                        'danger',
                        'Impossible de calculer les frais de livraison. Vérifiez votre adresse.'
                    );
                }
            }
        }

        return $this->render('account/order_edit.html.twig', [
            'order' => $order,
            'editForm' => $form->createView(),
        ]);
    }


}
