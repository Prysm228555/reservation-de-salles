<?php

namespace App\Form;

use App\Entity\Reservation;
use App\Entity\Salarie;
use App\Entity\Salle;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date_reservation', DateType::class, [
                'label' => 'Date',
                'widget' => 'single_text',
                'constraints' => [new NotBlank()],
            ])
            ->add('creneau', ChoiceType::class, [
                'label' => 'Créneau',
                'choices' => [
                    'Matin' => 'Matin',
                    'Après-midi' => 'Après-midi',
                ],
            ])
            ->add('salle_id', EntityType::class, [
                'class' => Salle::class,
                'label' => 'Salle',
                'choice_label' => 'nom',
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Confirmée' => 'Confirmée',
                    'Annulée' => 'Annulée',
                    'Terminée' => 'Terminée',
                ],
            ])
        ;

        if ($options['can_manage']) {
            $builder->add('salarie_id', EntityType::class, [
                'class' => Salarie::class,
                'label' => 'Salarié',
                'choice_label' => static fn (Salarie $salarie): string => $salarie->getPrenom().' '.$salarie->getNom(),
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
            'can_manage' => false,
        ]);
        $resolver->setAllowedTypes('can_manage', 'bool');
    }
}
