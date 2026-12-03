<?php

namespace App\Search;

/**
 * Pure indexing: turns an article's title, tags and body into passages and
 * per-term frequencies. No database access, so it is testable on its own.
 * Section headings count as body text.
 */
final class Indexer
{
    public function __construct(
        private readonly Analyzer $analyzer,
        private readonly ArticleParser $parser,
    ) {}

    /** @param  list<string>  $tags */
    public function build(string $title, string $body, array $tags = []): IndexedDocument
    {
        $passages = $this->parser->parse($body);

        $terms = [];
        $add = function (string $text, string $field) use (&$terms): int {
            $count = 0;
            foreach ($this->analyzer->termFrequencies($text) as $term => $tf) {
                $terms[$term] ??= ['title_tf' => 0, 'tag_tf' => 0, 'body_tf' => 0];
                $terms[$term][$field] += $tf;
                $count += $tf;
            }

            return $count;
        };

        $add($title, 'title_tf');
        foreach ($tags as $tag) {
            $add($tag, 'tag_tf');
        }

        $bodyLength = 0;
        $seenHeadings = [];
        foreach ($passages as $passage) {
            if (! isset($seenHeadings[$passage->sectionAnchor])) {
                $seenHeadings[$passage->sectionAnchor] = true;
                $bodyLength += $add($passage->sectionHeading, 'body_tf');
            }
            $bodyLength += $add($passage->text, 'body_tf');
        }

        return new IndexedDocument($passages, $terms, $bodyLength);
    }
}
