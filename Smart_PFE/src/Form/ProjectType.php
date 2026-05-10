<?php

namespace App\Form;

use App\Entity\Project;
use App\Entity\User;
use App\Entity\Establishment;
use App\Enum\ProjectType as ProjectTypeEnum;
use App\Enum\ProjectStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ProjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Project Title',
                'required' => true,
                'empty_data' => '',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter project title'
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'empty_data' => '',
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 5,
                    'placeholder' => 'Describe your project (optional)...'
                ]
            ])
            ->add('projectType', EnumType::class, [
                'class' => ProjectTypeEnum::class,
                'label' => 'Project Type',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choose a type',
                'required' => true,
                'empty_data' => null
            ])
            ->add('status', EnumType::class, [
                'class' => ProjectStatus::class,
                'label' => 'Status',
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choose a status',
                'required' => false,
                'empty_data' => null,
                'help' => 'Leave empty to use default status (Created)'
            ])
            ->add('supervisor', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'name',
                'label' => 'Supervisor',
                'required' => false,
                'attr' => ['class' => 'form-control'],
                'placeholder' => 'Choose a supervisor (optional)',
                'query_builder' => function (\App\Repository\UserRepository $repository) {
                    return $repository->createQueryBuilder('u')
                        ->where('u.role = :role')
                        ->setParameter('role', \App\Enum\UserRole::SUPERVISOR)
                        ->orderBy('u.name', 'ASC');
                },
            ]);
            
            // Note: establishment field is removed from the form
            // It is automatically set from the user's establishment in the controller
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Project::class,
        ]);
    }
}