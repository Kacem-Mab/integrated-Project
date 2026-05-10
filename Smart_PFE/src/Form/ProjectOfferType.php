<?php

namespace App\Form;

use App\Entity\ProjectOffer;
use App\Enum\ProjectOfferStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class ProjectOfferType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
                'attr' => ['placeholder' => 'Offer title'],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter a title']),
                    new Length([
                        'min' => 5,
                        'max' => 255,
                        'minMessage' => 'The title should be at least {{ limit }} characters long.',
                        'maxMessage' => 'The title cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => true,
                'attr' => ['rows' => 4],
                'constraints' => [
                    new NotBlank(['message' => 'Please provide a description']),
                    new Length([
                        'min' => 50,
                        'max' => 5000,
                        'minMessage' => 'The description must be at least {{ limit }} characters.',
                        'maxMessage' => 'The description cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('objectives', TextareaType::class, [
                'label' => 'Objectives',
                'required' => true,
                'attr' => ['rows' => 3],
                'constraints' => [
                    new NotBlank(['message' => 'Please describe the objectives']),
                    new Length([
                        'min' => 30,
                        'max' => 5000,
                        'minMessage' => 'The objectives must be at least {{ limit }} characters.',
                        'maxMessage' => 'The objectives cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('requiredSkills', TextareaType::class, [
                'label' => 'Required skills',
                'required' => true,
                'attr' => ['rows' => 3],
                'constraints' => [
                    new NotBlank(['message' => 'Please describe the required skills.']),
                    new Length([
                        'max' => 5000,
                        'maxMessage' => 'The required skills text cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('maxCandidates', IntegerType::class, [
                'label' => 'Max candidates',
                'data' => 10,
                'constraints' => [
                    new Range([
                        'min' => 1,
                        'max' => 10,
                        'notInRangeMessage' => 'The number of candidates must be between {{ min }} and {{ max }}.',
                    ]),
                ],
            ])
            ->add('deadline', DateType::class, [
                'label' => 'Deadline',
                'widget' => 'single_text',
                'required' => false,
                'constraints' => [
                    new GreaterThanOrEqual([
                        'value' => 'today',
                        'message' => 'The deadline cannot be in the past.',
                    ]),
                ],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Status',
                'choices' => [
                    'Draft' => ProjectOfferStatus::DRAFT,
                    'Open' => ProjectOfferStatus::OPEN,
                    'Closed' => ProjectOfferStatus::CLOSED,
                    'Assigned' => ProjectOfferStatus::ASSIGNED,
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProjectOffer::class,
        ]);
    }
}
