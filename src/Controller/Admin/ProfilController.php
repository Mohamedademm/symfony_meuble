<?php

namespace App\Controller\Admin;

use App\Form\MotDePasseType;
use App\Form\ProfilType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/profil')]
#[IsGranted('ROLE_ADMIN')]
class ProfilController extends AbstractController
{
    #[Route('', name: 'admin_profil', methods: ['GET', 'POST'])]
    public function profil(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $user = $this->getUser();

        $formProfil = $this->createForm(ProfilType::class, $user);
        $formProfil->handleRequest($request);
        if ($formProfil->isSubmitted() && $formProfil->isValid()) {
            $photo = $formProfil->get('photoFile')->getData();
            if ($photo !== null) {
                $dossier = $this->getParameter('kernel.project_dir') . '/public/uploads/profils';
                $nom = bin2hex(random_bytes(16)) . '.' . $photo->guessExtension();
                $photo->move($dossier, $nom);
                if ($user->getPhoto() !== null && is_file($dossier . '/' . $user->getPhoto())) {
                    unlink($dossier . '/' . $user->getPhoto());
                }
                $user->setPhoto($nom);
            }
            $em->flush();
            $this->addFlash('success', 'Profil mis à jour.');

            return $this->redirectToRoute('admin_profil');
        }

        $formMdp = $this->createForm(MotDePasseType::class);
        $formMdp->handleRequest($request);
        if ($formMdp->isSubmitted() && $formMdp->isValid()) {
            $user->setPassword($hasher->hashPassword($user, $formMdp->get('nouveau')->getData()));
            $em->flush();
            $this->addFlash('success', 'Mot de passe modifié.');

            return $this->redirectToRoute('admin_profil');
        }

        return $this->render('admin/profil.html.twig', [
            'formProfil' => $formProfil,
            'formMdp' => $formMdp,
        ]);
    }
}
