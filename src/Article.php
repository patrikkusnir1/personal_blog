<?php 
declare(strict_types=1);

class Article 
{
    public int $id;
    public string $longer_text;
    public string $title;
    public ?string $image;
    public ?string $badge;
    public array $tags;
    private int $word_count;
    public ?string $author;
    public string $date;
    private string $read_time;
    private string $excerpt;
    public int $comment_count;

    public function __construct(int $id, string $longer_text, string $title, ?string $image, ?string $badge, array $tags, int $word_count, ?string $author, string $date, int $comment_count)
    {
        $this->id            = $id; 
        $this->longer_text   = $longer_text;
        $this->title         = $title;
        $this->image         = $image;
        $this->badge         = $badge;
        $this->tags          = $tags;
        $this->word_count    = $word_count;
        $this->author        = $author;
        $this->date          = $date;
        $this->read_time     = $this->readtimeCount();
        $this->excerpt       = $this->makeExcerpt();
        $this->comment_count = $comment_count;
    }

    public function getReadTime():string {
        return $this->read_time;
    }

    public function getExcerpt():string {
        return $this->excerpt;
    }

    public function getWordCount():int {
        return $this->word_count;
    }

    public function setWordCount(int $count): void 
    {
        if ($count < 0) {
            throw new InvalidArgumentException("Word count cannot be negative");
        }
        $this->word_count = $count;
    }

    private const DEFAULT_EXCERPT_LIMIT  = 50;
    public function makeExcerpt(int $limit = self::DEFAULT_EXCERPT_LIMIT): string 
    {
    // Case 1: text is already short enough - return it untouched
        if ( mb_strlen($this->longer_text) <= $limit ) {
            return $this->longer_text;
        }

        // Case 2 and 3: here the text is too long

        // find a space within $limit
        $slice = mb_substr( $this->longer_text, 0, $limit);
        $space_pos = strrpos( $slice, ' ');


        // Case 2: a space was found: cut cleanly at that space
        if ( $space_pos !== false ) {
            return mb_substr( $this->longer_text, 0, $space_pos). '...';
        }

        // Case 3: a space wasn't found, cut at limit with ...
        return $slice . '...';
    }

    public function readtimeCount(): string 
    {
        $minutes = max(1, (int) ceil($this->word_count / WORDS_PER_MINUTE));
        return $minutes . ($minutes === 1 ? ' min' : ' mins');
    }

    public function postHasCategory( ?string $category = '' ): bool
    {
    // check if post has category and get the category
    $current_category = $category ?? '';

        if ($current_category === "")
        {
            return true;
        }

        if ( in_array($current_category, $this->tags, true) ) 
        {
            return true;
        }
        return false;
    }

    // factory function
    public static function fromDatabaseRow ( array $row ): self
    {
        $tags = !empty($row['tags_list']) 
            ? explode(',', $row['tags_list']) 
            : [];

        return new self(
            id:            (int) $row['id'],
            longer_text:   (string) ($row['full_text'] ?? ''),
            title:         (string) $row["title"],
            image:         $row["image"] ?? null,
            badge:         $row["badge"] ?? null,
            tags:          $tags,
            word_count:    (int) ($row["word_count"] ?? 0),
            author:        $row["author"] ?? null,
            date:          (string) $row["published_at"],
            comment_count: (int) ($row['comment_count'] ?? 0)
        );
    }

    public static function buildCategoryUrl(string $tag): string 
    {
        return http_build_query(["category" => $tag]);
    }

    public function renderTagLinks(): string 
    {
        $html = '';
        foreach ($this->tags as $tag) { 
            $href = e(url('?' . self::buildCategoryUrl($tag) . '#recent'));       
            $html .= '<a href="' . $href . 'class="span hover-2">' . e($tag) . '</a>';
        }

        return $html;
    }

    public static function findById(PDO $pdo, int $id): ?self 
    {
        $stmt = $pdo->prepare("
            SELECT 
                articles.*,
                COUNT(DISTINCT comments.comment_id) AS comment_count,
                GROUP_CONCAT(DISTINCT tags.name ORDER BY tags.name ASC SEPARATOR ',') AS tags_list
            FROM articles 
            LEFT JOIN comments ON articles.id = comments.article_id
            LEFT JOIN article_tag ON articles.id = article_tag.article_id
            LEFT JOIN tags ON article_tag.tag_id = tags.id
            WHERE articles.id = :id
            GROUP BY articles.id   
        ");

        $stmt->execute([":id" => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null; 
        }

        return self::fromDatabaseRow($row); 
    }

    public static function update(PDO $pdo, int $id, array $data, array $tagIds): void
    {
        try 
        {
            $pdo->beginTransaction();

                // update the main article row
                $stmt = $pdo->prepare('
                    UPDATE articles 
                    SET title      = :title,
                        full_text  = :full_text,
                        image      = :image, 
                        badge      = :badge, 
                        word_count = :word_count,
                        author     = :author 
                    WHERE id = :id
                ');

                $stmt->execute([
                    ':title'      => $data['title'], 
                    ':full_text'  => $data['full_text'],
                    ':image'      => $data['image'] !== '' 
                                     ? $data['image'] 
                                     : DEFAULT_POST_IMAGE, 
                    ':badge'      => $data['badge'], 
                    ':word_count' => str_word_count($data['full_text']),
                    ':author'     => $data['author'] !== '' 
                                     ? $data['author'] 
                                     : DEFAULT_AUTHOR,
                    ':id'         => $id,
                ]);

                // synchronize tags

                self::syncTags($pdo, $id, $tagIds);

                $pdo->commit();
        }
            catch( Throwable $e ) 
            {
                if ( $pdo->inTransaction() )
                {
                    $pdo->rollBack();
                }
                throw $e;
            }
    }

    public static function delete(PDO $pdo, int $id): bool 
    {
        try {
            $pdo->beginTransaction();

            $delete_tags = $pdo->prepare('DELETE FROM article_tag WHERE article_id = :id');
            $delete_tags->execute([ ':id' => $id ]);

            $delete_comments = $pdo->prepare('DELETE FROM comments WHERE article_id = :id');
            $delete_comments->execute([ ':id' => $id ]);

            $delete_article = $pdo->prepare('DELETE FROM articles WHERE id = :id');
            $delete_article->execute([ ':id' => $id ]);

            $deleted = $delete_article->rowCount() > 0;

            $pdo->commit();

            return $deleted;
        }
        catch( Throwable $e ) {
            if ( $pdo->inTransaction() )
            {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function syncTags(PDO $pdo, int $articleId, array $tagIds): void 
    {
        // Clear old tag links in pivot table
            $delete = $pdo->prepare('
                            DELETE FROM article_tag
                            WHERE article_id = :article_id
                            ');
            $delete->execute([ ':article_id' => $articleId ]);

            // Reinsert currently checked tags
            if ( empty($tagIds) ) return;
 
            $insert = $pdo->prepare('
                INSERT INTO article_tag (article_id, tag_id)
                VALUES (:article_id, :tag_id)
                ');

            foreach( $tagIds as $tagId )
            {
                $insert->execute([
                    ':article_id' => $articleId,
                    ':tag_id'     => $tagId,
                ]);
            }
    }

    public static function create(PDO $pdo, array $data, array $tagIds ): int
    {
        try {
            $pdo->beginTransaction();

            // INSERT INTO articles + lastInsertId()
            $stmt = $pdo->prepare('
                INSERT INTO articles (full_text, title, image, badge, author, word_count, published_at)
                VALUES(:full_text, :title, :image, :badge, :author, :word_count, 
                    :published_at ) 
                ');

                $stmt->execute([       
                     ':full_text'    => $data['full_text'],
                     ':title'        => $data['title'], 
                     ':image'        => $data['image'] !== '' 
                                            ? $data['image']
                                            : DEFAULT_POST_IMAGE,
                     ':badge'        => $data['badge'],
                     ':author'       => $data['author'] !== '' 
                                            ? $data['author'] 
                                            : DEFAULT_AUTHOR,
                     ':word_count'   => str_word_count($data['full_text']),
                     ':published_at' => date('Y-m-d')
                ]);

                $newArticleId = (int) $pdo->lastInsertId();

                self::syncTags($pdo, $newArticleId, $tagIds);

                $pdo->commit();

                return $newArticleId;
            }

            catch (Throwable $e){
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    }
