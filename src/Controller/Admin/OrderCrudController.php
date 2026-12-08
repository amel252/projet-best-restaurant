<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Entity\OrderStatusHistory;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TimeField;
use Symfony\Component\HttpFoundation\Response;

class OrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Commande')
            ->setEntityLabelInPlural('Commandes')
            ->setPageTitle(Crud::PAGE_INDEX, 'Gestion des commandes')
            ->setPageTitle(Crud::PAGE_DETAIL, 'Détail de la commande')
            ->showEntityActionsInlined();
    }

    public function configureActions(Actions $actions): Actions
    {
        $show = Action::new('Afficher', 'Afficher')
            ->linkToCrudAction('show')
            ->setIcon('fa fa-eye')
            ->addCssClass('btn btn-info');

        return $actions
            ->add(Crud::PAGE_INDEX, $show)
            ->update(Crud::PAGE_INDEX, Action::EDIT, function (Action $action) {
                return $action
                    ->setLabel('Modifier')
                    ->setIcon('fa fa-pencil');
            })
            ->remove(Crud::PAGE_INDEX, Action::NEW)
            ->remove(Crud::PAGE_INDEX, Action::DELETE);
    }

    #[AdminRoute(path: '/show', name: 'show')]
    public function show(AdminContext $context): Response
    {
        $order = $context->getEntity()->getInstance();

        if (!$order instanceof Order) {
            throw new \RuntimeException('Aucune commande trouvée.');
        }

        return $this->render('admin/orderDetail.html.twig', [
            'order' => $order,
        ]);
    }

    public function configureFields(string $pageName): iterable
    {
        $statusChoices = [
            'En attente de validation' => 1,
            'Accepté' => 2,
            'En préparation' => 3,
            'En cours de livraison' => 4,
            'Livré' => 5,
            'En attente du retour de matériel' => 6,
            'Terminée' => 7,
        ];

        if ($pageName === Crud::PAGE_EDIT) {
            return [
                ChoiceField::new('state')
                    ->setLabel('Statut')
                    ->setChoices($statusChoices),
            ];
        }

        return [
            IdField::new('id'),
            DateField::new('createdAt')
                ->setLabel('Date de commande'),
            AssociationField::new('user')
                ->setLabel('Client'),
            DateField::new('prestationDate')
                ->setLabel('Date prestation'),
            TimeField::new('prestationTime')
                ->setLabel('Heure prestation'),

            ChoiceField::new('state')
                ->setLabel('Statut')
                ->setChoices($statusChoices)
                ->renderAsBadges(),
            NumberField::new('totalPrice')
                ->setLabel('Total TTC')
                ->setNumDecimals(2)
                ->setNumberFormat('%s €'),
        ];
    }

    public function updateEntity(
        EntityManagerInterface $entityManager,
        object $entityInstance
    ): void {
        if (!$entityInstance instanceof Order) {
            parent::updateEntity($entityManager, $entityInstance);
            return;
        }

        // Récupération de l'ancien statut
        $oldData = $entityManager
            ->getUnitOfWork()
            ->getOriginalEntityData($entityInstance);

        $oldState = $oldData['state'] ?? null;
        $newState = $entityInstance->getState();

        // On enregistre uniquement si le statut a changé
        if ($oldState !== null && $oldState !== $newState) {
            $history = new OrderStatusHistory();

            $history->setOldState($oldState);
            $history->setNewState($newState);
            $history->setChangedAt(new \DateTimeImmutable());
            $history->setCommande($entityInstance);

            $user = $this->getUser();

            if ($user instanceof User) {
                $history->setChangedBy($user);
            }

            $entityManager->persist($history);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
}
