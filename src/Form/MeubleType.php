<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Meuble;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Url;

class MeubleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomM', TextType::class, ['label' => 'Nom du meuble', 'attr' => ['maxlength' => 150]])
            ->add('prix', NumberType::class, [
                'label' => 'Prix (DT)',
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => 0, 'step' => '0.01'],
            ])
            ->add('sinceAt', DateType::class, ['label' => 'En vente depuis', 'widget' => 'single_text'])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'nomCategory',
                'label' => 'Catégorie',
                'placeholder' => '— Choisir —',
                'query_builder' => fn ($r) => $r->createQueryBuilder('c')->orderBy('c.nomCategory', 'ASC'),
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 4],
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Image (upload)',
                'mapped' => false,
                'required' => false,
                'help' => 'JPEG, PNG ou WebP, 2 Mo maximum.',
                'constraints' => [new File(
                    maxSize: '2M',
                    mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                    mimeTypesMessage: 'Format accepté : JPEG, PNG ou WebP.',
                    maxSizeMessage: 'Fichier trop volumineux (2 Mo maximum).',
                )],
            ])
            ->add('imageUrl', UrlType::class, [
                'label' => 'ou lien vers une image (CDN)',
                'mapped' => false,
                'required' => false,
                'default_protocol' => null,
                'constraints' => [new Url(protocols: ['http', 'https'], requireTld: true, message: 'Lien invalide (http ou https).')],
                'attr' => ['placeholder' => 'https://…'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Meuble::class]);
    }
}
