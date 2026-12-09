<?php

namespace App\Form;

use App\Entity\Tracker;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

// Formulaire de suivi (statut + épisodes vus), affiché sur la fiche d'un anime.
// Les règles (statut existant, épisodes >= 0) sont dans l'entité Tracker.
/** @extends AbstractType<Tracker> */
class TrackerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'choices' => array_flip(Tracker::STATUSES), // ['Plan to watch' => 'plan_to_watch', ...]
                'expanded' => true, // boutons radio
                'label' => false,
            ])
            ->add('episodesWatched', IntegerType::class, [
                'label' => 'Episodes watched (if "Watching")',
                'required' => false,
                'empty_data' => '0',
                'attr' => ['min' => 0],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Tracker::class]);
    }
}
