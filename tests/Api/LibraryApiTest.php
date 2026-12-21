<?php

namespace App\Tests\Api;

use App\Factory\BookFactory;
use App\Factory\CategoryFactory;
use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class LibraryApiTest extends WebTestCase
{
    private const PASSWORD = 'FixturePassword-12345'; // UserFactory's fixture password

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testBooksRequireAToken(): void
    {
        $this->client->request('GET', '/api/books');

        self::assertResponseStatusCodeSame(401);
    }

    public function testLoginRejectsAWrongPassword(): void
    {
        UserFactory::createOne(['email' => 'n8n@library.test']);

        $this->login('n8n@library.test', 'wrong-password');

        self::assertResponseStatusCodeSame(401);
    }

    public function testBooksExposeTheAuditFieldsButNeverTheReservations(): void
    {
        $reader = UserFactory::createOne(['email' => 'reader@library.test']);
        $roman = CategoryFactory::createOne(['name' => 'Roman']);
        BookFactory::createOne([
            'title' => 'Dune',
            'author' => 'Frank Herbert',
            'categories' => [$roman],
            'users' => [$reader],
        ]);
        BookFactory::createOne(['title' => 'Sans catégorie']);

        $books = $this->getJson('/api/books', $this->token());

        self::assertCount(2, $books);
        self::assertSame(['id', 'title', 'resume', 'publishAt', 'author', 'categories', 'cover'], array_keys($books[0]));
        self::assertNull($books[0]['cover']);
        self::assertSame('Dune', $books[0]['title']);
        self::assertSame([['id' => $roman->getId(), 'name' => 'Roman']], $books[0]['categories']);
        self::assertSame([], $books[1]['categories']);
        self::assertArrayNotHasKey('users', $books[0]);
    }

    public function testCategoriesCanBeSortedDescending(): void
    {
        CategoryFactory::createOne(['name' => 'Fantasy']);
        CategoryFactory::createOne(['name' => 'Histoire']);

        $categories = $this->getJson('/api/categories/alphabetical/desc', $this->token());

        self::assertSame(['Histoire', 'Fantasy'], array_column($categories, 'name'));
    }

    public function testAnUnknownSortOrderIsNotFound(): void
    {
        $this->client->request('GET', '/api/categories/alphabetical/random', server: $this->bearer($this->token()));

        self::assertResponseStatusCodeSame(404);
    }

    public function testBooksOfACategory(): void
    {
        $roman = CategoryFactory::createOne(['name' => 'Roman']);
        BookFactory::createOne(['title' => 'Dune', 'categories' => [$roman]]);
        BookFactory::createOne(['title' => 'Autre']);
        $token = $this->token();

        $books = $this->getJson('/api/categories/'.$roman->getId().'/books', $token);
        self::assertSame(['Dune'], array_column($books, 'title'));

        $this->client->request('GET', '/api/categories/999999/books', server: $this->bearer($token));
        self::assertResponseStatusCodeSame(404);
    }

    public function testOnlyAnAdminCanCreateACategory(): void
    {
        $this->client->request('POST', '/api/category', server: $this->bearer($this->token()) + ['CONTENT_TYPE' => 'application/ld+json'], content: '{"name":"Poésie"}');

        self::assertResponseStatusCodeSame(403);
    }

    public function testProfilReturnsOnlyTheCallerWithoutPassword(): void
    {
        $profile = $this->getJson('/api/profil', $this->token('me@library.test'));

        self::assertSame('me@library.test', $profile['email']);
        self::assertArrayNotHasKey('password', $profile);
    }

    private function token(string $email = 'n8n@library.test'): string
    {
        UserFactory::findOrCreate(['email' => $email]);
        $this->login($email, self::PASSWORD);
        self::assertResponseIsSuccessful();

        return json_decode($this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['token'];
    }

    private function login(string $email, string $password): void
    {
        $this->client->request('POST', '/api/login_check', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['username' => $email, 'password' => $password]));
    }

    private function getJson(string $uri, string $token): array
    {
        $this->client->request('GET', $uri, server: $this->bearer($token) + ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();

        return json_decode($this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function bearer(string $token): array
    {
        return ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
    }
}
