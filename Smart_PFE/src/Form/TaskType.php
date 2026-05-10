<?php

namespace App\Form;

use App\Entity\Project;
use App\Entity\Sprint;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskPriority;
use App\Enum\SprintStatus;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class TaskType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $project = $options['project'] ?? null;

        $builder
            ->add('title', TextType::class, [
                'label' => 'Task Title',
                'attr' => [
                    'placeholder' => 'e.g., Implement user authentication',
                    'maxlength' => 150,
                ],
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Task title is required']),
                    new Assert\Length([
                        'min' => 5,
                        'max' => 150,
                        'minMessage' => 'Task title must be at least {{ limit }} characters long',
                        'maxMessage' => 'Task title cannot be longer than {{ limit }} characters',
                    ]),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Describe the task in detail...',
                    'rows' => 4,
                    'maxlength' => 1000,
                ],
                'constraints' => [
                    new Assert\Length([
                        'max' => 1000,
                        'maxMessage' => 'Description cannot be longer than {{ limit }} characters',
                    ]),
                ],
            ])
            ->add('storyPoints', IntegerType::class, [
                'label' => 'Story Points',
                'required' => false,
                'attr' => [
                    'placeholder' => 'e.g., 3',
                    'min' => 0,
                    'max' => 5,
                ],
                'constraints' => [
                    new Assert\Range([
                        'min' => 0,
                        'max' => 5,
                        'notInRangeMessage' => 'Story points must be between {{ min }} and {{ max }}',
                    ]),
                    new Assert\Type([
                        'type' => 'integer',
                        'message' => 'Story points must be a number',
                    ]),
                ],
            ])
            ->add('priority', EnumType::class, [
                'class' => TaskPriority::class,
                'label' => 'Priority',
                'placeholder' => 'Select priority',
                'choice_label' => fn($choice) => ucfirst($choice->value),
                'constraints' => [
                    new Assert\NotNull(['message' => 'Please select a priority']),
                ],
            ])
            ->add('assignedTo', EntityType::class, [
                'class' => User::class,
                'label' => 'Assign To',
                'required' => false,
                'placeholder' => 'Unassigned',
                'choice_label' => fn(User $user) => $user->getName(),
                'query_builder' => function (EntityRepository $er) use ($project) {
                    $qb = $er->createQueryBuilder('u')
                        ->where('u.role = :studentRole')
                        ->setParameter('studentRole', \App\Enum\UserRole::STUDENT);
                    
                    // If project exists, prioritize showing the project owner
                    if ($project && $project->getOwner()) {
                        $qb->orWhere('u = :owner')
                            ->setParameter('owner', $project->getOwner());
                    }
                    
                    return $qb->orderBy('u.name', 'ASC');
                },
            ])
            ->add('sprint', EntityType::class, [
                'class' => Sprint::class,
                'label' => 'Sprint',
                'required' => false,
                'placeholder' => 'Product Backlog (No Sprint)',
                'choice_label' => 'name',
                'query_builder' => function (EntityRepository $er) use ($project) {
                    $qb = $er->createQueryBuilder('s');
                    if ($project) {
                        $qb->where('s.project = :project')
                            ->andWhere('s.status = :status')
                            ->setParameter('project', $project)
                            ->setParameter('status', SprintStatus::PLANNED)
                            ->orderBy('s.sprintNumber', 'DESC');
                    }
                    return $qb;
                },
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Task::class,
            'project' => null,
        ]);
    }
}
