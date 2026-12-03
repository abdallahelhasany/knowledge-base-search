<?php

namespace App\Search;

use Illuminate\Support\Str;

/**
 * Splits an article body into addressable passages.
 *
 * Body format (plain text with a tiny markdown subset):
 *   "## Heading" / "### Heading"  starts a section
 *   blank line                    separates paragraphs
 *   lines starting "- " or "1. "  form one list passage
 *   ``` fenced block ```          one code passage
 *
 * Text before the first heading belongs to the "Overview" section. Every
 * passage gets a stable anchor of the form "{section}-p{n}" that the article
 * page uses as its element id, so a citation can point at it.
 */
final class ArticleParser
{
    /** @return list<ParsedPassage> */
    public function parse(string $body): array
    {
        $lines = preg_split('/\R/u', str_replace("\t", '    ', $body)) ?: [];

        $passages = [];
        $usedAnchors = [];
        $sectionAnchors = [];
        $section = ['heading' => 'Overview', 'level' => 2, 'anchor' => 'overview', 'count' => 0];
        $sectionAnchors['overview'] = true;

        $buffer = [];
        $bufferKind = 'paragraph';
        $inFence = false;
        $position = 0;

        $flush = function () use (&$buffer, &$bufferKind, &$passages, &$section, &$position, &$usedAnchors) {
            if ($buffer === []) {
                return;
            }

            $text = $bufferKind === 'code'
                ? rtrim(implode("\n", $buffer))
                : trim(implode($bufferKind === 'list' ? "\n" : ' ', array_map('trim', $buffer)));

            $buffer = [];
            $kind = $bufferKind;
            $bufferKind = 'paragraph';

            if (trim($text) === '') {
                return;
            }

            $section['count']++;
            $anchor = $section['anchor'].'-p'.$section['count'];
            while (isset($usedAnchors[$anchor])) {
                $anchor .= 'x';
            }
            $usedAnchors[$anchor] = true;

            $passages[] = new ParsedPassage(
                position: $position++,
                sectionAnchor: $section['anchor'],
                sectionHeading: $section['heading'],
                sectionLevel: $section['level'],
                anchor: $anchor,
                kind: $kind,
                text: $text,
            );
        };

        foreach ($lines as $line) {
            if (preg_match('/^```/', trim($line))) {
                if ($inFence) {
                    $flush();
                    $inFence = false;
                } else {
                    $flush();
                    $inFence = true;
                    $bufferKind = 'code';
                }

                continue;
            }

            if ($inFence) {
                $buffer[] = $line;

                continue;
            }

            if (preg_match('/^(#{2,3})\s+(.+?)\s*#*$/u', trim($line), $m)) {
                $flush();
                $heading = trim($m[2]);
                $anchor = Str::slug($heading) ?: 'section-'.(count($sectionAnchors) + 1);
                $base = $anchor;
                $n = 2;
                while (isset($sectionAnchors[$anchor])) {
                    $anchor = $base.'-'.$n++;
                }
                $sectionAnchors[$anchor] = true;
                $section = ['heading' => $heading, 'level' => strlen($m[1]), 'anchor' => $anchor, 'count' => 0];

                continue;
            }

            if (trim($line) === '') {
                $flush();

                continue;
            }

            $isListLine = (bool) preg_match('/^\s*(?:-|\*|\d+[.)])\s+/u', $line);
            if ($isListLine && $bufferKind !== 'list') {
                $flush();
                $bufferKind = 'list';
            } elseif (! $isListLine && $bufferKind === 'list') {
                $flush();
            }

            $buffer[] = $bufferKind === 'list' ? preg_replace('/^\s*(?:-|\*|\d+[.)])\s+/u', '', $line) : $line;
        }

        $flush();

        return $passages;
    }
}
