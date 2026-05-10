<?php

namespace App\Form;

use App\Entity\Establishment;
use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', TextType::class, [
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please enter your email address',
                    ]),
                    new \Symfony\Component\Validator\Constraints\Email([
                        'message' => 'Please enter a valid email address',
                    ]),
                ],
            ])
            ->add('name', TextType::class, [
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please enter your full name',
                    ]),
                    new Regex([
                        'pattern' => '/^[a-zA-Z\s]+$/',
                        'message' => 'Full name must contain only letters and spaces',
                    ]),
                    new Callback(function ($value, ExecutionContextInterface $context) {
                        $letters = preg_replace('/[^a-zA-Z]/', '', $value);
                        if (strlen($letters) < 5) {
                            $context->buildViolation('Full name must contain at least 5 letters')
                                ->addViolation();
                        }
                    }),
                ],
            ])
            ->add('phone', TextType::class, [
                'required' => false,
                'attr' => ['placeholder' => '+216 XX XXX XXX'],
                'constraints' => [
                    new Callback(function ($value, ExecutionContextInterface $context) {
                        if (empty($value)) {
                            return; // Phone is optional
                        }
                        
                        // Remove all spaces and dashes for validation
                        $cleaned = preg_replace('/[\s\-]/', '', $value);
                        
                        // Check if it starts with +216
                        if (!str_starts_with($cleaned, '+216')) {
                            $context->buildViolation('Phone number must start with +216')
                                ->addViolation();
                            return;
                        }
                        
                        // Get digits after +216
                        $digits = substr($cleaned, 4);
                        
                        // Allow 8 digits (mobile) or 7 digits (landline)
                        if (!preg_match('/^\d{7,8}$/', $digits)) {
                            $context->buildViolation('Phone number must have 7 or 8 digits after +216 (e.g., +216 12345678 or +216 71234567)')
                                ->addViolation();
                        }
                    }),
                ],
            ])
            ->add('establishment', EntityType::class, [
                'class' => Establishment::class,
                'choice_label' => 'name',
                'placeholder' => 'Select your establishment',
                'required' => true,
                'constraints' => [
                    new NotBlank([
                        'message' => 'Please select your establishment',
                    ]),
                ],
            ])
            ->add('agreeTerms', CheckboxType::class, [
                'mapped' => false,
                'constraints' => [
                    new IsTrue([
                        'message' => 'You must agree to our terms.',
                    ]),
                ],
            ])
            ->add('plainPassword', \Symfony\Component\Form\Extension\Core\Type\RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'attr' => ['autocomplete' => 'new-password'],
                'first_options' => [
                    'constraints' => [
                        new NotBlank([
                            'message' => 'Please enter a password',
                        ]),
                        new Length([
                            'min' => 8,
                            'minMessage' => 'Your password should be at least {{ limit }} characters',
                            'max' => 4096,
                        ]),
                        new Regex([
                            'pattern' => '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/',
                            'message' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
                        ]),
                    ],
                ],
                'second_options' => [
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'invalid_message' => 'The password fields must match.',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'constraints' => [
                new UniqueEntity([
                    'fields' => 'email',
                    'message' => 'This email is already registered. Please use another email or login.',
                ]),
            ],
        ]);
    }
}
