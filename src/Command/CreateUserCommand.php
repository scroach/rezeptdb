<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-user',
    description: 'Creates a user account.',
)]
final class CreateUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('username', InputArgument::REQUIRED, 'Login username')
            ->addArgument('email', InputArgument::REQUIRED, 'Email address')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'Password (will be prompted when omitted)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $username = trim((string) $input->getArgument('username'));
        $email = trim((string) $input->getArgument('email'));

        if ($username === '' || $email === '') {
            $io->error('Username and email are required.');

            return Command::FAILURE;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $io->error('The email address is not valid.');

            return Command::FAILURE;
        }

        $repository = $this->entityManager->getRepository(User::class);
        if ($repository->findOneBy(['username' => $username]) !== null) {
            $io->error(sprintf('A user with the username "%s" already exists.', $username));

            return Command::FAILURE;
        }

        if ($repository->findOneBy(['email' => $email]) !== null) {
            $io->error(sprintf('A user with the email "%s" already exists.', $email));

            return Command::FAILURE;
        }

        $password = $input->getOption('password');
        if ($password === null) {
            $password = $io->askHidden('Password');
        }

        $password = (string) $password;
        if (strlen($password) < 8) {
            $io->error('The password must be at least 8 characters long.');

            return Command::FAILURE;
        }

        $user = new User();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf('User "%s" created.', $username));

        return Command::SUCCESS;
    }
}
