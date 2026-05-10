<?php

namespace App\Form;

use App\Entity\Comment;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CommentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Target Element (Polymorphic)
            ->add('commentableTypeValue', ChoiceType::class, [
                'label' => 'Element Type',
                'required' => true,
                'choices' => [
                    'Project' => 'project',
                    'Sprint' => 'sprint',
                    'Task' => 'task',
                ],
                'attr' => ['class' => 'form-control']
            ])
            ->add('commentableId', \Symfony\Component\Form\Extension\Core\Type\IntegerType::class, [
                'label' => 'Element ID',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'ID of the project/sprint/task'
                ]
            ])
            // Titre du commentaire
            ->add('subject', TextType::class, [
                'label' => 'Subject',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter comment subject...'
                ]
            ])
            
            // Contenu du commentaire
            ->add('content', TextareaType::class, [
                'label' => 'Comment',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 5,
                    'placeholder' => 'Write your comment...'
                ]
            ])
            
            // Type de feedback
            ->add('commentType', ChoiceType::class, [
                'label' => 'Comment Type',
                'required' => true,
                'choices' => [
                    '🔧 Correction' => 'correction',
                    '💡 Suggestion' => 'suggestion',
                    '✅ Validation' => 'validation',
                    '❓ Question' => 'question',
                ],
                'attr' => ['class' => 'form-control']
            ])
            
            // Concerne quoi
            ->add('target', ChoiceType::class, [
                'label' => 'Target',
                'required' => true,
                'choices' => [
                    '💻 Code' => 'code',
                    '🎨 Design' => 'design',
                    '🗄️ Database' => 'database',
                    '📝 Other' => 'other',
                ],
                'attr' => ['class' => 'form-control']
            ])
            
            // Niveau d'importance
            ->add('importance', ChoiceType::class, [
                'label' => 'Importance',
                'required' => true,
                'choices' => [
                    '🟢 Low' => 'low',
                    '🟡 Medium' => 'medium',
                    '🔴 Urgent' => 'urgent',
                ],
                'data' => 'medium', // Valeur par défaut
                'attr' => ['class' => 'form-control']
            ])
            
            // Référence (optionnel)
            ->add('reference', UrlType::class, [
                'label' => 'Reference (URL)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'https://example.com/reference'
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Comment::class,
        ]);
    }
}
