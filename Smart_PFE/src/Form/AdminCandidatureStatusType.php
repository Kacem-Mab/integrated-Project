<?php

namespace App\Form;

use App\Entity\Candidature;
use App\Enum\CandidatureStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminCandidatureStatusType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'label' => 'Forcer le statut (exceptionnel)',
                'choices' => [
                    'Pending' => CandidatureStatus::PENDING,
                    'Accepted' => CandidatureStatus::ACCEPTED,
                    'Rejected' => CandidatureStatus::REJECTED,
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
