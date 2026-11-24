<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\Order;
use App\Form\OrderType;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController; 

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Form\FormError;


#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class OrderController extends AbstractController
{
    /*1ere étape : on récup le menu choisi par user puis affiche le form de prestation */ 
    #[Route('/compte/commande/{id}', name: 'app_order',  methods: ['GET', 'POST'])]
    public function index(Menu $menu , Request $request ,EntityManagerInterface $entityManager): Response
    {
        /*Récup le user connecté */ 
        $user = $this->getUser();
        /*Récup la 1ere l'adresse lors de register  */ 
        $address = $user->getAddresses()->first() ?: null;
        /*Création une commande en memoire , pas encore en BD*/
        $order= new Order();
        //Associer la commande avec le user connecté 
        $order->setUser($user);
        // Associer la commande avec user connecté 
        $order->setMenu($menu);
        // Enregistrement de la date de création de la commande.
        $order->setCreatedAt(new \DateTime());
        // État 1 : commande en attente de paiement.
        $order->setState(1);
        // Nombre de personnes initial : minimum du menu
        $order->setNumberOfPeople($menu->getMinPeople());

        // Création du form à partir de l'entité Order.
        $form = $this->createForm(OrderType::class, $order, [
            // L'adresse enregistrée est proposée automatiquement dans champ deliveryAddress
            'delivery_address' => $address
                ? $address->getAddress() . "\n"
                    . $address->getPostalCode() . ' '
                    . $address->getCity() . "\n"
                    . $address->getCountry()
                : '',
        ]);

        // Récupération et traitement des données envoyées par le formulaire.
        $form->handleRequest($request);

        // Valeurs du récapitulatif
        $menuSubtotal = 0;
        $discountAmount = 0;
        $deliveryPrice = 5.00;
        $totalPrice = 0;

        // Récupération du nombre de personnes
        $minimumPeople = (int) $menu->getMinPeople();
        $numberOfPeople = (int) $order->getNumberOfPeople();

        // Calcul des prix
        if ($minimumPeople > 0 && $numberOfPeople >= $minimumPeople) {
            // Prix par personne
            $pricePerPerson = $menu->getBasePrice() / $minimumPeople;
            // Sous-total
            $menuSubtotal = $pricePerPerson * $numberOfPeople;
            // Remise de 10 % à partir de 5 personnes supplémentaires
            if ($numberOfPeople >= $minimumPeople + 5) {
                $discountAmount = $menuSubtotal * 0.10;
            }
            // Total
            $totalPrice = $menuSubtotal
                - $discountAmount
                + $deliveryPrice;
        }

        // Traitement du formulaire
        if ($form->isSubmitted()) {

            if (!$form->isValid()) {
                // Le formulaire contient des erreurs : on affiche les erreurs sans enregistrer.

            } elseif ($numberOfPeople < $minimumPeople) {
                $form->get('numberOfPeople')->addError(
                    new FormError(
                        'Le nombre de personnes doit être au minimum de '
                        . $minimumPeople . '.'
                    )
                );
            } elseif ($request->request->has('update_price')) {
                // Bouton "Mettre à jour le prix",Les montants sont recalculés et affichés.

            } elseif ($request->request->has('proceed_payment')) {
                // Bouton "Accéder au paiement"

                $order->setDelivery(
                    // Adresse de livraison
                    $form->get('deliveryAddress')->getData()
                );

                // Enregistrement des montants
                $order->setMenuSubtotal(round($menuSubtotal, 2));
                $order->setDiscountAmount(round($discountAmount, 2));
                $order->setDeliveryPrice(round($deliveryPrice, 2));
                $order->setTotalPrice(round($totalPrice, 2));

                // Enregistrement en base de données
                $entityManager->persist($order);
                $entityManager->flush();

                // Redirection vers la suite du parcours de paiement
                // À remplacer par ta route Stripe/PayPal lorsqu'elle sera prête.
                return $this->redirectToRoute('app_order');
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

