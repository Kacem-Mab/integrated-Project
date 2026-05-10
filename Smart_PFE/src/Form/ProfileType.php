<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('profilePictureFile', FileType::class, [
                'label' => 'Profile Photo',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                        'mimeTypesMessage' => 'Please upload a valid image (JPEG, PNG, GIF or WebP).',
                        'maxSizeMessage' => 'The image must be smaller than 5 MB.',
                    ])
                ],
                'attr' => ['accept' => 'image/jpeg,image/png,image/gif,image/webp'],
            ])
            ->add('name', TextType::class, [
                'label' => 'Full Name',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Your full name']
            ])
            ->add('phone', TextType::class, [
                'label' => 'Phone Number',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'Project contact number']
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'About Me',
                'required' => false,
                'attr' => ['class' => 'form-control', 'rows' => 5, 'placeholder' => 'Tell us about your background and interests...']
            ])
            ->add('skills', TextType::class, [
                'label' => 'Skills (Comma separated)',
                'required' => false,
                'help' => 'e.g. PHP, Symfony, JavaScript, React',
                'attr' => ['class' => 'form-control', 'placeholder' => 'PHP, JavaScript, Docker']
            ])
            ->add('experiences', TextareaType::class, [
                'label' => 'Experiences (JSON format)',
                'required' => false,
                'help' => 'Format: [{"title":"Job Title","company":"Company Name","duration":"Duration","description":"Description"}]',
                'attr' => ['class' => 'form-control', 'rows' => 4, 'placeholder' => 'Enter your work experiences in JSON format']
            ])
            ->add('formations', TextareaType::class, [
                'label' => 'Education (JSON format)',
                'required' => false,
                'help' => 'Format: [{"degree":"Degree Name","institution":"Institution Name","year":"Year","description":"Description"}]',
                'attr' => ['class' => 'form-control', 'rows' => 4, 'placeholder' => 'Enter your education in JSON format']
            ])
            ->add('competences', TextType::class, [
                'label' => 'Competencies (Comma separated)',
                'required' => false,
                'help' => 'e.g. Team Leadership, Project Management, Agile',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Team Leadership, Communication, Problem Solving']
            ])
        ;

        // Transform skills array to string and back
        $builder->get('skills')
            ->addModelTransformer(new CallbackTransformer(
                function ($skillsAsArray): string {
                    // transform the array to a string
                    return implode(', ', $skillsAsArray ?? []);
                },
                function ($skillsAsString): array {
                    // transform the string back to an array
                    if (empty($skillsAsString)) {
                        return [];
                    }
                    return array_map('trim', explode(',', $skillsAsString));
                }
            ))
        ;

        // Transform experiences array to JSON string and back
        $builder->get('experiences')
            ->addModelTransformer(new CallbackTransformer(
                function ($experiencesAsArray): string {
                    // transform the array to a JSON string
                    return $experiencesAsArray ? json_encode($experiencesAsArray, JSON_PRETTY_PRINT) : '';
                },
                function ($experiencesAsString): ?array {
                    // transform the JSON string back to an array
                    if (empty($experiencesAsString)) {
                        return null;
                    }
                    $decoded = json_decode($experiencesAsString, true);
                    return is_array($decoded) ? $decoded : null;
                }
            ))
        ;

        // Transform formations array to JSON string and back
        $builder->get('formations')
            ->addModelTransformer(new CallbackTransformer(
                function ($formationsAsArray): string {
                    // transform the array to a JSON string
                    return $formationsAsArray ? json_encode($formationsAsArray, JSON_PRETTY_PRINT) : '';
                },
                function ($formationsAsString): ?array {
                    // transform the JSON string back to an array
                    if (empty($formationsAsString)) {
                        return null;
                    }
                    $decoded = json_decode($formationsAsString, true);
                    return is_array($decoded) ? $decoded : null;
                }
            ))
        ;

        // Transform competences array to string and back
        $builder->get('competences')
            ->addModelTransformer(new CallbackTransformer(
                function ($competencesAsArray): string {
                    // transform the array to a string
                    return implode(', ', $competencesAsArray ?? []);
                },
                function ($competencesAsString): array {
                    // transform the string back to an array
                    if (empty($competencesAsString)) {
                        return [];
                    }
                    return array_map('trim', explode(',', $competencesAsString));
                }
            ))
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
