<?php

namespace App\Controller;

use App\Entity\Meuble;
use App\Repository\MeubleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FavorisController extends AbstractController
{
    #[Route('/favoris', name: 'favoris_index', methods: ['GET'])]
    public function index(Request $request, MeubleRepository $repo): Response
    {
        $ids = $request->getSession()->get('favoris', []);
        $meubles = $ids ? $repo->findBy(['id' => $ids], ['nomM' => 'ASC']) : [];

        return $this->render('meuble/favoris.html.twig', ['meubles' => $meubles]);
    }

    #[Route('/favoris/{id<\d+>}/toggle', name: 'favoris_toggle', methods: ['POST'])]
    public function toggle(Request $request, Meuble $meuble): Response
    {
        if ($this->isCsrfTokenValid('favori', $request->request->getString('_token'))) {
            $session = $request->getSession();
            $ids = $session->get('favoris', []);
            if (in_array($meuble->getId(), $ids)) {
                $ids = array_values(array_diff($ids, [$meuble->getId()]));
            } else {
                $ids[] = $meuble->getId();
            }
            $session->set('favoris', $ids);
        }

        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('meuble_index'));
    }
}
