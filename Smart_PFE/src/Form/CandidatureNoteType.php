<?php

namespace App\Form;

use App\Entity\CandidatureNote;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class CandidatureNoteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('content', TextareaType::class, [
                'label' => 'Note / Comment',
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Add your notes or comments about this candidature...',
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please enter a note or comment',
                    ]),
                    new Length([
                        'min' => 10,
                        'max' => 2000,
                        'minMessage' => 'Your note must be at least {{ limit }} characters long',
                        'maxMessage' => 'Your note cannot be longer than {{ limit }} characters',
                    ]),
                ],
            ])
            ->add('rating', ChoiceType::class, [
                'label' => 'Rating (Optional)',
                'choices' => [
                    'No rating' => null,
                    '⭐ 1 - Poor' => 1,
                    '⭐⭐ 2 - Fair' => 2,
                    '⭐⭐⭐ 3 - Good' => 3,
                    '⭐⭐⭐⭐ 4 - Very Good' => 4,
                    '⭐⭐⭐⭐⭐ 5 - Excellent' => 5,
                ],
                'required' => false,
                'placeholder' => 'Select a rating',
                'attr' => [
                    'class' => 'form-control',
                ],
                'constraints' => [
                    new Range([
                        'min' => 1,
                        'max' => 5,
                        'notInRangeMessage' => 'Rating must be between {{ min }} and {{ max }}',
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CandidatureNote::class,
        ]);
    }
}
