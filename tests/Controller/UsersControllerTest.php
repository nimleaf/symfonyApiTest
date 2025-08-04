<?php declare(strict_types=1);

namespace App\Tests\Controller;

/**
 * Class UsersControllerTest
 *
 * This class contains functional tests for the UserController.
 * It verifies the access permissions for different roles
 * (ADMIN, READER, AUTHOR, and ANONYMOUS) when accessing the `/users` endpoint.
 */
final class UsersControllerTest extends ApiTestCase
{
    /**
     * Tests the access permissions for the `/users` endpoint.
     *
     * Scenarios:
     * - Admin user: Ensures a `200 OK` with JSON content.
     * - Reader user: Expects a `403 Forbidden` status.
     * - Author user: Expects a `403 Forbidden` status.
     * - Anonymous user: Expects a `401 Unauthorized` status.
     *
     * Uses authorization tokens generated during the test setup to validate role-based access control.
     * Checks that the response contains appropriate data or errors based on the user's role.
     */
    public function testUsersEndpointAccess(): void
    {
        $client = $this->client;

        // ADMIN - 200 OK
        $client->request('GET', '/users', [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$adminToken,
        ]);
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);

        // READER - 403 FORBIDDEN
        $client->request('GET', '/users', [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$readerToken,
        ]);
        $this->assertResponseStatusCodeSame(403);

        // AUTHOR - 403 FORBIDDEN
        $client->request('GET', '/users', [], [], [
            'HTTP_Authorization' => 'Bearer ' . self::$authorToken,
        ]);
        $this->assertResponseStatusCodeSame(403);

        // ANONYMOUS - 401 Unauthorized
        $client->request('GET', '/users');
        $this->assertResponseStatusCodeSame(401);
    }
}
