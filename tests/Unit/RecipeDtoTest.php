<?php

namespace App\Tests\Unit;

use App\DTO\RecipeDTO;
use App\Entity\Image;
use App\Entity\Recipe;
use PHPUnit\Framework\TestCase;

class RecipeDtoTest extends TestCase
{
    public function testLocalImagesAreExposedAsPublicUrls(): void
    {
        $recipe = $this->createRecipe();
        $image = new Image();
        $image->setUrl('https://example.com/remote.jpg');
        $image->setLocalFileName('local.jpg');
        $recipe->addImage($image);

        $dto = RecipeDTO::createFromRecipe($recipe);

        self::assertSame(['/uploads/recipe-images/local.jpg'], $dto->images);
    }

    public function testRemoteImagesAreUsedAsFallback(): void
    {
        $recipe = $this->createRecipe();
        $image = new Image();
        $image->setUrl('https://example.com/remote.jpg');
        $recipe->addImage($image);

        $dto = RecipeDTO::createFromRecipe($recipe);

        self::assertSame(['https://example.com/remote.jpg'], $dto->images);
    }

    private function createRecipe(): Recipe
    {
        $recipe = new Recipe();
        $recipe->setLabel('Test recipe');
        $recipe->setDescription('Test description');
        $recipe->setEffort(10);

        return $recipe;
    }
}
