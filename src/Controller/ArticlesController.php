<?php declare(strict_types=1);

namespace App\Controller;


use App\DTO\Response\ArticleResponse;
use App\Entity\Article;
use App\Entity\User;
use App\Security\Voter\ArticleVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use OpenApi\Attributes as OA;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Controller for managing articles.
 */
#[Route('/articles')]
final class ArticlesController extends BaseController
{
    /**
     * Retrieves a list of articles from the database and returns them as a JSON response.
     *
     * Responses:
     * - 200: List of articles.
     *
     * @return JsonResponse A JSON response containing an array of articles.
     */
    #[OA\Get(
        path: '/articles',
        summary: 'Get all articles',
        tags: ['Articles'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of articles',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/ArticleResponse')
                )
            )
        ]
    )]
    #[Route('', name: 'articles_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $articles = $this->em->getRepository(Article::class)->findAll();

        $response = array_map(fn($article) => new ArticleResponse($article), $articles);

        return $this->json($response);
    }

    /**
     * Retrieves details of a specific article by its ID.
     *
     * Responses:
     * - 200: Returns the article details successfully.
     * - 404: Article not found.
     *
     * @param int $id The unique identifier of the article to retrieve.
     *
     * @return JsonResponse A JSON response containing the details of the article or an error response if not found.
     *
     * @throws NotFoundHttpException If the article with the given ID is not found.
     */
    #[OA\Get(
        path: '/articles/{id}',
        summary: 'Get article by ID',
        tags: ['Articles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'ID of the article',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Article detail',
                content: new OA\JsonContent(ref: '#/components/schemas/ArticleResponse')
            ),
            new OA\Response(
                response: 404,
                description: 'Article not found'
            )
        ]
    )]
    #[Route('/{id}', name: 'articles_detail', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $article = $this->em->getRepository(Article::class)->find($id);

        if (!$article) {
            throw new NotFoundHttpException('Article not found');
        }

        return $this->json(new ArticleResponse($article));
    }

    /**
     * Creates a new article.
     *
     * Responses:
     * - 201: Article successfully created.
     * - 401: Unauthorized – Missing or invalid JWT token.
     * - 403: Forbidden-Insufficient permissions.
     *
     * Security Requirements:
     * - Requires a valid JWT token for authentication.
     * - The user must have the appropriate permissions granted by the ArticleVoter::CREATE rule.
     *
     * @param Request $request The HTTP request containing the necessary data for creating the article.
     * @param Security $security The security component for retrieving the authenticated user.
     *
     * @return JsonResponse A JSON response containing the status message and the ID of the newly created article.
     *                       Returns an error message if required data is missing, or if the user is unauthorized or forbidden.
     *
     * @throws AccessDeniedException If the user does not have permission to create an article.
     */
    #[OA\Post(
        path: '/articles',
        summary: 'Create a new article',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ArticleCreate')
        ),
        tags: ['Articles'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Article successfully created',
                content: new OA\JsonContent(ref: '#/components/schemas/ArticleResponse')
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
    #[Route('', name: 'articles_create', methods: ['POST'])]
    public function create(Request $request, Security $security): JsonResponse
    {
        /** @var User $user */
        $user = $security->getUser();

        $this->denyAccessUnlessGranted(ArticleVoter::CREATE);

        $data = json_decode($request->getContent(), true);

        if (!isset($data['title'], $data['content'])) {
            return new JsonResponse(['error' => 'Missing title or content'], 400);
        }

        $article = new Article();
        $article->title = $data['title'];
        $article->content = $data['content'];
        $this->em->persist($article);

        $user->addArticle($article);

        $this->em->flush();

        return $this->json(['status' => 'Article created successfully', 'id' => $article->getId()], Response::HTTP_CREATED);
    }

    /**
     * Updates an existing article by its ID.
     *
     * Responses:
     * - 200: Article updated successfully.
     * - 401: Unauthorized – missing or invalid JWT token.
     * - 403: Forbidden-insufficient permissions.
     * - 404: Article not found.
     *
     * Security:
     * - Requires a valid bearer token.
     *
     * @param int $id The unique identifier of the article to update.
     * @param Request $request The HTTP request containing the update data for the article.
     *
     * @return JsonResponse A JSON response indicating the update status or an error response.
     *
     * @throws AccessDeniedException If the user does not have the necessary permissions.
     */
    #[OA\Put(
        path: '/articles/{id}',
        summary: 'Update article by ID',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ArticleUpdate')
        ),
        tags: ['Articles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'ID of the article to update',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Updated article',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'status', type: 'string', example: 'Article updated'),
                    ],
                    type: 'object'
                ),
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
    #[Route('/{id}', name: 'articles_update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $article = $this->em->getRepository(Article::class)->find($id);

        if (!$article) {
            return new JsonResponse(['error' => 'Article not found'], 404);
        }

        $this->denyAccessUnlessGranted('article_edit', $article);

        $data = json_decode($request->getContent(), true);

        if (isset($data['title'])) {
            $article->title = $data['title'];
        }

        if (isset($data['content'])) {
            $article->content = $data['content'];
        }

        $this->em->flush();

        return $this->json(['status' => 'Article updated']);
    }

    /**
     * Deletes a specific article by its ID.
     *
     * Responses:
     * - 204: Article successfully deleted.
     * - 401: Authorization required, invalid or missing token.
     * - 403: Access denied due to insufficient permissions.
     * - 404: Article not found.
     *
     * Security:
     * - Requires a valid bearer token.
     *
     * @param int $id The unique identifier of the article to delete.
     *
     * @return JsonResponse A JSON response indicating successful deletion or an error response if conditions are not met.
     *
     * @throws AccessDeniedException If the user lacks sufficient permissions to delete the article.
     */
    #[OA\Delete(
        path: '/articles/{id}',
        summary: 'Delete article by ID',
        security: [['bearerAuth' => []]],
        tags: ['Articles'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'ID of the article to delete',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Article deleted'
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
                description: 'Article not found'
            ),
        ]
    )]
    #[Route('/{id}', name: 'articles_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $article = $this->em->getRepository(Article::class)->find($id);

        if (!$article) {
            return new JsonResponse(['error' => 'Article not found'], 404);
        }

        $this->denyAccessUnlessGranted('article_delete', $article);

        $this->em->remove($article);
        $this->em->flush();

        return new JsonResponse(null, 204);
    }
}
