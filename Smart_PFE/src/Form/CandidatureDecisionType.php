<?php

namespace App\Form;

use App\Entity\Candidature;
use App\Enum\CandidatureStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class CandidatureDecisionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'label' => 'Decision',
                'choices' => [
                    'Pending' => CandidatureStatus::PENDING,
                    'Accept' => CandidatureStatus::ACCEPTED,
                    'Reject' => CandidatureStatus::REJECTED,
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please choose a decision.']),
                ],
            ])
            ->add('interviewDate', DateType::class, [
                'label' => 'Interview date (optional)',
                'required' => false,
                'widget' => 'single_text',
                'constraints' => [
                    new GreaterThanOrEqual([
                        'value' => 'today',
                        'message' => 'The interview date cannot be in the past.',
                    ]),
                ],
            ])
            ->add('feedback', TextareaType::class, [
                'label' => 'Feedback (optional)',
                'required' => false,
                'attr' => ['rows' => 3],
                'constraints' => [
                    new Length([
                        'max' => 2000,
                        'maxMessage' => 'Feedback cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Candidature::class,
        ]);
    }
}
