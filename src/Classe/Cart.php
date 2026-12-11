<?php

namespace App\Classe;

use App\Entity\Menu;
use Symfony\Component\HttpFoundation\RequestStack;

class Cart
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    // Ajouter un menu au panier
    public function add(Menu $menu): void
    {
        $cart = $this->requestStack->getSession()->get('menu_cart', []);
        $menuId = $menu->getId();

        if (isset($cart[$menuId])) {
            $cart[$menuId]['qty']++;
        } else {
            $cart[$menuId] = [
                'object' => $menu,
                'qty' => 1
            ];
        }
        $this->requestStack->getSession()->set('menu_cart', $cart);
    }

    // Récupérer le panier
    public function getCart(): array
    {
        return $this->requestStack->getSession()->get('menu_cart', []);
    }

    // Vider le panier
    public function removeCart(): void
    {
        $this->requestStack->getSession()->set('menu_cart', []);
    }

    // Diminuer la quantité d'un menu
    public function decreaseCart(int $id): void
    {
        $cart = $this->getCart();

        if (!isset($cart[$id])) {
            return;
        }

        if ($cart[$id]['qty'] > 1) {
            $cart[$id]['qty']--;
        } else {
            unset($cart[$id]);
        }
        $this->requestStack->getSession()->set('menu_cart', $cart);
    }

    // Augmenter la quantité d'un menu
    public function increaseCart(int $id): void
    {
        $cart = $this->getCart();

        if (isset($cart[$id])) {
            $cart[$id]['qty']++;
            $this->requestStack->getSession()->set('menu_cart', $cart);
        }
    }

    // Calculer le nombre total de menus
    public function fullQuantity(): int
    {
        $quantity = 0;
        foreach ($this->getCart() as $menu) {
            $quantity += $menu['qty'];
        }
        return $quantity;
    }

    // Calculer le prix total des menus
    public function getTotalPrice(): float
    {
        $price = 0;
        foreach ($this->getCart() as $menu) {
            $price += $menu['object']->getBasePrice() * $menu['qty'];
        }
        return $price;
    }

    // Calculer les frais de livraison
    public function getDeliveryPrice(): float
    {
        if ($this->getTotalPrice() >= 50) {
            return 0;
        }
        return 5;
    }
    // Calculer le total avec livraison
    public function getTotal(): float
    {
        return $this->getTotalPrice() + $this->getDeliveryPrice();
    }
    // Supprimer un menu du panier
    public function remove(int $id): void
    {
        $cart = $this->getCart();

        if (isset($cart[$id])) {
            unset($cart[$id]);
        }
        $this->requestStack->getSession()->set('menu_cart', $cart);
    }
}
