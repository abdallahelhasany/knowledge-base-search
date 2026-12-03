<?php

namespace Tests\Unit;

use App\Search\ArticleParser;
use PHPUnit\Framework\TestCase;

class ArticleParserTest extends TestCase
{
    public function test_it_splits_sections_paragraphs_lists_and_code_with_stable_anchors(): void
    {
        $body = <<<'TXT'
Intro paragraph.

## Refund window

First paragraph.

Second paragraph.

- one
- two

```
curl -X POST /x
```

### Sub section

Deep text.
TXT;

        $passages = (new ArticleParser)->parse($body);

        $this->assertSame(
            ['overview-p1', 'refund-window-p1', 'refund-window-p2', 'refund-window-p3', 'refund-window-p4', 'sub-section-p1'],
            array_map(fn ($p) => $p->anchor, $passages),
        );
        $this->assertSame(['paragraph', 'paragraph', 'paragraph', 'list', 'code', 'paragraph'], array_map(fn ($p) => $p->kind, $passages));
        $this->assertSame("one\ntwo", $passages[3]->text);
        $this->assertSame('Overview', $passages[0]->sectionHeading);
        $this->assertSame(3, $passages[5]->sectionLevel);
        $this->assertSame(range(0, 5), array_map(fn ($p) => $p->position, $passages));
    }

    public function test_duplicate_headings_get_unique_anchors(): void
    {
        $passages = (new ArticleParser)->parse("## Setup\n\nA.\n\n## Setup\n\nB.");

        $this->assertSame(['setup-p1', 'setup-2-p1'], array_map(fn ($p) => $p->anchor, $passages));
    }

    public function test_wrapped_lines_join_into_one_paragraph_and_blank_input_yields_nothing(): void
    {
        $parser = new ArticleParser;

        $this->assertSame('one two three', $parser->parse("one\ntwo\nthree")[0]->text);
        $this->assertSame([], $parser->parse("  \n\n  "));
    }

    public function test_non_latin_headings_get_a_fallback_anchor(): void
    {
        $passages = (new ArticleParser)->parse("## استرداد\n\nنص.");

        $this->assertNotSame('', $passages[0]->sectionAnchor);
        $this->assertStringEndsWith('-p1', $passages[0]->anchor);
    }
}
