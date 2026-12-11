<?php

namespace App\Form;

use App\Entity\Station;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('adresse', TextType::class, [
            'label' => 'Adresse de la station',
            'required' => true,
            'empty_data' => '',
            'attr' => ['placeholder' => 'Ex. Centre-ville', 'maxlength' => 255],
            'help' => 'Le nombre de vélos présents est calculé automatiquement à partir des vélos rattachés.',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Station::class]);
    }
}
