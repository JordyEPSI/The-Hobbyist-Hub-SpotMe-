<?php

namespace App\Form;

use App\Entity\Noter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class NoteType extends AbstractType
{
    // Choix de la note de 1 à 5
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('note', ChoiceType::class, [
            'label' => 'Ta note',
            'expanded' => true,
            'choices' => ['1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5],
        ]);
    }

    // Lie le formulaire à l'entité Noter
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Noter::class,
        ]);
    }
}
