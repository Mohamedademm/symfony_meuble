<?php

namespace App\Controller\Admin;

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

#[Route('/admin/meubles')]
#[IsGranted('ROLE_ADMIN')]
class AdminMeubleController extends AbstractController
{
    #[Route('', name: 'admin_meuble_index', methods: ['GET'])]
    public function index(Request $request, MeubleRepository $repo, CategoryRepository $categoryRepo): Response
    {
        $q = trim((string) $request->query->get('q'));
        $sort = (string) $request->query->get('sort') ?: 'nom';
        $page = max(1, (int) $request->query->get('page'));
        $category = null;
        if ((int) $request->query->get('category') > 0) {
            $category = $categoryRepo->find((int) $request->query->get('category'));
        }

        return $this->render('admin/meuble/index.html.twig', [
            'result' => $repo->search($q, $category, $sort, $page),
            'categories' => $categoryRepo->findBy([], ['nomCategory' => 'ASC']),
            'q' => $q,
            'sort' => $sort,
            'selected' => $category,
        ]);
    }

    #[Route('/new', name: 'admin_meuble_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, CategoryRepository $categoryRepo): Response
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
            $this->addFlash('success', 'Meuble créé.');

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
            $this->saveImage($form, $meuble);
            $em->flush();
            $this->addFlash('success', 'Meuble mis à jour.');

            return $this->redirectToRoute('admin_meuble_index');
        }

        return $this->render('admin/meuble/form.html.twig', ['form' => $form, 'meuble' => $meuble, 'titre' => 'Modifier le meuble']);
    }

    #[Route('/{id<\d+>}/delete', name: 'admin_meuble_delete', methods: ['POST'])]
    public function delete(Meuble $meuble, EntityManagerInterface $em): Response
    {
        $this->deleteImageFile($meuble->getImage());
        $em->remove($meuble);
        $em->flush();
        $this->addFlash('success', 'Meuble supprimé.');

        return $this->redirectToRoute('admin_meuble_index');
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
