<?php

namespace App\Form;

use App\Entity\Technicien;
use App\Enum\CategorieUtilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class TechnicienType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('identite', TextType::class, [
                'property_path' => 'utilisateur.identite',
                'label' => 'Nom et prénom',
                'empty_data' => '',
                'attr' => ['placeholder' => 'Ex. Ali Trabelsi', 'maxlength' => 150],
            ])
            ->add('email', EmailType::class, [
                'property_path' => 'utilisateur.email',
                'label' => 'Adresse e-mail',
                'empty_data' => '',
                'attr' => ['placeholder' => 'ex. ali.trabelsi@velosf.tn', 'maxlength' => 180],
            ])
            ->add('telephone', TelType::class, [
                'property_path' => 'utilisateur.telephone',
                'label' => 'Téléphone',
                'required' => false,
                'attr' => ['placeholder' => '+216 22 345 678', 'maxlength' => 20],
            ])
            ->add('categorie', EnumType::class, [
                'property_path' => 'utilisateur.categorie',
                'class' => CategorieUtilisateur::class,
                'choices' => Technicien::CATEGORIES,
                'choice_label' => fn (CategorieUtilisateur $c) => $c->libelle(),
                'label' => 'Type de technicien',
                // Les erreurs de catégorie sont affichées sous ce champ.
                'error_bubbling' => false,
            ])
            ->add('specialite', TextType::class, [
                'label' => 'Spécialité',
                'required' => false,
                'attr' => ['placeholder' => 'Ex. Freins et chaîne', 'maxlength' => 80],
                'help' => 'Obligatoire pour un technicien spécialiste.',
            ])
            ->add('identifiant', TextType::class, [
                'label' => 'Identifiant',
                'empty_data' => '',
                'attr' => ['placeholder' => 'TEC-01', 'maxlength' => 30],
            ]);

        if (!$options['modification']) {
            $builder->add('motDePasse', PasswordType::class, [
                'mapped' => false,
                'label' => 'Mot de passe initial',
                'attr' => ['autocomplete' => 'new-password'],
                'help' => 'Au moins 8 caractères. Le technicien pourra le changer dans « Mon profil ».',
                'constraints' => [
                    new Assert\NotBlank(message: 'Le mot de passe initial est obligatoire.'),
                    new Assert\Length(min: 8, max: 4096, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.'),
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Technicien::class,
            'empty_data' => fn () => new Technicien(),
            'modification' => false,
            // Affiche « utilisateur.xxx » sous le bon champ.
            'error_mapping' => [
                'utilisateur.identite' => 'identite',
                'utilisateur.email' => 'email',
                'utilisateur.telephone' => 'telephone',
                'utilisateur.categorie' => 'categorie',
            ],
        ]);
        $resolver->setAllowedTypes('modification', 'bool');
    }
}
