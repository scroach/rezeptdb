<?php

namespace App\Repository;

use App\Entity\Recipe;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Recipe|null find($id, $lockMode = null, $lockVersion = null)
 * @method Recipe|null findOneBy(array $criteria, array $orderBy = null)
 * @method Recipe[]    findAll()
 * @method Recipe[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RecipeRepository extends ServiceEntityRepository {
	public function __construct(ManagerRegistry $registry) {
		parent::__construct($registry, Recipe::class);
	}

	public function search(User $user, string $searchString) {

		$matchFulltext = "MATCH_AGAINST(r.label, r.description, r.originUrl, :search) + MATCH_AGAINST(t.label, :search) + MATCH_AGAINST(i.label, :search)";
		$qb = $this->createQueryBuilder('r');
		$query = $qb
			->select("MAX($matchFulltext) AS recipeScore, r as recipe")
			->join('r.ingredientGroups', 'ig')
			->join('ig.ingredients', 'i')
			->join('r.tags', 't')
			->where("$matchFulltext> 0")
			->andWhere('r.user = :user')->setParameter('user', $user)
			->groupBy('r.id')
			->orderBy('recipeScore', 'DESC')
			->setParameter('search', $searchString)
			->getQuery();

		$result = $query->getResult();
		$alreadyFoundIds = [];

		$recipes = [];
		if (count($result)) {
			$maxScore = (float) $result[0]['recipeScore'];
			foreach ($result as $resultObj) {
				$resultObj['recipe']->setSearchRating($maxScore > 0 ? $resultObj['recipeScore'] / $maxScore : 0);
				$alreadyFoundIds[] = $resultObj['recipe']->getId();
				$recipes[] = $resultObj['recipe'];
			}
		}

		$additionalQuery = $this->createQueryBuilder('r')
			->where('(r.description LIKE :search OR r.label LIKE :search)')
			->andWhere('r.user = :user')
			->setParameter('user', $user)
			->setParameter('search', "%$searchString%");
		if (count($alreadyFoundIds)) {
			$additionalQuery->andWhere('r.id NOT IN (:ids)')
				->setParameter('ids', $alreadyFoundIds);
		}

		$additional = $additionalQuery->getQuery()->getResult();

		/** @var Recipe $recipe */
		foreach ($additional as $recipe) {
			$recipe->setSearchRating(0.01);
			$recipes[] = $recipe;
		}

		return $recipes;
	}

	public function fetchForIndex(User $user, $excludeIds = [], ?int $maxResults = 20) {
		$query = $this->createQueryBuilder('r')->select('r, groups, ingredients')
			->leftJoin('r.ingredientGroups', 'groups')
			->leftJoin('groups.ingredients', 'ingredients')
			->andWhere('r.user = :user')
			->setParameter('user', $user)
			->orderBy('r.modified', 'DESC');

		if($maxResults) {
			$query->setMaxResults($maxResults);
		}

		if ($excludeIds) {
			$query->andWhere('r.id NOT IN (:excludedIds)')->setParameter('excludedIds', $excludeIds);
		}

		// use Paginator for joined results - normal joined query with max results wouldn't produce the expected result
		$recipes = iterator_to_array(new Paginator($query, $fetchJoin = true));
		$recipeIds = [];
		foreach ($recipes as $recipe) {
			$recipeIds[] = $recipe->getId();
		}

		$this->preloadAssociation($recipeIds, 'images');
		$this->preloadAssociation($recipeIds, 'tags');

		return $recipes;
	}

	/**
	 * @param int $amount
	 * @return Recipe[]
	 */
	public function findRandomRecipes(User $user, int $amount = 4) {
		return $this->createQueryBuilder('r')
			->andWhere('r.user = :user')->setParameter('user', $user)
			->orderBy('RAND()')
			->setMaxResults($amount)
			->getQuery()->getResult();
	}

	/**
	 * Applying the multi step hydration explained here: https://ocramius.github.io/blog/doctrine-orm-optimization-hydration/
	 * @param $recipeIds
	 * @param $association
	 */
	private function preloadAssociation($recipeIds, $association): void {
		$this->createQueryBuilder('r')->select("PARTIAL r.{id}, $association")
			->leftJoin("r.$association", $association)->where('r.id IN (:recipeIds)')->setParameter('recipeIds', $recipeIds)
			->getQuery()->getResult();
	}

}
