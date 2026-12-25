<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\MeubleRepository;
use Symfony\Component\HttpFoundation\Request;

/**
 * Lecture tolérante des paramètres de filtre : une valeur vide, non numérique ou sous forme de
 * tableau est ignorée au lieu de provoquer une erreur 400.
 */
trait MeubleFilterTrait
{
    /** @return array<string, mixed> */
    private function filterView(Request $request, MeubleRepository $repo, CategoryRepository $categories): array
    {
        $q = $this->scalarParam($request, 'q');
        $sort = $this->scalarParam($request, 'sort') ?: 'nom';
        $catId = $this->intParam($request, 'category');
        $category = $catId > 0 ? $categories->find($catId) : null;

        return [
            'result' => $repo->search($q, $category, $sort, $this->intParam($request, 'page', 1)),
            'categories' => $categories->findBy([], ['nomCategory' => 'ASC']),
            'q' => $q,
            'sort' => $sort,
            'selected' => $category,
        ];
    }

    private function scalarParam(Request $request, string $key): string
    {
        $value = $request->query->all()[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function intParam(Request $request, string $key, int $default = 0): int
    {
        $value = $this->scalarParam($request, $key);

        return preg_match('/^\d{1,9}$/', $value) === 1 ? (int) $value : $default;
    }
}
