<?php

namespace App\Form;

use App\Entity\Equipement;
use App\Entity\Salle;
use App\Entity\Site;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class SalleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom de la salle',
                'constraints' => [new NotBlank()],
            ])
            ->add('etage', IntegerType::class, [
                'label' => 'Étage',
                'constraints' => [new NotBlank(), new Range(min: -2, max: 200)],
            ])
            ->add('capacite', IntegerType::class, [
                'label' => 'Capacité (personnes)',
                'constraints' => [new NotBlank(), new Range(min: 1, max: 1000)],
            ])
            ->add('site_id', EntityType::class, [
                'class' => Site::class,
                'label' => 'Site',
                'choice_label' => 'nom',
                'query_builder' => $options['site'] === null
                    ? null
                    : static fn (EntityRepository $repository): QueryBuilder => $repository->createQueryBuilder('site')
                        ->andWhere('site.id = :site')
                        ->setParameter('site', $options['site']->getId()),
            ])
            ->add('equipements', EntityType::class, [
                'class' => Equipement::class,
                'label' => 'Équipements',
                'choice_label' => 'nom',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'row_attr' => ['class' => 'equipment-field'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Salle::class,
            'site' => null,
        ]);
        $resolver->setAllowedTypes('site', [Site::class, 'null']);
    }
}
