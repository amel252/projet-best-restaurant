<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\Order;
use App\Form\OrderType;
use App\Service\DeliveryDistanceService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class OrderController extends AbstractController
{
    #[Route('/compte/commande/{id}', name: 'app_order', methods: ['GET', 'POST'])]
    public function index(
        Menu $menu,
        Request $request,
        EntityManagerInterface $entityManager,
        DeliveryDistanceService $distanceService
    ): Response {
        // Utilisateur connecté
        $user = $this->getUser();

        // Première adresse enregistrée
        $address = $user->getAddresses()->first() ?: null;

        // Création de la commande en mémoire
        $order = new Order();
        $order->setUser($user);
        $order->setMenu($menu);
        $order->setCreatedAt(new \DateTime());
        $order->setState(1);
        $order->setNumberOfPeople($menu->getMinPeople());

        // Création du formulaire
        $form = $this->createForm(OrderType::class, $order, [
            'delivery_address' => $address
                ? $address->getAddress() . "\n"
                    . $address->getPostalCode() . ' '
                    . $address->getCity() . "\n"
                    . $address->getCountry()
                : '',
        ]);

        $form->handleRequest($request);

        // Valeurs initiales
        $menuSubtotal = 0;
        $discountAmount = 0;
        $deliveryPrice = 5.00;
        $totalPrice = 0;

        $minimumPeople = (int) $menu->getMinPeople();
        $numberOfPeople = (int) $order->getNumberOfPeople();

        // Calcul du prix du menu et de la remise
        if ($minimumPeople > 0 && $numberOfPeople >= $minimumPeople) {
            $pricePerPerson = $menu->getBasePrice() / $minimumPeople;
            $menuSubtotal = $pricePerPerson * $numberOfPeople;

            if ($numberOfPeople >= $minimumPeople + 5) {
                $discountAmount = $menuSubtotal * 0.10;
            }

            $totalPrice = $menuSubtotal
                - $discountAmount
                + $deliveryPrice;
        }

        if ($form->isSubmitted()) {

            if (!$form->isValid()) {
                // On affiche les erreurs du formulaire.

            } elseif ($numberOfPeople < $minimumPeople) {
                $form->get('numberOfPeople')->addError(
                    new FormError(
                        'Le nombre de personnes doit être au minimum de '
                        . $minimumPeople . '.'
                    )
                );

            } else {
                // Les deux boutons passent par le même calcul.
                $deliveryAddress = trim(
                    (string) $form->get('deliveryAddress')->getData()
                );

                $calculationSucceeded = false;

                try {
                    // Vérification de la commune de livraison
                    $isBordeaux = $distanceService->isInBordeauxCommune(
                        $deliveryAddress
                    );

                    // Hors Bordeaux : calcul de la distance routière
                    if (!$isBordeaux) {
                        $distance = $distanceService->getDistanceInKm(
                            $deliveryAddress
                        );

                        $deliveryPrice = 5.00 + ($distance * 0.59);
                    } else {
                        $deliveryPrice = 5.00;
                    }

                    $totalPrice = $menuSubtotal
                        - $discountAmount
                        + $deliveryPrice;

                    $calculationSucceeded = true;

                } catch (\Throwable $exception) {
                    $form->get('deliveryAddress')->addError(
                        new FormError(
                            'Impossible de calculer les frais de livraison. '
                            . 'Vérifiez votre adresse.'
                        )
                    );
                }

                // Bouton : Mettre à jour le prix
                if ($request->request->has('update_price')) {
                    // Aucun enregistrement en base de données.
                }

                // Bouton : Accéder au paiement
                elseif (
                    $request->request->has('proceed_payment')
                    && $calculationSucceeded
                ) {
                    $order->setDelivery($deliveryAddress);

                    $order->setMenuSubtotal(round($menuSubtotal, 2));
                    $order->setDiscountAmount(round($discountAmount, 2));
                    $order->setDeliveryPrice(round($deliveryPrice, 2));
                    $order->setTotalPrice(round($totalPrice, 2));

                    // Enregistrement de la commande
                    $entityManager->persist($order);
                    $entityManager->flush();

                    // Redirection vers route de paiement.
                    return $this->redirectToRoute('app_payment',[
                        'id_order' => $order->getId()]
                    );
                }
            }
        }

        // Affichage de la page
        return $this->render('order/index.html.twig', [
            'menu' => $menu,
            'user' => $user,
            'address' => $address,
            'orderForm' => $form->createView(),

            'menuSubtotal' => round($menuSubtotal, 2),
            'discountAmount' => round($discountAmount, 2),
            'deliveryPrice' => round($deliveryPrice, 2),
            'totalPrice' => round($totalPrice, 2),
        ]);
    }
}
