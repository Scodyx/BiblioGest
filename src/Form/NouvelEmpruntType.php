<?php

namespace App\Form;

use App\Entity\Adherent;
use App\Entity\Livre;
use App\Repository\AdherentRepository;
use App\Repository\LivreRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class NouvelEmpruntType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('livre', EntityType::class, [
                'class' => Livre::class,
                'choice_label' => static fn (Livre $livre): string => $livre->getTitre().' — '.$livre->getAuteur(),
                'query_builder' => static fn (LivreRepository $repository) => $repository->createDisponiblesPourEmpruntQueryBuilder(),
                'placeholder' => 'Choisir un livre disponible',
            ])
            ->add('adherent', EntityType::class, [
                'class' => Adherent::class,
                'choice_label' => static fn (Adherent $adherent): string => sprintf(
                    '%s — %s %s',
                    $adherent->getNumeroAdherent(),
                    $adherent->getNom(),
                    $adherent->getPrenom(),
                ),
                'query_builder' => static fn (AdherentRepository $repository) => $repository->createTriesPourEmpruntQueryBuilder(),
                'placeholder' => 'Choisir un adhérent',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
