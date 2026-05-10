<?php

namespace App\Form;

use App\Entity\Candidature;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class CandidatureEditType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('motivationLetter', TextareaType::class, [
                'label' => 'Cover Letter',
                'attr' => ['rows' => 6],
                'constraints' => [
                    new NotBlank(['message' => 'Please write a cover letter']),
                    new Length([
                        'min' => 50,
                        'max' => 2000,
                        'minMessage' => 'Your cover letter must be at least {{ limit }} characters.',
                        'maxMessage' => 'Your cover letter cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('cvFile', FileType::class, [
                'label' => 'New CV (PDF) - optional, leave empty to keep current',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => ['application/pdf'],
                        'mimeTypesMessage' => 'Please upload a valid PDF file.',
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
