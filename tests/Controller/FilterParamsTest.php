<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Régression : le formulaire de filtre envoie category= (vide) quand « Toutes les catégories » est choisi. */
class FilterParamsTest extends WebTestCase
{
    #[DataProvider('urls')]
    public function testFilterUrlsNeverReturn400(string $url, bool $admin): void
    {
        $client = static::createClient();
        if ($admin) {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $em->createQuery('DELETE FROM App\Entity\User')->execute();
            $u = (new User())->setEmail('f@meubles.test')->setRoles(['ROLE_ADMIN'])->setPassword('x');
            $em->persist($u);
            $em->flush();
            $client->loginUser($u);
        }
        $client->request('GET', $url);
        $this->assertResponseIsSuccessful($url);
    }

    public static function urls(): iterable
    {
        foreach ([false, true] as $admin) {
            $base = $admin ? '/admin/meubles' : '/meubles';
            yield "$base vide" => [$base . '?q=banc&category=&sort=nom', $admin];
            yield "$base page invalide" => [$base . '?page=abc&category=xyz', $admin];
            yield "$base tableaux" => [$base . '?q[]=a&category[]=1&sort[]=x&page[]=2', $admin];
            yield "$base hors limites" => [$base . '?page=-5&category=999999&sort=inconnu', $admin];
        }
    }
}
