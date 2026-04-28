<?php

namespace staabm\PHPStanTodoBy\utils;

use PhpParser\Comment;
use PhpParser\Node;
use PHPStan\Node\VirtualNode;
use RuntimeException;

use function count;
use function spl_object_id;

final class CommentMatcher
{
    /**
     * @return iterable<Comment, array<mixed>>
     */
    public static function matchComments(Node $node, string $pattern): iterable
    {
        if (
            $node instanceof Node\Stmt\InlineHTML
            || $node instanceof Node\Name
            || $node instanceof Node\Identifier
        ) {
            // prevent unnecessary work / reduce memory consumption
            return [];
        }

        if ($node instanceof VirtualNode || $node instanceof Node\MatchArm) {
            // prevent duplicate errors
            return [];
        }

        if ($node instanceof Node\Expr\Match_) {
            $comments = self::collectMatchComments($node);
        } elseif ($node instanceof Node\Expr) {
            // prevent duplicate errors
            return [];
        } else {
            $comments = $node->getComments();
        }

        foreach ($comments as $comment) {
            $text = $comment->getText();

            /**
             * PHP doc comments have the entire multi-line comment as the text.
             * Since this could potentially contain multiple "todo" comments, we need to check all lines.
             * This works for single line comments as well.
             *
             * PREG_OFFSET_CAPTURE: Track where each "todo" comment starts within the whole comment text.
             * PREG_SET_ORDER: Make each value of $matches be structured the same as if from preg_match().
             */
            if (
                false === preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)
                || 0 === count($matches)
            ) {
                if (PREG_NO_ERROR !== preg_last_error()) {
                    throw new RuntimeException('Error in PCRE: '. preg_last_error_msg());
                }

                continue;
            }

            yield $comment => $matches;
        }
    }

    /**
     * @return list<Comment>
     */
    private static function collectMatchComments(Node\Expr\Match_ $node): array
    {
        $comments = [];
        $seen = [];

        self::appendComments($comments, $seen, $node->getComments());
        foreach ($node->arms as $arm) {
            self::appendComments($comments, $seen, $arm->getComments());
            foreach ($arm->conds as $cond) {
                self::appendComments($comments, $seen, $cond->getComments());
            }
            self::appendComments($comments, $seen, $arm->body->getComments());
        }

        return $comments;
    }

    /**
     * @param iterable<Comment> $comments
     * @param list<Comment>     $collectedComments
     * @param array<int, true>  $seen
     */
    private static function appendComments(array &$collectedComments, array &$seen, iterable $comments): void
    {
        foreach ($comments as $comment) {
            $commentId = spl_object_id($comment);
            if (isset($seen[$commentId])) {
                continue;
            }

            $seen[$commentId] = true;
            $collectedComments[] = $comment;
        }
    }
}
