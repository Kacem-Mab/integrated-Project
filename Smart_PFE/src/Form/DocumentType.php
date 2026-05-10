<?php

namespace App\Form;

use App\Entity\Document;
use App\Entity\Project;
use App\Enum\DocumentCategory;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints as Assert;

class DocumentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('project', EntityType::class, [
                'class' => Project::class,
                'choices' => $options['projects'],
                'choice_label' => 'title',
                'label' => 'Project',
                'placeholder' => 'Select a project',
                'constraints' => [
                    new NotBlank(['message' => 'Please select a project']),
                ],
            ])
            ->add('file', FileType::class, [
                'label' => 'File',
                'mapped' => false,
                'required' => true,
                'constraints' => [
                    new NotBlank(['message' => 'Please select a file']),
                    new File([
                        'maxSize' => '10M',
                        'maxSizeMessage' => 'The file is too large ({{ size }} {{ suffix }}). Maximum allowed size is {{ limit }} {{ suffix }}.',
                        'mimeTypes' => [
                            'application/pdf',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.ms-powerpoint',
                            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            'application/zip',
                            'application/x-zip-compressed',
                            'image/jpeg',
                            'image/png',
                            'text/plain',
                        ],
                        'mimeTypesMessage' => 'Please upload a valid document (PDF, Word, PowerPoint, ZIP, Image, or Text file)',
                    ])
                ],
            ])
            ->add('category', EnumType::class, [
                'class' => DocumentCategory::class,
                'label' => 'Category',
                'placeholder' => 'Select a category',
                'constraints' => [
                    new NotBlank(['message' => 'Please select a category']),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'empty_data' => '',
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Optional description (letters, numbers and basic punctuation only)...',
                ],
                'constraints' => [
                    new Assert\Length([
                        'max' => 500,
                        'maxMessage' => 'Description cannot exceed {{ limit }} characters'
                    ]),
                    new Assert\Regex([
                        'pattern' => '/^[a-zA-Z0-9\s\.\,\;\:\!\?\-]*$/u',
                        'message' => 'Description can only contain letters, numbers, spaces and basic punctuation (. , ; : ! ? -)'
                    ])
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Document::class,
            'projects' => [],
        ]);
        
        $resolver->setAllowedTypes('projects', 'array');
    }
}
