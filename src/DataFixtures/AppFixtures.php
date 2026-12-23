<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Meuble;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Données de démonstration (local uniquement). Compte admin fictif : admin@meubles.test / admin123 */
class AppFixtures extends Fixture
{
    private const DATA = [
        'Salon' => [['Canapé 3 places', 1290.0], ['Table basse chêne', 320.5], ['Fauteuil velours', 540.0], ['Meuble TV', 410.0]],
        'Chambre' => [['Lit double 160', 980.0], ['Armoire 3 portes', 760.0], ['Table de chevet', 120.0], ['Commode 5 tiroirs', 450.0]],
        'Cuisine' => [['Table à manger', 640.0], ['Chaise bois (lot de 4)', 280.0], ['Buffet', 520.0], ['Tabouret de bar', 95.0]],
        'Bureau' => [['Bureau d\'angle', 430.0], ['Chaise ergonomique', 260.0], ['Bibliothèque', 380.0], ['Caisson mobile', 140.0]],
        'Jardin' => [['Salon de jardin', 890.0], ['Transat teck', 210.0], ['Table pliante', 150.0], ['Banc extérieur', 175.0]],
    ];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $om): void
    {
        $i = 0;
        foreach (self::DATA as $nom => $meubles) {
            $cat = (new Category())->setNomCategory($nom);
            $om->persist($cat);
            foreach ($meubles as [$nomM, $prix]) {
                ++$i;
                $om->persist((new Meuble())
                    ->setNomM($nomM)
                    ->setPrix($prix)
                    ->setSinceAt(new \DateTime('-' . ($i * 9) . ' days'))
                    ->setDescription("$nomM — fabrication soignée, livraison possible.")
                    ->setImage('https://picsum.photos/seed/meuble' . $i . '/600/400')
                    ->setCategory($cat));
            }
        }

        $admin = (new User())->setEmail('admin@meubles.test')->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $om->persist($admin);

        $om->flush();
    }
}
