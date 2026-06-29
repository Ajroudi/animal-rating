<?php

namespace App\Form;

use App\Entity\Vote;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class VoteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Your name',
                'attr' => [
                    'placeholder' => 'e.g. Akrem',
                    'autocomplete' => 'name',
                ],
            ])
            ->add('animal', TextType::class, [
                'label' => 'Animal',
                'attr' => [
                    'placeholder' => 'e.g. Cat',
                ],
            ])
            ->add('score', IntegerType::class, [
                'label' => 'Score',
                'help' => 'How much you like it, from 0 to 100.',
                'attr' => [
                    'min' => 0,
                    'max' => 100,
                    'placeholder' => '0–100',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Vote::class,
        ]);
    }
}
