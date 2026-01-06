<?php

namespace App\Command;

use App\Entity\Agent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Crée un utilisateur administrateur',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Demander les informations
        $name = $io->ask('Prénom de l\'admin', 'Admin');
        $surname = $io->ask('Nom de l\'admin', 'Tek Universe');
        $email = $io->ask('Email de l\'admin', 'admin@tekuniverse.com');
        $password = $io->askHidden('Mot de passe (minimum 8 caractères)');

        if (strlen($password) < 8) {
            $io->error('Le mot de passe doit faire au moins 8 caractères');
            return Command::FAILURE;
        }

        // Vérifier si l'email existe déjà
        $existingUser = $this->entityManager->getRepository(Agent::class)
            ->findOneBy(['email' => $email]);

        if ($existingUser) {
            $io->error('Un utilisateur avec cet email existe déjà !');
            return Command::FAILURE;
        }

        // Créer l'agent admin
        $admin = new Agent();
        $admin->setName($name);
        $admin->setSurname($surname);
        $admin->setEmail($email);
        $admin->setRole('admin'); // Role admin pour avoir ROLE_ADMIN
        $admin->setDateEmbauche(new \DateTime());

        // Hasher le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($admin, $password);
        $admin->setPassword($hashedPassword);

        // Sauvegarder en base
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success('Administrateur créé avec succès !');
        $io->table(
            ['Champ', 'Valeur'],
            [
                ['Prénom', $admin->getName()],
                ['Nom', $admin->getSurname()],
                ['Email', $admin->getEmail()],
                ['Role', $admin->getRole()],
                ['Roles Symfony', implode(', ', $admin->getRoles())],
            ]
        );

        $io->note('Vous pouvez maintenant vous connecter avec cet email et mot de passe sur /login');

        return Command::SUCCESS;
    }
}
