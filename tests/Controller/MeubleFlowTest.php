<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Meuble;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Tests fonctionnels (base ProjectDB_test, créée avant exécution). */
class MeubleFlowTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->createQuery('DELETE FROM App\Entity\Meuble')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\Category')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();
    }

    private function admin(): User
    {
        $u = (new User())->setEmail('t@meubles.test')->setRoles(['ROLE_ADMIN'])->setPassword('x');
        $this->em->persist($u);
        $this->em->flush();

        return $u;
    }

    private function category(string $nom = 'Salon'): Category
    {
        $c = (new Category())->setNomCategory($nom);
        $this->em->persist($c);
        $this->em->flush();

        return $c;
    }

    private function meuble(Category $c): Meuble
    {
        $m = (new Meuble())->setNomM('Canapé')->setPrix(100.0)->setSinceAt(new \DateTime('today'))->setCategory($c);
        $this->em->persist($m);
        $this->em->flush();

        return $m;
    }

    public function testPublicPagesAndNavbar(): void
    {
        $c = $this->category();
        $this->meuble($c);
        foreach (['/', '/categories', '/meubles', '/categories/' . $c->getId()] as $url) {
            $crawler = $this->client->request('GET', $url);
            $this->assertResponseIsSuccessful($url);
            $this->assertCount(1, $crawler->filter('a:contains("Gestion Meubles")'), $url);
        }
    }

    public function testAnonymousCannotWrite(): void
    {
        $c = $this->category();
        $m = $this->meuble($c);
        foreach (['/meubles/new', "/meubles/{$m->getId()}/edit", '/categories/new'] as $url) {
            $this->client->request('GET', $url);
            $this->assertResponseRedirects('http://localhost/login', null, $url);
        }
        $this->client->request('POST', "/meubles/{$m->getId()}/delete");
        $this->assertResponseRedirects('http://localhost/login');
        $this->assertNotNull($this->em->getRepository(Meuble::class)->find($m->getId()));
    }

    public function testAdminAddsCategoryAndMeuble(): void
    {
        $this->client->loginUser($this->admin());

        $this->client->request('GET', '/categories/new');
        $this->client->submitForm('Enregistrer', ['category[nomCategory]' => 'Bureau']);
        $this->assertResponseRedirects();
        $cat = $this->em->getRepository(Category::class)->findOneBy(['nomCategory' => 'Bureau']);
        $this->assertNotNull($cat);

        $this->client->request('GET', '/meubles/new');
        $this->client->submitForm('Enregistrer', [
            'meuble[nomM]' => 'Bureau droit',
            'meuble[prix]' => '250.5',
            'meuble[sinceAt]' => '2026-01-15',
            'meuble[category]' => (string) $cat->getId(),
            'meuble[imageUrl]' => 'https://example.com/a.jpg',
        ]);
        $this->assertResponseRedirects();
        $m = $this->em->getRepository(Meuble::class)->findOneBy(['nomM' => 'Bureau droit']);
        $this->assertSame(250.5, $m->getPrix());
        $this->assertSame('https://example.com/a.jpg', $m->getImage());
    }

    public function testValidationRejectsNegativePrice(): void
    {
        $this->client->loginUser($this->admin());
        $c = $this->category();
        $this->client->request('GET', '/meubles/new');
        $this->client->submitForm('Enregistrer', [
            'meuble[nomM]' => 'X', 'meuble[prix]' => '-5', 'meuble[sinceAt]' => '2026-01-15', 'meuble[category]' => (string) $c->getId(),
        ]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'strictement positif');
        $this->assertSame(0, $this->em->getRepository(Meuble::class)->count([]));
    }

    public function testEditAllAndDelete(): void
    {
        $this->client->loginUser($this->admin());
        $m = $this->meuble($this->category());
        $id = $m->getId();

        $this->client->request('GET', "/meubles/$id/edit");
        $this->client->submitForm('Enregistrer', ['meuble[nomM]' => 'Canapé XL', 'meuble[prix]' => '199']);
        $this->assertResponseRedirects();
        $this->em->clear();
        $this->assertSame('Canapé XL', $this->em->getRepository(Meuble::class)->find($id)->getNomM());

        $this->client->request('POST', "/meubles/$id/delete", ['_token' => 'invalide']);
        $this->assertNotNull($this->em->getRepository(Meuble::class)->find($id), 'jeton CSRF invalide : pas de suppression');

        $crawler = $this->client->request('GET', "/meubles/$id");
        $token = $crawler->filter('form[action$="/delete"] input[name=_token]')->attr('value');
        $this->client->request('POST', "/meubles/$id/delete", ['_token' => $token]);
        $this->assertResponseRedirects('/meubles');
        $this->em->clear();
        $this->assertNull($this->em->getRepository(Meuble::class)->find($id));
    }

    public function testSearchFilterAndSort(): void
    {
        $a = $this->category('A');
        $b = $this->category('B');
        foreach ([['Table', 50.0, $a], ['Chaise', 20.0, $a], ['Table ronde', 80.0, $b]] as [$n, $p, $c]) {
            $this->em->persist((new Meuble())->setNomM($n)->setPrix($p)->setSinceAt(new \DateTime('today'))->setCategory($c));
        }
        $this->em->flush();

        $crawler = $this->client->request('GET', '/meubles?q=table&sort=prix_desc');
        $this->assertSame(['Table ronde', 'Table'], $crawler->filter('h2.card-title a')->each(fn ($n) => trim($n->text())));

        $crawler = $this->client->request('GET', '/meubles?category=' . $b->getId());
        $this->assertCount(1, $crawler->filter('h2.card-title a'));
    }
}
