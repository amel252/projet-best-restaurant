<?php

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTime $createdAt = null;

    #[ORM\Column]
    private ?int $state = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $delivery = null;
    
    /*le nv systeme */ 

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Menu $menu = null;

    #[ORM\Column(nullable: true)]
    private ?int $numberOfPeople = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $prestationDate = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTime $prestationTime = null;

    #[ORM\Column(nullable: true)]
    private ?float $menuSubtotal = null;

    #[ORM\Column(nullable: true)]
    private ?float $discountAmount = null;

    #[ORM\Column(nullable: true)]
    private ?float $deliveryPrice = null;

    #[ORM\Column(nullable: true)]
    private ?float $totalPrice = null;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $stripe_session_id = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $paymentMethod = null;

    /**
     * @var Collection<int, OrderStatusHistory>
     */
    #[ORM\OneToMany(targetEntity: OrderStatusHistory::class, mappedBy: 'commande')]
    private Collection $orderStatusHistories;

    public function __construct()
    {
        $this->orderStatusHistories = new ArrayCollection();
    }
   
    public function getId(): ?int
    {
        return $this->id;
    }
    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }
    public function setCreatedAt(\DateTime $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }
    public function getState(): ?int
    {
        return $this->state;
    }
    public function setState(int $state): static
    {
        $this->state = $state;
        return $this;
    }

    /* Adresse de prestation/livraison */ 
    public function getDelivery(): ?string
    {
        return $this->delivery;
    }
    public function setDelivery(string $delivery): static
    {
        $this->delivery = $delivery;
        return $this;
    }
    // Menu

    public function getMenu(): ?Menu
    {
        return $this->menu;
    }

    public function setMenu(?Menu $menu): static
    {
        $this->menu = $menu;
        return $this;
    }

    // Nombre de personnes

    public function getNumberOfPeople(): ?int
    {
        return $this->numberOfPeople;
    }

    public function setNumberOfPeople(?int $numberOfPeople): static
    {
        $this->numberOfPeople = $numberOfPeople;
        return $this;
    }

    // Date de prestation

    public function getPrestationDate(): ?\DateTime
    {
        return $this->prestationDate;
    }

    public function setPrestationDate(?\DateTime $prestationDate): static
    {
        $this->prestationDate = $prestationDate;
        return $this;
    }

    // Heure de prestation

    public function getPrestationTime(): ?\DateTime
    {
        return $this->prestationTime;
    }

    public function setPrestationTime(?\DateTime $prestationTime): static
    {
        $this->prestationTime = $prestationTime;
        return $this;
    }

    // Prix du menu

    public function getMenuSubtotal(): ?float
    {
        return $this->menuSubtotal;
    }

    public function setMenuSubtotal(?float $menuSubtotal): static
    {
        $this->menuSubtotal = $menuSubtotal;
        return $this;
    }

    // Remise

    public function getDiscountAmount(): ?float
    {
        return $this->discountAmount;
    }

    public function setDiscountAmount(?float $discountAmount): static
    {
        $this->discountAmount = $discountAmount;
        return $this;
    }

    // Prix de livraison

    public function getDeliveryPrice(): ?float
    {
        return $this->deliveryPrice;
    }

    public function setDeliveryPrice(?float $deliveryPrice): static
    {
        $this->deliveryPrice = $deliveryPrice;
        return $this;
    }

    // Prix total de la nouvelle commande

    public function getTotalPrice(): ?float
    {
        return $this->totalPrice;
    }

    public function setTotalPrice(?float $totalPrice): static
    {
        $this->totalPrice = $totalPrice;
        return $this;
    }

    /* User */ 
    public function getUser(): ?User
    {
        return $this->user;
    }
    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }
    // Mode de paiement

    public function getPaymentMethod(): ?string
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(?string $paymentMethod): static
    {
        $this->paymentMethod = $paymentMethod;

        return $this;
    }
    /* Stripe */ 
    public function getStripeSessionId(): ?string
    {
        return $this->stripe_session_id;
    }
    public function setStripeSessionId(?string $stripe_session_id): static
    {
        $this->stripe_session_id = $stripe_session_id;
        return $this;
    }

    /**
     * @return Collection<int, OrderStatusHistory>
     */
    public function getOrderStatusHistories(): Collection
    {
        return $this->orderStatusHistories;
    }

    public function addOrderStatusHistory(OrderStatusHistory $orderStatusHistory): static
    {
        if (!$this->orderStatusHistories->contains($orderStatusHistory)) {
            $this->orderStatusHistories->add($orderStatusHistory);
            $orderStatusHistory->setCommande($this);
        }

        return $this;
    }

    
}
