<?php declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Article;
use App\Entity\User;
use App\Enum\UserRole;
use App\Service\UserManager\UserManagerDTO;
use App\Service\UserManager\UserManagerService;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Abstract class for API test cases in the Symfony application.
 * Provides setup and utility methods for creating users and managing authentication tokens.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected static ?string $adminToken = null;
    protected static ?string $readerToken;
    protected static ?string $authorToken;
    protected static ?string $authorSecondToken;

    protected static Article $articleFromAuthor;

    /**
     * Sets up the testing environment by initializing the client, preparing required services,
     * creating sample users with different roles, generating their respective JWT tokens,
     * and persisting a test article related to one of the users in the database.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();

        // something like fixtures...
        if (self::$adminToken === null) {
            $container = $this->client->getContainer();

            /** @var UserManagerService $userManager */
            $userManager = $container->get(UserManagerService::class);
            $jwtManager = $container->get(JWTTokenManagerInterface::class);
            $em = $container->get('doctrine')->getManager();

            // users
            $adminUser = self::createUser('admin@test.com', 'Admin User', UserRole::ROLE_ADMIN, 'adminpass', $userManager);
            $readerUser = self::createUser('reader@test.com', 'Reader User', UserRole::ROLE_READER, 'readerpass', $userManager);
            $authorUser = self::createUser('author@test.com', 'Author User', UserRole::ROLE_AUTHOR, 'authorpass', $userManager);
            $authorSecondUser = self::createUser('author-second@test.com', 'Author User', UserRole::ROLE_AUTHOR, 'authorpass', $userManager);

            self::$adminToken = $jwtManager->create($adminUser);
            self::$readerToken = $jwtManager->create($readerUser);
            self::$authorToken = $jwtManager->create($authorUser);
            self::$authorSecondToken = $jwtManager->create($authorSecondUser);

            //articles
            $article = new Article();
            $article->title = 'Test Article from author@test.com';
            $article->content = 'Content of the test article';
            $em->persist($article);
            $authorUser->addArticle($article);
            $em->flush();
            self::$articleFromAuthor = $article;
        }
    }

    /**
     * Creates a new user with the specified email, name, role, and password using the UserManagerService.
     * A UserManagerDTO object is populated with the provided details and passed to the service for user creation.
     *
     * @param string $email The email address of the user.
     * @param string $name The name of the user.
     * @param UserRole $role The role to be assigned to the user.
     * @param string $password The password for the user.
     * @param UserManagerService $userManager The service responsible for managing user operations.
     *
     * @return User The newly created user.
     */
    protected static function createUser(string $email, string $name, UserRole $role, string $password, UserManagerService $userManager): User
    {
        $dto = new UserManagerDTO();
        $dto->email = $email;
        $dto->name = $name;
        $dto->role = $role;
        $dto->password = $password;

        return $userManager->createUser($dto);
    }
}
