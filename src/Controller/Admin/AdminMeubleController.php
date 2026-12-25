<?php

namespace App\Controller\Admin;

use App\Controller\MeubleFilterTrait;
use App\Entity\Category;
use App\Entity\Meuble;
use App\Form\MeubleType;
use App\Repository\CategoryRepository;
use App\Repository\MeubleRepository;
use App\Service\ImageUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** CRUD complet des meubles (écrit à la main, sans make:crud). */
#[Route('/admin/meubles')]
#[IsGranted('ROLE_ADMIN')]
class AdminMeubleController extends AbstractController
{
    use MeubleFilterTrait;

    public function __construct(private readonly ImageUploader $uploader)
    {
    }

    #[Route('', name: 'admin_meuble_index', methods: ['GET'])]
    public function index(Request $request, MeubleRepository $repo, CategoryRepository $categories): Response
    {
        return $this->render('admin/meuble/index.html.twig', $this->filterView($request, $repo, $categories));
    }

    #[Route('/new', name: 'admin_meuble_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $meuble = (new Meuble())->setSinceAt(new \DateTime('today'));
        $catId = $this->intParam($request, 'category');
        if ($catId > 0 && ($cat = $em->getRepository(Category::class)->find($catId))) {
            $meuble->setCategory($cat);
        }

        $form = $this->createForm(MeubleType::class, $meuble);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploader->applyFromForm($form, $meuble);
            $em->persist($meuble);
            $em->flush();
            $this->addFlash('success', 'Meuble « ' . $meuble->getNomM() . ' » créé.');

            return $this->redirectToRoute('admin_meuble_index');
        }

        return $this->render('admin/meuble/form.html.twig', ['form' => $form, 'meuble' => $meuble, 'titre' => 'Nouveau meuble']);
    }

    #[Route('/{id<\d+>}/edit', name: 'admin_meuble_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Meuble $meuble, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(MeubleType::class, $meuble);
        if ($meuble->isImageUrl()) {
            $form->get('imageUrl')->setData($meuble->getImage());
        }
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploader->applyFromForm($form, $meuble);
            $em->flush();
            $this->addFlash('success', 'Meuble « ' . $meuble->getNomM() . ' » mis à jour.');

            return $this->redirectToRoute('admin_meuble_index');
        }

        return $this->render('admin/meuble/form.html.twig', ['form' => $form, 'meuble' => $meuble, 'titre' => 'Modifier le meuble']);
    }

    #[Route('/{id<\d+>}/delete', name: 'admin_meuble_delete', methods: ['POST'])]
    public function delete(Request $request, Meuble $meuble, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_meuble_' . $meuble->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, suppression annulée.');

            return $this->redirectToRoute('admin_meuble_index');
        }

        $nom = $meuble->getNomM();
        $this->uploader->remove($meuble->getImage());
        $em->remove($meuble);
        $em->flush();
        $this->addFlash('success', 'Meuble « ' . $nom . ' » supprimé.');

        return $this->redirectToRoute('admin_meuble_index');
    }
}
