<?php

namespace App\Command;

use App\Repository\RecipeRepository;
use App\Service\ImageDownloader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:download-missing-images',
    description: 'Downloads remote recipe images that do not have a local copy yet.',
)]
final class DownloadMissingImagesCommand extends Command
{
    public function __construct(
        private RecipeRepository $recipeRepository,
        private ImageDownloader $imageDownloader,
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $downloaded = 0;
        $failed = 0;

        foreach ($this->recipeRepository->findAll() as $recipe) {
            foreach ($recipe->getImages() as $image) {
                if ($image->getLocalFileName() || !$image->getUrl()) {
                    continue;
                }

                try {
                    $this->imageDownloader->download($image);
                    ++$downloaded;
                } catch (\Throwable $exception) {
                    ++$failed;
                    $io->warning(sprintf(
                        'Image %s (%s): %s',
                        $image->getId() ?? 'new',
                        $image->getUrl(),
                        $exception->getMessage()
                    ));
                }
            }
        }

        $this->entityManager->flush();

        $io->success(sprintf('Downloaded %d image(s), %d failed.', $downloaded, $failed));

        return Command::SUCCESS;
    }
}
