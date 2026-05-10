<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\EmailVerifier;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class RegistrationController extends AbstractController
{
    private EmailVerifier $emailVerifier;

    public function __construct(EmailVerifier $emailVerifier)
    {
        $this->emailVerifier = $emailVerifier;
    }

    #[Route('/signup/select-role', name: 'app_signup_role_selection')]
    public function signupRoleSelection(): Response
    {
        // If user is already logged in, redirect to dashboard
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard_redirect');
        }
        
        return $this->render('registration/signup_role_selection.html.twig');
    }

    #[Route('/register/student', name: 'register_student')]
    public function registerStudent(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
        // If user is already logged in, redirect to dashboard
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard_redirect');
        }
        
        return $this->registerRole($request, $userPasswordHasher, $entityManager, 'student', 'registration/register_student.html.twig', $userRepository);
    }

    #[Route('/register/establishment', name: 'register_establishment')]
    public function registerEstablishment(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
        // If user is already logged in, redirect to dashboard
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard_redirect');
        }
        
        $establishment = new \App\Entity\Establishment();
        $form = $this->createForm(\App\Form\EstablishmentRegistrationType::class, $establishment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Check if email already exists
            $email = $form->get('email')->getData();
            $existingUser = $userRepository->findOneBy(['email' => $email]);
            
            if ($existingUser) {
                $this->addFlash('error', 'This email address is already registered. Please use a different email or login if you already have an account.');
                return $this->render('registration/register_establishment.html.twig', [
                    'form' => $form->createView(),
                ]);
            }
            
            try {
                // 1. Create User
                $user = new User();
                $user->setEmail($email);
                $user->setName($form->get('name')->getData()); // Use establishment name as user name initially
                $user->setRoleEnum(\App\Enum\UserRole::ESTABLISHMENT);
                $user->setPassword(
                    $userPasswordHasher->hashPassword(
                        $user,
                        $form->get('plainPassword')->getData()
                    )
                );
                $user->setVerificationToken(bin2hex(random_bytes(32)));
                $user->setIsVerified(false);
                
                // 2. Link User to Establishment
                $establishment->getEmail() ?? $establishment->setEmail($form->get('email')->getData());
                $establishment->addUser($user);
                
                // 3. Persist
                $entityManager->persist($establishment);
                $entityManager->persist($user);

                // 4. Audit
                $audit = new \App\Entity\AuditLog();
                $audit->setAction('ESTABLISHMENT_REGISTERED');
                $audit->setUser($user);
                $audit->setDetails(['name' => $establishment->getName(), 'email' => $establishment->getEmail()]);
                $audit->setIpAddress($request->getClientIp());
                $entityManager->persist($audit);

                $entityManager->flush();

                // 5. Send Email
                $this->emailVerifier->sendEmailConfirmation(
                    'app_verify_email',
                    $user,
                    (new TemplatedEmail())
                        ->from(new Address('no-reply@smart-pfe.com', 'Smart PFE Mail Bot'))
                        ->to($user->getEmail())
                        ->subject('Please Confirm your Email')
                        ->htmlTemplate('registration/confirmation_email.html.twig')
                );

                return $this->render('registration/check_email.html.twig');
            } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
                // Handle duplicate email error
                $this->addFlash('error', 'This email address is already registered. Please use a different email or try logging in.');
            } catch (\Exception $e) {
                // Handle any other errors
                $this->addFlash('error', 'An error occurred during registration. Please try again.');
                // Log the error for debugging
                error_log('Registration error: ' . $e->getMessage());
            }
        }
        
        // Log form errors if submitted but not valid
        if ($form->isSubmitted() && !$form->isValid()) {
            foreach ($form->getErrors(true) as $error) {
                $this->addFlash('error', $error->getMessage());
            }
        }

        return $this->render('registration/register_establishment.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/register/supervisor', name: 'register_supervisor')]
    public function registerSupervisor(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, UserRepository $userRepository): Response
    {
        // If user is already logged in, redirect to dashboard
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard_redirect');
        }
        
        return $this->registerRole($request, $userPasswordHasher, $entityManager, 'supervisor', 'registration/register_supervisor.html.twig', $userRepository);
    }

    private function registerRole(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, string $role, string $template, UserRepository $userRepository): Response
    {
        $user = new User();
        $user->setRoleEnum(\App\Enum\UserRole::tryFrom($role) ?? \App\Enum\UserRole::STUDENT); // Fallback or handle error
        
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Check if email already exists
            $existingUser = $userRepository->findOneBy(['email' => $user->getEmail()]);
            
            if ($existingUser) {
                $this->addFlash('error', 'This email address is already registered. Please use a different email or login if you already have an account.');
                return $this->render($template, [
                    'form' => $form->createView(),
                ]);
            }
            
            // encode the plain password
            $user->setPassword(
                $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            // Generate verification token
            $user->setVerificationToken(bin2hex(random_bytes(32)));
            $user->setIsVerified(false);
            // Role is already set above

            $entityManager->persist($user);

            // Audit Log
            $audit = new \App\Entity\AuditLog();
            $audit->setAction('USER_REGISTERED');
            $audit->setUser($user);
            $audit->setDetails(['email' => $user->getEmail(), 'role' => $user->getRoleEnum()->value]);
            $audit->setIpAddress($request->getClientIp());
            $entityManager->persist($audit);

            $entityManager->flush();

            // generate a signed url and email it to the user
            $this->emailVerifier->sendEmailConfirmation(
                'app_verify_email',
                $user,
                (new TemplatedEmail())
                    ->from(new Address('no-reply@smart-pfe.com', 'Smart PFE Mail Bot'))
                    ->to($user->getEmail())
                    ->subject('Please Confirm your Email')
                    ->htmlTemplate('registration/confirmation_email.html.twig')
            );

            return $this->render('registration/check_email.html.twig');
        }

        return $this->render($template, [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $token = $request->query->get('token');
        if (!$token) {
            $this->addFlash('verify_email_error', 'No token provided.');
            return $this->redirectToRoute('app_signup_role_selection');
        }

        $user = $userRepository->findOneBy(['verificationToken' => $token]);
        if (!$user) {
            $this->addFlash('verify_email_error', 'Invalid token.');
            return $this->redirectToRoute('app_signup_role_selection');
        }

        try {
            // Mark user as verified
            $user->setIsVerified(true);
            $user->setEmailVerifiedAt(new \DateTime());
            $user->setVerificationToken(null); // Clear the token
            $entityManager->flush();
            
            $this->addFlash('success', 'Your email address has been verified. You can now log in.');

            return $this->redirectToRoute('app_login');
        } catch (\Exception $exception) {
            $this->addFlash('verify_email_error', $exception->getMessage());
            return $this->redirectToRoute('app_signup_role_selection');
        }
    }
}
