<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Meuble;
use App\Form\MeubleType;
use App\Repository\CategoryRepository;
use App\Repository\MeubleRepository;
use App\Service\ImageUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/meubles')]
class MeubleController extends AbstractController
{
    public function __construct(private readonly ImageUploader $uploader)
    {
    }

    #[Route('', name: 'meuble_index', methods: ['GET'])]
    public function index(Request $request, MeubleRepository $repo, CategoryRepository $categories): Response
    {
        $q = $request->query->getString('q');
        $sort = $request->query->getString('sort', 'nom');
        $catId = $request->query->getInt('category');
        $category = $catId > 0 ? $categories->find($catId) : null;

        return $this->render('meuble/index.html.twig', [
            'result' => $repo->search($q, $category, $sort, $request->query->getInt('page', 1)),
            'categories' => $categories->findBy([], ['nomCategory' => 'ASC']),
            'q' => $q,
            'sort' => $sort,
            'selected' => $category,
        ]);
    }

    /** Ajouter un meuble (catégorie préremplie via ?category=ID). */
    #[Route('/new', name: 'meuble_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function add(Request $request, EntityManagerInterface $em): Response
    {
        $meuble = new Meuble();
        $meuble->setSinceAt(new \DateTime('today'));
        $catId = $request->query->getInt('category');
        if ($catId > 0 && ($cat = $em->getRepository(Category::class)->find($catId))) {
            $meuble->setCategory($cat);
        }

        $form = $this->createForm(MeubleType::class, $meuble);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->applyImage($form, $meuble);
            $em->persist($meuble);
            $em->flush();
            $this->addFlash('success', 'Meuble « ' . $meuble->getNomM() . ' » ajouté.');

            return $this->redirectToRoute('meuble_show', ['id' => $meuble->getId()]);
        }

        return $this->render('meuble/form.html.twig', ['form' => $form, 'meuble' => $meuble, 'titre' => 'Ajouter un meuble']);
    }

    #[Route('/{id<\d+>}', name: 'meuble_show', methods: ['GET'])]
    public function show(Meuble $meuble): Response
    {
        return $this->render('meuble/show.html.twig', ['meuble' => $meuble]);
    }

    /** Modifier tous les champs d'un meuble. */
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
            $this->applyImage($form, $meuble);
            $em->flush();
            $this->addFlash('success', 'Meuble « ' . $meuble->getNomM() . ' » modifié.');

            return $this->redirectToRoute('meuble_show', ['id' => $meuble->getId()]);
        }

        return $this->render('meuble/form.html.twig', ['form' => $form, 'meuble' => $meuble, 'titre' => 'Modifier le meuble']);
    }

    #[Route('/{id<\d+>}/delete', name: 'meuble_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Meuble $meuble, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_meuble_' . $meuble->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, suppression annulée.');

            return $this->redirectToRoute('meuble_show', ['id' => $meuble->getId()]);
        }

        $nom = $meuble->getNomM();
        $this->uploader->remove($meuble->getImage());
        $em->remove($meuble);
        $em->flush();
        $this->addFlash('success', 'Meuble « ' . $nom . ' » supprimé.');

        return $this->redirectToRoute('meuble_index');
    }

    /** Fichier uploadé prioritaire, sinon lien CDN ; sinon on conserve l'image actuelle. */
    private function applyImage(FormInterface $form, Meuble $meuble): void
    {
        $old = $meuble->getImage();
        $file = $form->get('imageFile')->getData();
        $url = trim((string) $form->get('imageUrl')->getData());

        if ($file !== null) {
            $meuble->setImage($this->uploader->upload($file));
        } elseif ($url !== '') {
            $meuble->setImage($url);
        } else {
            return;
        }
        if ($old !== $meuble->getImage()) {
            $this->uploader->remove($old);
        }
    }
}
