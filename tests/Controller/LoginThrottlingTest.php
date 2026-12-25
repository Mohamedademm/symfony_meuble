<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LoginThrottlingTest extends WebTestCase
{
    public function testLockedAfterFiveFailedAttempts(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $container->get('cache.rate_limiter')->clear();

        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM App\Entity\User')->execute();
        $user = (new User())->setEmail('lock@meubles.test')->setRoles(['ROLE_ADMIN']);
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, 'bon-mot-de-passe'));
        $em->persist($user);
        $em->flush();

        $attempt = function (string $password) use ($client) {
            $client->request('GET', '/login');
            $client->submitForm('Se connecter', ['_username' => 'lock@meubles.test', '_password' => $password]);
            $client->followRedirect();
        };

        for ($i = 0; $i < 5; ++$i) {
            $attempt('mauvais');
            $this->assertSelectorTextContains('body', 'Identifiants invalides');
        }

        // 6e essai avec le BON mot de passe : refusé car le compte est temporairement bloqué.
        $attempt('bon-mot-de-passe');
        $this->assertSelectorTextContains('body', 'Trop de tentatives');
        $client->request('GET', '/admin');
        $this->assertResponseRedirects('http://localhost/login');

        $container->get('cache.rate_limiter')->clear();
    }
}
