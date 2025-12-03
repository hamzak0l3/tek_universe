<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/signup', name: 'app_signup', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $errors = [];
        $old = [];

        if ($request->isMethod('POST')) {
            $old = [
                'firstName' => trim((string) $request->request->get('firstName', '')),
                'lastName' => trim((string) $request->request->get('lastName', '')),
                'email' => trim((string) $request->request->get('email', '')),
                'telephone' => trim((string) $request->request->get('telephone', '')),
                'address' => trim((string) $request->request->get('address', '')),
                'birthday' => (string) $request->request->get('birthday', ''),
                'sex' => (string) $request->request->get('sex', ''),
            ];

            $password = (string) $request->request->get('password', '');

            // Basic required-field checks
            if ($old['firstName'] === '') {
                $errors['firstName'] = 'Name is required.';
            }

            if ($old['lastName'] === '') {
                $errors['lastName'] = 'Surname is required.';
            }

            if ($old['email'] === '') {
                $errors['email'] = 'Email is required.';
            } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Email format is invalid.';
            }

            // Password strength: min 8 chars, upper, lower, digit, special
            if (!$this->isStrongPassword($password)) {
                $errors['password'] = 'Password is too weak. It must be at least 8 characters and include upper, lower, number and special character.';
            }

            // Telephone: exactly 8 digits
            if ($old['telephone'] === '' || !preg_match('/^\d{8}$/', $old['telephone'])) {
                $errors['telephone'] = 'Telephone must contain exactly 8 digits.';
            }

            // Age: must be >= 18
            if ($old['birthday'] === '') {
                $errors['birthday'] = 'Birthday is required.';
            } else {
                try {
                    $birthdayDate = new \DateTimeImmutable($old['birthday']);
                    $today = new \DateTimeImmutable();
                    $age = $today->diff($birthdayDate)->y;
                    if ($age < 18) {
                        $errors['birthday'] = 'You must be at least 18 years old.';
                    }
                } catch (\Exception) {
                    $errors['birthday'] = 'Invalid birthday format.';
                }
            }

            if (empty($errors)) {
                $user = new User();
                $user->setName($old['firstName']);
                $user->setSurname($old['lastName']);
                $user->setEmail($old['email']);
                $user->setPassword($password);
                $user->setTelephone($old['telephone'] ?: null);
                $user->setAddress($old['address'] ?: null);

                if (!empty($old['birthday'])) {
                    $user->setBirthday(new \DateTime($old['birthday']));
                }

                $user->setSex($old['sex'] ?: null);

                $entityManager->persist($user);
                $entityManager->flush();

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('home/index.html.twig', [
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    private function isStrongPassword(string $password): bool
    {
        if (strlen($password) < 8) {
            return false;
        }

        $hasUpper = preg_match('/[A-Z]/', $password);
        $hasLower = preg_match('/[a-z]/', $password);
        $hasDigit = preg_match('/\d/', $password);
        $hasSpecial = preg_match('/[^A-Za-z0-9]/', $password);

        return $hasUpper && $hasLower && $hasDigit && $hasSpecial;
    }
}

