<?php

namespace App\Controller;

use App\Entity\Meuble;
use App\Form\MeubleType;
use App\Repository\CategoryRepository;
use App\Repository\MeubleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/meubles')]
class MeubleController extends AbstractController
{
    #[Route('', name: 'meuble_index', methods: ['GET'])]
    public function index(Request $request, MeubleRepository $repo, CategoryRepository $categoryRepo): Response
    {
        $q = trim((string) $request->query->get('q'));
        $sort = (string) $request->query->get('sort') ?: 'nom';
        $page = max(1, (int) $request->query->get('page'));
        $category = null;
        if ((int) $request->query->get('category') > 0) {
            $category = $categoryRepo->find((int) $request->query->get('category'));
        }

        return $this->render('meuble/index.html.twig', [
            'result' => $repo->search($q, $category, $sort, $page),
            'categories' => $categoryRepo->findBy([], ['nomCategory' => 'ASC']),
            'q' => $q,
            'sort' => $sort,
            'selected' => $category,
        ]);
    }

    #[Route('/new', name: 'meuble_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]

    public function add(Request $request, EntityManagerInterface $em, CategoryRepository $categoryRepo): Response
    {
        $meuble = new Meuble();
        $meuble->setSinceAt(new \DateTime('today'));
        if ((int) $request->query->get('category') > 0) {
            $meuble->setCategory($categoryRepo->find((int) $request->query->get('category')));
        }

        $form = $this->createForm(MeubleType::class, $meuble);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->saveImage($form, $meuble);
            $em->persist($meuble);
            $em->flush();
            $this->addFlash('success', 'Meuble ajouté.');

            return $this->redirectToRoute('meuble_show', ['id' => $meuble->getId()]);
        }

        return $this->render('meuble/form.html.twig', ['form' => $form, 'meuble' => $meuble, 'titre' => 'Ajouter un meuble']);
    }

    #[Route('/{id<\d+>}', name: 'meuble_show', methods: ['GET'])]
    public function show(Meuble $meuble): Response
    {
        return $this->render('meuble/show.html.twig', ['meuble' => $meuble]);
    }

    #[Route('/{id<\d+>}/edit', name: 'meuble_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function editAll(Request $request, Meuble $meuble, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(MeubleType::class, $meuble);
        if ($meuble->isImageUrl()) {
            $form->get('imageUrl')->setData($meuble->getImage());
        }
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->saveImage($form, $meuble);
            $em->flush();
            $this->addFlash('success', 'Meuble modifié.');

            return $this->redirectToRoute('meuble_show', ['id' => $meuble->getId()]);
        }

        return $this->render('meuble/form.html.twig', ['form' => $form, 'meuble' => $meuble, 'titre' => 'Modifier le meuble']);
    }

    #[Route('/{id<\d+>}/delete', name: 'meuble_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Meuble $meuble, EntityManagerInterface $em): Response
    {
        $this->deleteImageFile($meuble->getImage());
        $em->remove($meuble);
        $em->flush();
        $this->addFlash('success', 'Meuble supprimé.');

        return $this->redirectToRoute('meuble_index');
    }

    private function saveImage($form, Meuble $meuble): void
    {
        $file = $form->get('imageFile')->getData();
        $url = trim((string) $form->get('imageUrl')->getData());
        $old = $meuble->getImage();

        if ($file !== null) {
            $name = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
            $file->move($this->getParameter('kernel.project_dir') . '/public/uploads/meubles', $name);
            $meuble->setImage($name);
        } elseif ($url !== '') {
            $meuble->setImage($url);
        } else {
            return;
        }

        if ($old !== $meuble->getImage()) {
            $this->deleteImageFile($old);
        }
    }

    private function deleteImageFile(?string $image): void
    {
        if ($image === null || !preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,4}$/', $image)) {
            return;
        }
        $path = $this->getParameter('kernel.project_dir') . '/public/uploads/meubles/' . $image;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
