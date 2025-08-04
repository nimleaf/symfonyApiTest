<?php declare(strict_types=1);

namespace App\Tests\Controller;

final class ArticlesControllerTest extends ApiTestCase
{
    /**
     * Tests access control for the "create article" endpoint (/articles).
     *
     * Simulates requests to the POST /articles endpoint with various user roles to verify that
     * authorization is enforced correctly. Also checks the validity of the successful response structure.
     *
     * Scenarios:
     * - Admin user: Should be able to create an article (201 Created).
     * - Author user: Should be able to create an article (201 Created).
     * - Reader user: Should be forbidden from creating an article (403 Forbidden).
     * - Anonymous user: Should be unauthorized due to missing token (401 Unauthorized).
     *
     * Validates:
     * - HTTP status codes for each role.
     * - Presence and type of article ID in the successful response.
     */
    public function testCreateArticleEndpointAccess(): void
    {
        $client = $this->client;

        $payload = [
            'title' => 'Test Article',
            'content' => 'Content of the test article',
        ];

        // ADMIN - 201 CREATED
        $client->request('POST', '/articles', [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));

        $this->assertResponseStatusCodeSame(201);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $data);
        $this->assertIsInt($data['id']);

        // READER - 403 FORBIDDEN
        $client->request('POST', '/articles', [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$readerToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
        $this->assertResponseStatusCodeSame(403);

        // AUTHOR - 201 CREATED
        $client->request('POST', '/articles', [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$authorToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
        $this->assertResponseStatusCodeSame(201);

        // ANONYMOUS - 401 UNAUTHORIZED
        $client->request('POST', '/articles', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
        $this->assertResponseStatusCodeSame(401);
    }

    /**
     * Tests access control for the "update article" endpoint (/articles/{id}).
     *
     * Sends PUT requests to /articles/{id} using various user roles to verify authorization logic
     * based on ownership or elevated privileges.
     *
     * Scenarios:
     * - Author (owner of the article): Should be able to update the article (200 OK).
     * - Admin: Should be able to update any article (200 OK).
     * - Another author: Should not be allowed to update someone else's article (403 Forbidden).
     * - Reader: Should not be allowed to update articles (403 Forbidden).
     * - Anonymous: Should be unauthorized due to missing token (401 Unauthorized).
     *
     * Validates:
     * - Correct HTTP status codes for each user role.
     */
    public function testUpdateArticleEndpointAccess(): void
    {
        $client = $this->client;
        $articleId = self::$articleFromAuthor->getId();

        $payload = [
            'title' => 'Updated Title',
            'content' => 'Updated content',
        ];

        // OWNER (AUTHOR) - 200 OK
        $client->request('PUT', '/articles/' . $articleId, [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$authorToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
        $this->assertResponseStatusCodeSame(200);

        // ADMIN - 200 OK
        $client->request('PUT', '/articles/' . $articleId, [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$adminToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
        $this->assertResponseStatusCodeSame(200);

        // OTHER AUTHOR - 403 FORBIDDEN
        $client->request('PUT', '/articles/' . $articleId, [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$authorSecondToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
        $this->assertResponseStatusCodeSame(403);

        // READER - 403 FORBIDDEN
        $client->request('PUT', '/articles/' . $articleId, [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$readerToken,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
        $this->assertResponseStatusCodeSame(403);

        // ANONYMOUS - 401 UNAUTHORIZED
        $client->request('PUT', '/articles/' . $articleId, [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));
        $this->assertResponseStatusCodeSame(401);
    }
}
