<?php

namespace App\Form;

use App\Entity\Candidature;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Url;

class CandidatureType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('motivationLetter', TextareaType::class, [
                'label' => 'Motivation letter',
                'attr' => ['rows' => 6],
                'constraints' => [
                    new NotBlank(['message' => 'Please write a motivation letter']),
                    new Length([
                        'min' => 50,
                        'max' => 2000,
                        'minMessage' => 'Your motivation letter should be at least {{ limit }} characters long.',
                        'maxMessage' => 'Your motivation letter cannot be longer than {{ limit }} characters.',
                    ]),
                ],
            ])
            ->add('cvFile', FileType::class, [
                'label' => 'CV (PDF)',
                'mapped' => false,
                'required' => true,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => ['application/pdf'],
                        'mimeTypesMessage' => 'Please upload a valid PDF file.',
                    ]),
                ],
            ])
            ->add('portfolioUrl', UrlType::class, [
                'label' => 'Portfolio / LinkedIn / GitHub URL (optional)',
                'required' => false,
                'constraints' => [
                    new Url(['message' => 'Please enter a valid URL.']),
                    new Length([
                        'max' => 255,
                        'maxMessage' => 'The URL cannot be longer than {{ limit }} characters.',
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
