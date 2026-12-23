<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\MeubleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(MeubleRepository $meubles, CategoryRepository $categories): Response
    {
        return $this->render('home/index.html.twig', [
            'stats' => $meubles->stats(),
            'nbCategories' => $categories->count([]),
            'derniers' => $meubles->search(null, null, 'recent', 1)['items'],
        ]);
    }
}
