<?php declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\UserRole;

final class AuthControllerTest extends ApiTestCase
{
    /**
     * Test successful user registration.
     * Checks response status 201 and presence of user ID.
     */
    public function testRegisterSuccess()
    {
        $client = $this->client;

        $payload = [
            'email' => 'newuser@example.com',
            'password' => 'secret123',
            'name' => 'New User',
            'role' => UserRole::ROLE_ADMIN,
        ];

        $client->request(
            'POST',
            '/auth/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $this->assertResponseStatusCodeSame(201);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $response);
        $this->assertIsInt($response['id']);
    }

    /**
     * Test successful user login.
     * Checks response is successful and JWT token is returned.
     */
    public function testLoginSuccess()
    {
        $client = $this->client;

        $payload = [
            'email' => 'newuser@example.com',
            'password' => 'secret123',
        ];

        $client->request(
            'POST',
            '/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $response);
        $this->assertIsString($response['token']);
        $this->assertNotEmpty($response['token']);
    }

    /**
     * Test registration conflict when email already exists.
     * Expects HTTP 409 response.
     */
    public function testRegisterConflict()
    {
        $client = $this->client;

        $payload = [
            'email' => 'newuser@example.com',
            'password' => 'secret123',
            'name' => 'Another User',
            'role' => UserRole::ROLE_ADMIN,
        ];

        $client->request(
            'POST',
            '/auth/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $this->assertResponseStatusCodeSame(409);
    }

    /**
     * Test unauthorized login attempt with wrong password.
     * Expects HTTP 401 response.
     */
    public function testLoginUnauthorized()
    {
        $client = $this->client;

        $payload = [
            'email' => 'newuser@example.com',
            'password' => 'wrongpassword',
        ];

        $client->request(
            'POST',
            '/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload)
        );

        $this->assertResponseStatusCodeSame(401);
    }
}
