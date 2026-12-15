<?php

namespace App\Controller;

use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class PaymentController extends AbstractController
{
    /* Route de paiement initial*/ 
    #[Route('/commande/paiement/{id_order}', name: 'app_payment', methods: ['GET'])]
    public function index(
        int $id_order,
        OrderRepository $orderRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Vérification de la clé Stripe
        Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);

        // Récupération de la commande de l'utilisateur connecté
        $order = $orderRepository->findOneBy([
            'id' => $id_order,
            'user' => $this->getUser(),
        ]);

        if (!$order) {
            return $this->redirectToRoute('app_home');
        }

        // Vérification du moyen de paiement
        if ($order->getPaymentMethod() !== 'stripe') {
            throw new BadRequestHttpException(
                'Le paiement PayPal n’est pas encore disponible.'
            );
        }

        // Vérification de l'état de la commande
        if ($order->getState() !== 0) {
            throw new BadRequestHttpException(
                'Cette commande ne peut plus être payée.'
            );
        }

        $menu = $order->getMenu();
        $totalPrice = $order->getTotalPrice();

        if (!$menu || $totalPrice === null || $totalPrice <= 0) {
            throw new BadRequestHttpException(
                'Le montant de la commande est invalide.'
            );
        }

        // Conversion du montant en centimes pour Stripe
        $amountInCents = (int) round($totalPrice * 100);

        // Création de la session Stripe
        $checkoutSession = Session::create([
            'payment_method_types' => ['card'],
            'customer_email' => $this->getUser()->getEmail(),
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => $amountInCents,
                        'product_data' => [
                            'name' => 'Menu : ' . $menu->getTitle(),
                            'description' => sprintf(
                                '%d personnes - Livraison incluse',
                                $order->getNumberOfPeople()
                            ),
                        ],
                    ],
                    'quantity' => 1,
                ],
            ],
            'mode' => 'payment',
            'success_url' => rtrim($_ENV['DOMAIN'], '/')
                . '/commande/merci/{CHECKOUT_SESSION_ID}',
            'cancel_url' => rtrim($_ENV['DOMAIN'], '/')
                . '/compte/commande/' . $menu->getId(),
        ]);

        // Enregistrement de l'identifiant de session Stripe
        $order->setStripeSessionId($checkoutSession->id);
        $entityManager->flush();

        // Redirection vers Stripe
        return $this->redirect($checkoutSession->url);
    }
    /*Route paiement bien passé */ 
    #[Route('/commande/merci/{stripe_session_id}', name: 'app_payement_success', methods: ['GET'])]
    public function success(
        string $stripe_session_id,
        OrderRepository $orderRepository,
        EntityManagerInterface $entityManager
    ): Response {
        Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);

        // Recherche de la commande liée à cette session
        $order = $orderRepository->findOneBy([
            'stripe_session_id' => $stripe_session_id,
            'user' => $this->getUser(),
        ]);

        if (!$order) {
            return $this->redirectToRoute('app_home');
        }

        // Vérification réelle du paiement auprès de Stripe
        $checkoutSession = Session::retrieve($stripe_session_id);

        if (
            $checkoutSession->payment_status !== 'paid'
            || $checkoutSession->id !== $order->getStripeSessionId()
        ) {
            return $this->redirectToRoute('app_home');
        }

        // Mise à jour de la commande après paiement confirmé
        if ($order->getState() === 0) {
            $order->setState(1);
            $entityManager->flush();
        }

        return $this->render('payment/success.html.twig', [
            'order' => $order,
        ]);
    }
    /*Route modification paiement -> modif commande */ 
    #[Route('/commande/paiement/modification/{id_order}', name: 'app_payment_edit', methods: ['GET'])]
    public function editPayment(
        int $id_order,
        OrderRepository $orderRepository,
        EntityManagerInterface $entityManager
    ): Response {
        Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);

        // Récupération de la commande du client connecté
        $order = $orderRepository->findOneBy([
            'id' => $id_order,
            'user' => $this->getUser(),
        ]);
        if (!$order) {
            return $this->redirectToRoute('app_home');
        }
        // Vérification : seule une commande en attente peut être modifiée
        if ($order->getState() !== 1) {
            throw new BadRequestHttpException(
                'Cette commande ne peut plus être modifiée.'
            );
        }

        $menu = $order->getMenu();
        $totalPrice = $order->getPendingTotalPrice();

        if (!$menu || $totalPrice === null || $totalPrice <= 0) {
            throw new BadRequestHttpException(
                'Le nouveau montant de la commande est invalide.'
            );
        }

        // Conversion en centimes
        $amountInCents = (int) round($totalPrice * 100);

        // Création de la nouvelle session Stripe
        $checkoutSession = Session::create([
            'payment_method_types' => ['card'],
            'customer_email' => $this->getUser()->getEmail(),
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => $amountInCents,
                        'product_data' => [
                            'name' => 'Modification du menu : ' . $menu->getTitle(),
                            'description' => sprintf(
                                '%d personnes - Livraison incluse',
                                $order->getPendingNumberOfPeople()
                            ),
                        ],
                    ],
                    'quantity' => 1,
                ],
            ],
            'mode' => 'payment',
            'success_url' => rtrim($_ENV['DOMAIN'], '/')
                . '/commande/modification/merci/{CHECKOUT_SESSION_ID}',
            'cancel_url' => rtrim($_ENV['DOMAIN'], '/')
                . '/compte/mes-commandes/' . $order->getId(),
        ]);

        // Enregistrement de la nouvelle session sans écraser l'ancienne
        $order->setPendingStripeSessionId($checkoutSession->id);
        $entityManager->flush();
        return $this->redirect($checkoutSession->url);
    }
    /*Route verif nouveau paiement stripe */ 
    #[Route('/commande/modification/merci/{stripe_session_id}', name: 'app_payment_edit_success', methods: ['GET'])]
    public function editPaymentSuccess(
        string $stripe_session_id,
        OrderRepository $orderRepository,
        EntityManagerInterface $entityManager
    ): Response {
        Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);

        // Retrouver la commande appartenant à l'utilisateur
        $order = $orderRepository->findOneBy([
            'pendingStripeSessionId' => $stripe_session_id,
            'user' => $this->getUser(),
        ]);

        // Permet aussi de retrouver la commande si la page de succès est rechargée
        if (!$order) {
            $order = $orderRepository->findOneBy([
                'stripe_session_id' => $stripe_session_id,
                'user' => $this->getUser(),
            ]);
        }

        if (!$order) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        // Vérifier le paiement auprès de Stripe
        $stripeSession = Session::retrieve($stripe_session_id);

        if (
            $stripeSession->payment_status !== 'paid'
            || $stripeSession->id !== $stripe_session_id
        ) {
            throw new BadRequestHttpException('Le paiement n’a pas été confirmé.');
        }

        // Si le paiement de modification n'a pas encore été appliqué
        if ($order->getPendingStripeSessionId() === $stripe_session_id) {

            // Remplacer les anciennes informations par les nouvelles
            $order->setDelivery($order->getPendingDelivery());
            $order->setNumberOfPeople($order->getPendingNumberOfPeople());
            $order->setPrestationDate($order->getPendingPrestationDate());
            $order->setPrestationTime($order->getPendingPrestationTime());

            $order->setMenuSubtotal($order->getPendingMenuSubtotal());
            $order->setDiscountAmount($order->getPendingDiscountAmount());
            $order->setDeliveryPrice($order->getPendingDeliveryPrice());
            $order->setTotalPrice($order->getPendingTotalPrice());

            // Enregistrer le nouvel identifiant de paiement
            $order->setStripeSessionId($stripe_session_id);

            // Vider les informations temporaires
            $order->setPendingStripeSessionId(null);
            $order->setPendingDelivery(null);
            $order->setPendingNumberOfPeople(null);
            $order->setPendingPrestationDate(null);
            $order->setPendingPrestationTime(null);
            $order->setPendingMenuSubtotal(null);
            $order->setPendingDiscountAmount(null);
            $order->setPendingDeliveryPrice(null);
            $order->setPendingTotalPrice(null);

            $entityManager->flush();
        }

        return $this->render('payment/success.html.twig', [
            'order' => $order,
        ]);
    }
}
