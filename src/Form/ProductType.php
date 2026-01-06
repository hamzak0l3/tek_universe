<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Produit;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom du produit',
                'attr' => ['class' => 'form-control', 'maxlength' => 200]
            ])
            ->add('reference', TextType::class, [
                'label' => 'Référence',
                'attr' => ['class' => 'form-control', 'maxlength' => 100]
            ])
            ->add('marque', TextType::class, [
                'label' => 'Marque',
                'required' => false,
                'attr' => ['class' => 'form-control', 'maxlength' => 100]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['class' => 'form-control', 'rows' => 4]
            ])
            ->add('image', FileType::class, [
                'label' => 'Image du produit',
                'mapped' => false,
                'required' => false,
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader une image valide (JPEG, PNG, WEBP)',
                    ])
                ],
            ])
            ->add('prixHT', NumberType::class, [
                'label' => 'Prix HT (DT)',
                'attr' => ['class' => 'form-control', 'step' => '0.01', 'min' => '0']
            ])
            ->add('tva', NumberType::class, [
                'label' => 'TVA (%)',
                'attr' => ['class' => 'form-control', 'step' => '0.01', 'min' => '0']
            ])
            ->add('stock', IntegerType::class, [
                'label' => 'Stock',
                'attr' => ['class' => 'form-control', 'min' => '0']
            ])
            ->add('stockReserve', IntegerType::class, [
                'label' => 'Stock Réservé',
                'attr' => ['class' => 'form-control', 'min' => '0']
            ])
            ->add('etat', ChoiceType::class, [
                'label' => 'État',
                'choices' => [
                    'Disponible' => 'disponible',
                    'Rupture de stock' => 'rupture',
                    'Archivé' => 'archive'
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('categorie', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Sélectionnez une catégorie'
            ])
            ->add('isPromo', CheckboxType::class, [
                'label' => 'En promotion',
                'required' => false,
                'attr' => ['class' => 'form-check-input']
            ])
            ->add('promoPrice', NumberType::class, [
                'label' => 'Prix promo (DT)',
                'required' => false,
                'attr' => ['class' => 'form-control', 'step' => '0.01', 'min' => '0']
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
        ]);
    }
}
