<?php declare(strict_types=1);

namespace App\Controller;

use App\Service\UserManager\UserManagerDTO;
use App\Service\UserManager\UserManagerService;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use OpenApi\Attributes as OA;

/**
 * Controller responsible for authentication-related actions such as
 * user registration and login.
 */
final class AuthController extends BaseController
{
    /**
     * Handles the user registration process.
     *
     * This endpoint allows the creation of a new user by submitting their email, name, role, and password.
     * Validation is performed to ensure the input is complete and correct before the user is created.
     *
     * The response will include the user ID upon successful registration, or an error message if the request fails.
     *
     * Responses:
     * - 201: User created successfully, returning status and new user ID.
     * - 400: Missing or invalid fields in the request.
     * - 409: A user with the specified email already exists.
     *
     * @param Request $request Incoming HTTP request with user registration data.
     * @param UserManagerService $userManagerService Service to handle user management logic.
     *
     * @return JsonResponse     JSON response indicating status or error details.
     */
    #[OA\Post(
        path: '/auth/register',
        description: 'Registers a new user with email, name, role and password.',
        summary: 'Register a new user',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UserCreate'),
        ),
        tags: ["Authentication"],
        responses: [
            new OA\Response(
                response: 201,
                description: 'User created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'status', type: 'string', example: 'User registered successfully'),
                        new OA\Property(property: 'id', type: 'integer', example: 123),
                    ],
                    type: 'object'
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Missing or invalid fields'
            ),
            new OA\Response(
                response: 409,
                description: 'User with this email already exists'
            )
        ]
    )]
    #[Route('/auth/register', name: 'auth_register', methods: ['POST'])]
    public function register(
        Request                     $request,
        UserManagerService          $userManagerService
    ): JsonResponse
    {
        try {
            $userManagerDTO = UserManagerDTO::fromRequest($request);
            $user = $userManagerService->createUser($userManagerDTO);
            return $this->json(['status' => 'User registered successfully', 'id' => $user->getId()], Response::HTTP_CREATED);
        } catch (InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }
    }

    /**
     * Facilitates user authentication through the login process.
     *
     * This endpoint is responsible for handling user login via Symfony's firewall and JWT authentication.
     * It expects user credentials (email and password) in the request body and, upon successful authentication,
     * provides a JWT token. This endpoint is managed internally by the security layer.
     *
     * This method itself should not be directly invoked, as it is intercepted by Symfony's firewall.
     *
     * Responses:
     * - 200: Successful login, returns a JWT token.
     * - 401: Unauthorized access due to invalid credentials.
     *
     * @throws LogicException Always thrown to indicate that this logic is handled by the firewall.
     */
    #[OA\Post(
        path: "/auth/login",
        description: "Endpoint for user login. Handled by Symfony firewall and JWT authentication.",
        summary: "User login",
        requestBody: new OA\RequestBody(
            description: "User credentials",
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "user@example.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "secret123"),
                ]
            )
        ),
        tags: ["Authentication"],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful login, returns JWT token",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "token", type: "string", example: "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthorized"
            )
        ]
    )]
    #[Route('/auth/login', name: 'auth_login', methods: ['POST'])]
    public function login(): never
    {
        throw new LogicException('This method is intercepted by the firewall.');
    }
}
