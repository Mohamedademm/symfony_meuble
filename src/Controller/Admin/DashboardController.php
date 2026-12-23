<?php

namespace App\Controller\Admin;

use App\Repository\CategoryRepository;
use App\Repository\MeubleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard', methods: ['GET'])]
    public function index(MeubleRepository $meubles, CategoryRepository $categories): Response
    {
        $rows = $categories->findAllWithCount();

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $meubles->stats(),
            'nbCategories' => count($rows),
            'parCategorie' => $rows,
            'max' => max(1, ...array_map(fn ($r) => (int) $r['total'], $rows ?: [['total' => 1]])),
            'derniers' => $meubles->search(null, null, 'recent', 1)['items'],
        ]);
    }
}
