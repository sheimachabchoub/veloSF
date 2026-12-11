<?php

namespace App\Form;

use App\Entity\Fournisseur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FournisseurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('informations', TextType::class, [
            'label' => 'Informations du fournisseur',
            'empty_data' => '',
            'attr' => ['placeholder' => 'Ex. CycloMed SARL — Sfax — 74 412 300', 'maxlength' => 255],
            'help' => 'Nom, ville et téléphone du fournisseur.',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Fournisseur::class]);
    }
}
