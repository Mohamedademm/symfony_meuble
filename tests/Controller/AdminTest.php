<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Meuble;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminTest extends WebTestCase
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

    private function loginAs(array $roles): void
    {
        $u = (new User())->setEmail('t@meubles.test')->setRoles($roles)->setPassword('x');
        $this->em->persist($u);
        $this->em->flush();
        $this->client->loginUser($u);
    }

    private function category(string $nom = 'Salon'): Category
    {
        $c = (new Category())->setNomCategory($nom);
        $this->em->persist($c);
        $this->em->flush();

        return $c;
    }

    public function testAnonymousIsSentToLogin(): void
    {
        foreach (['/admin', '/admin/meubles', '/admin/categories', '/admin/meubles/new', '/admin/categories/new'] as $url) {
            $this->client->request('GET', $url);
            $this->assertResponseRedirects('http://localhost/login', null, $url);
        }
    }

    public function testSimpleUserIsForbidden(): void
    {
        $this->loginAs([]);
        $this->client->request('GET', '/admin');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminSeesDashboardAndLists(): void
    {
        $this->loginAs(['ROLE_ADMIN']);
        $c = $this->category();
        $this->em->persist((new Meuble())->setNomM('Sofa')->setPrix(10.0)->setSinceAt(new \DateTime('today'))->setCategory($c));
        $this->em->flush();

        foreach (['/admin', '/admin/meubles', '/admin/categories'] as $url) {
            $this->client->request('GET', $url);
            $this->assertResponseIsSuccessful($url);
        }
        $this->client->request('GET', '/admin');
        $this->assertSelectorTextContains('body', 'Meubles par catégorie');
    }

    public function testCategoryCrud(): void
    {
        $this->loginAs(['ROLE_ADMIN']);

        $this->client->request('GET', '/admin/categories/new');
        $this->client->submitForm('Enregistrer', ['category[nomCategory]' => 'Jardin']);
        $this->assertResponseRedirects('/admin/categories');
        $cat = $this->em->getRepository(Category::class)->findOneBy(['nomCategory' => 'Jardin']);
        $this->assertNotNull($cat);
        $id = $cat->getId();

        $this->client->request('GET', "/admin/categories/$id/edit");
        $this->client->submitForm('Enregistrer', ['category[nomCategory]' => 'Extérieur']);
        $this->em->clear();
        $this->assertSame('Extérieur', $this->em->getRepository(Category::class)->find($id)->getNomCategory());

        $crawler = $this->client->request('GET', '/admin/categories');
        $token = $crawler->filter("form[action$='/admin/categories/$id/delete'] input[name=_token]")->attr('value');
        $this->client->request('POST', "/admin/categories/$id/delete", ['_token' => $token]);
        $this->em->clear();
        $this->assertNull($this->em->getRepository(Category::class)->find($id));
    }

    public function testCannotDeleteNonEmptyCategory(): void
    {
        $this->loginAs(['ROLE_ADMIN']);
        $c = $this->category();
        $this->em->persist((new Meuble())->setNomM('Sofa')->setPrix(10.0)->setSinceAt(new \DateTime('today'))->setCategory($c));
        $this->em->flush();
        $id = $c->getId();

        $crawler = $this->client->request('GET', '/admin/categories');
        $token = $crawler->filter("form[action$='/admin/categories/$id/delete'] input[name=_token]")->attr('value');
        $this->client->request('POST', "/admin/categories/$id/delete", ['_token' => $token]);
        $this->client->followRedirect();
        $this->assertSelectorTextContains('body', 'contient encore des meubles');
        $this->em->clear();
        $this->assertNotNull($this->em->getRepository(Category::class)->find($id));
    }

    public function testMeubleCrud(): void
    {
        $this->loginAs(['ROLE_ADMIN']);
        $c = $this->category();

        $this->client->request('GET', '/admin/meubles/new');
        $this->client->submitForm('Enregistrer', [
            'meuble[nomM]' => 'Table', 'meuble[prix]' => '99.9', 'meuble[sinceAt]' => '2026-02-01', 'meuble[category]' => (string) $c->getId(),
        ]);
        $this->assertResponseRedirects('/admin/meubles');
        $m = $this->em->getRepository(Meuble::class)->findOneBy(['nomM' => 'Table']);
        $this->assertNotNull($m);
        $id = $m->getId();

        $this->client->request('GET', "/admin/meubles/$id/edit");
        $this->client->submitForm('Enregistrer', ['meuble[nomM]' => 'Table XL']);
        $this->em->clear();
        $this->assertSame('Table XL', $this->em->getRepository(Meuble::class)->find($id)->getNomM());

        $this->client->request('POST', "/admin/meubles/$id/delete", ['_token' => 'faux']);
        $this->em->clear();
        $this->assertNotNull($this->em->getRepository(Meuble::class)->find($id), 'CSRF invalide : pas de suppression');

        $crawler = $this->client->request('GET', '/admin/meubles');
        $token = $crawler->filter("form[action$='/admin/meubles/$id/delete'] input[name=_token]")->attr('value');
        $this->client->request('POST', "/admin/meubles/$id/delete", ['_token' => $token]);
        $this->em->clear();
        $this->assertNull($this->em->getRepository(Meuble::class)->find($id));
    }
}
