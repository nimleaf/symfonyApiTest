<?php declare(strict_types=1);

namespace App\Controller;

use App\DTO\Response\UserResponse;
use App\Entity\User;
use App\Enum\UserRole;
use App\Service\UserManager\UserManagerDTO;
use App\Service\UserManager\UserManagerService;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use OpenApi\Attributes as OA;

/**
 * Controller responsible for managing users.
 *
 * Includes endpoints for listing users, retrieving user details,
 * creating users, updating user information, and deleting users.
 * All endpoints are secured and require appropriate permissions (e.g. ROLE_ADMIN).
 */
#[Route('/users')]
#[IsGranted('ROLE_ADMIN')]
final class UsersController extends BaseController
{
    /**
     * Retrieves a list of all users.
     *
     * This endpoint allows authenticated users to get an array of user data.
     * Requires a valid JWT token for authentication.
     *
     * Responses:
     * - 200: Successfully returns a list of users in JSON format.
     * - 401: Unauthorized – Valid JWT token is required.
     * - 403: Forbidden-Insufficient user permissions (requires ROLE_ADMIN).
     *
     * Security:
     * - Requires a valid bearer token.
     */
    #[OA\Get(
        path: '/users',
        summary: 'Get all users',
        security: [['bearerAuth' => []]],
        tags: ['Users'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of users',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/UserResponse')
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthorized – missing or invalid JWT token'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden – insufficient permissions (ROLE_ADMIN required)'
            )
        ]
    )]
    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $users = $this->em->getRepository(User::class)->findAll();

        $response = array_map(fn(User $user) => new UserResponse($user), $users);

        return $this->json($response);
    }

    /**
     * Retrieves user details by their ID.
     *
     * This method allows clients to fetch the details of a specific user by providing the user's ID.
     * It requires a valid JWT token for authentication and checks for appropriate permissions.
     *
     * Responses:
     * - 200: Returns the user details successfully.
     * - 401: Unauthorized – Missing or invalid JWT token.
     * - 403: Forbidden-Insufficient permissions.
     * - 404: User not found.
     *
     * Security:
     * - Requires a valid bearer token.
     *
     * @param int $id The unique identifier of the user.
     *
     * @return JsonResponse A response containing the user details or an error message.
     */
    #[OA\Get(
        path: '/users/{id}',
        summary: 'Get user detail by ID',
        security: [['bearerAuth' => []]],
        tags: ['Users'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'User ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User details',
                content: new OA\JsonContent(ref: '#/components/schemas/UserResponse')
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthorized – missing or invalid JWT token'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden – insufficient permissions'
            ),
            new OA\Response(
                response: 404,
                description: 'User not found',
            )
        ]
    )]
    #[Route('/{id}', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $user = $this->em->getRepository(User::class)->find($id);

        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(new UserResponse($user));
    }

    /**
     * Creates a new user with the provided details.
     *
     * This method allows clients to create a new user by submitting information such as email, name, role, and password.
     * Authentication with a valid JWT token is required, and sufficient permissions are necessary to perform this action.
     *
     * Responses:
     * - 201: User created successfully. Includes the new user's ID and status message.
     * - 400: Missing or invalid fields provided during user creation.
     * - 401: Unauthorized – Missing or invalid JWT token.
     * - 403: Forbidden-Insufficient permissions to create a user.
     * - 409: Conflict – A user with the provided email already exists.
     *
     * Security:
     * - Requires a valid bearer token.
     *
     * @param Request $request The HTTP request containing user information.
     * @param UserManagerService $userManagerService The service used for managing user creation.
     *
     * @return JsonResponse A response indicating success, or detailed error information.
     */
    #[OA\Post(
        path: '/users',
        description: 'Create a new user with email, name, role and password.',
        summary: 'Create a new user',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UserCreate'),
        ),
        tags: ['Users'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'User created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'status', type: 'string', example: 'User created successfully'),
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
                response: 401,
                description: 'Unauthorized – missing or invalid JWT token'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden – insufficient permissions'
            ),
            new OA\Response(
                response: 409,
                description: 'User with this email already exists'
            )
        ]
    )]
    #[Route('', methods: ['POST'])]
    public function create(
        Request                     $request,
        UserManagerService          $userManagerService
    ): JsonResponse
    {
        try {
            $userManagerDTO = UserManagerDTO::fromRequest($request);
            $user = $userManagerService->createUser($userManagerDTO);
            return $this->json(['status' => 'User created successfully', 'id' => $user->getId()], Response::HTTP_CREATED);
        } catch (InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }

    }

    /**
     * Updates a user's details by their ID.
     *
     * This method allows clients to update specific details of a user by providing the user's ID and the new data.
     * The request must include necessary permissions and a valid JWT token for authentication.
     *
     * The method validates inputs such as email uniqueness and role validity before applying the updates.
     *
     * Responses:
     * - 200: The user was successfully updated.
     * - 400: Invalid request data, including an invalid role.
     * - 401: Unauthorized – Missing or invalid JWT token.
     * - 403: Forbidden-Insufficient permissions to perform the update.
     * - 404: User not found.
     * - 409: Conflict – Email already exists for another user.
     *
     * Security:
     * - Requires a valid bearer token.
     *
     * @param int $id The unique identifier of the user to be updated.
     * @param Request $request The request containing the user update data.
     * @param UserPasswordHasherInterface $passwordHasher Service for hashing the user's password, if updated.
     *
     * @return JsonResponse A response indicating the status of the update or any errors encountered.
     */
    #[OA\Put(
        path: '/users/{id}',
        description: 'Update a user by ID',
        summary: 'Update a user by ID',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UserUpdate'),
        ),
        tags: ['Users'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'User ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'User updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'status', type: 'string', example: 'User updated'),
                    ],
                    type: 'object'
                ),
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid request data (e.g. invalid role)',
            ),
            new OA\Response(
                response: 404,
                description: 'User not found',
            ),
            new OA\Response(
                response: 409,
                description: 'Conflict – email already exists',
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthorized – missing or invalid JWT token'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden – insufficient permissions'
            ),
        ]
    )]
    #[Route('/{id}', methods: ['PUT'])]
    public function update(int $id, Request $request, UserPasswordHasherInterface $passwordHasher): JsonResponse
    {
        $user = $this->em->getRepository(User::class)->find($id);
        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['email'])) {
            // Check unique email if changed
            $existingUser = $this->em->getRepository(User::class)->findOneBy(['email' => $data['email']]);
            if ($existingUser && $existingUser->getId() !== $user->getId()) {
                return $this->json(['error' => 'Email already exists'], Response::HTTP_CONFLICT);
            }
            $user->email = $data['email'];
        }

        if (isset($data['name'])) {
            $user->name = $data['name'];
        }

        if (isset($data['role'])) {
            if (!UserRole::tryFrom($data['role'])) {
                return $this->json(['error' => 'Invalid role'], Response::HTTP_BAD_REQUEST);
            }
            $user->role = UserRole::from($data['role']);
        }

        if (isset($data['password'])) {
            $user->passwordHash = ($passwordHasher->hashPassword($user, $data['password']));
        }

        $this->em->flush();

        return $this->json(['status' => 'User updated']);
    }

    /**
     * Deletes a user by their ID.
     *
     * This method allows clients to delete a specific user by providing the user's ID.
     * It requires a valid JWT token for authentication and checks for appropriate permissions.
     *
     * Responses:
     * - 204: The user was successfully deleted.
     * - 401: Unauthorized – Missing or invalid JWT token.
     * - 403: Forbidden-Insufficient permissions.
     * - 404: User not found.
     *
     * Security:
     * - Requires a valid bearer token.
     *
     * @param int $id The unique identifier of the user to be deleted.
     *
     * @return JsonResponse A response indicating the result of the deletion operation.
     */
    #[OA\Delete(
        path: '/users/{id}',
        summary: 'Delete user by ID',
        security: [['bearerAuth' => []]],
        tags: ['Users'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'User ID to delete',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'User deleted'
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthorized – missing or invalid JWT token'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden – insufficient permissions'
            ),
            new OA\Response(
                response: 404,
                description: 'User not found',
            )
        ]
    )]
    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $user = $this->em->getRepository(User::class)->find($id);

        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($user);
        $this->em->flush();

        return new JsonResponse(null, 204);
    }
}
