<?php

namespace App\Form;

use App\Entity\Station;
use App\Entity\Velo;
use App\Enum\EtatVelo;
use App\Repository\StationRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class VeloType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('numeroSerie', TextType::class, [
                'label' => 'Numéro de série',
                'empty_data' => '',
                // Clé primaire : non modifiable après la création.
                'disabled' => $options['modification'],
                'attr' => ['placeholder' => 'Ex. VS-1042', 'maxlength' => 30],
                'help' => $options['modification'] ? 'Le numéro de série ne peut pas être modifié.' : null,
            ])
            ->add('type', TextType::class, [
                'label' => 'Type',
                'empty_data' => '',
                'attr' => ['placeholder' => 'Ex. Vélo urbain', 'maxlength' => 60],
            ])
            ->add('couleur', TextType::class, [
                'label' => 'Couleur',
                'empty_data' => '',
                'attr' => ['placeholder' => 'Ex. Bleu', 'maxlength' => 40],
            ])
            ->add('etat', EnumType::class, [
                'class' => EtatVelo::class,
                'label' => 'État',
                'choice_label' => fn (EtatVelo $etat) => $etat->libelle(),
            ])
            ->add('station', EntityType::class, [
                'class' => Station::class,
                'label' => 'Station',
                'required' => false,
                'placeholder' => 'Aucune station',
                'choice_label' => 'adresse',
                'query_builder' => fn (StationRepository $r) => $r->createQueryBuilder('s')->orderBy('s.adresse', 'ASC'),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Velo::class,
            'modification' => false,
        ]);
        $resolver->setAllowedTypes('modification', 'bool');
    }
}
