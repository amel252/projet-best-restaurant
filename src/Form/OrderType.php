<?php

namespace App\Form;

use App\Entity\Order;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;

class OrderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Adresse de livraison
            ->add('deliveryAddress', TextareaType::class, [
                'label' => 'Adresse de livraison',
                'mapped' => false,
                'data' => $options['delivery_address'],
                'required' => true,
                'attr' => [
                    'placeholder' => 'Saisissez votre adresse complète',
                    'rows' => 3,
                ],
                'constraints' => [
                    new NotBlank(
                        message: 'Veuillez renseigner votre adresse de livraison.'
                    ),
                ],
            ])

            // Date de prestation
            ->add('prestationDate', DateType::class, [
                'label' => 'Date de la prestation',
                'widget' => 'single_text',
                'input' => 'datetime',
                'required' => true,
                'constraints' => [
                    new NotBlank(
                        message: 'Veuillez choisir la date de prestation.'
                    ),
                ],
            ])

            // Heure souhaitée
            ->add('prestationTime', TimeType::class, [
                'label' => 'Heure souhaitée',
                'widget' => 'single_text',
                'input' => 'datetime',
                'required' => true,
                'constraints' => [
                    new NotBlank(
                        message: 'Veuillez choisir une heure.'
                    ),
                ],
            ])

            // Nombre de personnes
            ->add('numberOfPeople', IntegerType::class, [
                'label' => 'Nombre de personnes',
                'required' => true,
                'attr' => [
                    'min' => 1,
                    'placeholder' => 'Nombre de convives',
                ],
                'constraints' => [
                    new NotBlank(
                        message: 'Veuillez indiquer le nombre de personnes.'
                    ),
                    new GreaterThanOrEqual(
                        value: 1,
                        message: 'Le nombre de personnes doit être au minimum de 1.'
                    ),
                ],
            ]);

        // Moyen de paiement uniquement lors de la création
        if (!$options['is_edit']) {
            $builder->add('paymentMethod', ChoiceType::class, [
                'label' => 'Choisissez votre moyen de paiement',
                'choices' => [
                    'Carte bancaire (Stripe)' => 'stripe',
                    'PayPal' => 'paypal',
                ],
                'expanded' => true,
                'multiple' => false,
                'required' => true,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Order::class,
            'addresses' => [],
            'delivery_address' => '',
            'is_edit' => false,
        ]);
    }
}
