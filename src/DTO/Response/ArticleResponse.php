<?php declare(strict_types=1);

namespace App\DTO\Response;

use App\Entity\Article;

final class ArticleResponse
{
    public int $id;
    public string $title;
    public string $content;
    public string $createdAt;
    public string $updatedAt;
    public UserResponse $author;

    public function __construct(Article $article)
    {
        $this->id = $article->getId();
        $this->title = $article->title;
        $this->content = $article->content;
        $this->createdAt = $article->getCreatedAt()->format(DATE_ATOM);
        $this->updatedAt = $article->getUpdatedAt()->format(DATE_ATOM);
        $this->author = new UserResponse($article->author);
    }
}
