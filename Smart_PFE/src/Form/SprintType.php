<?php

namespace App\Form;

use App\Entity\Sprint;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class SprintType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Sprint Name',
                'attr' => [
                    'placeholder' => 'e.g., Sprint 1: Core Features',
                    'maxlength' => 100,
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Sprint name is required']),
                    new Assert\Length([
                        'min' => 3,
                        'max' => 100,
                        'minMessage' => 'Sprint name must be at least {{ limit }} characters long',
                        'maxMessage' => 'Sprint name cannot be longer than {{ limit }} characters',
                    ]),
                ],
            ])
            ->add('goal', TextareaType::class, [
                'label' => 'Sprint Goal',
                'required' => false,
                'attr' => [
                    'placeholder' => 'What do you want to achieve in this sprint?',
                    'rows' => 3,
                    'maxlength' => 500,
                ],
                'constraints' => [
                    new Assert\Length([
                        'max' => 500,
                        'maxMessage' => 'Sprint goal cannot be longer than {{ limit }} characters',
                    ]),
                ],
            ])
            ->add('startDate', DateType::class, [
                'label' => 'Start Date',
                'widget' => 'single_text',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Start date is required']),
                    new Assert\Type([
                        'type' => \DateTimeInterface::class,
                        'message' => 'Invalid date format',
                    ]),
                ],
            ])
            ->add('endDate', DateType::class, [
                'label' => 'End Date',
                'widget' => 'single_text',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'End date is required']),
                    new Assert\Type([
                        'type' => \DateTimeInterface::class,
                        'message' => 'Invalid date format',
                    ]),
                    new Assert\GreaterThan([
                        'propertyPath' => 'parent.all[startDate].data',
                        'message' => 'End date must be after start date',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Sprint::class,
        ]);
    }
}
