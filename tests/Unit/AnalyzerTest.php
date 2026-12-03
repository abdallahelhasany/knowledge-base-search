<?php

namespace Tests\Unit;

use App\Search\Analyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AnalyzerTest extends TestCase
{
    #[DataProvider('equivalentForms')]
    public function test_variants_share_a_stem(string $a, string $b): void
    {
        $analyzer = new Analyzer;

        $this->assertSame($analyzer->stem($analyzer->fold($a)), $analyzer->stem($analyzer->fold($b)));
    }

    public static function equivalentForms(): array
    {
        return [
            'plural' => ['invoices', 'invoice'],
            'case' => ['Refund', 'refund'],
            'y to ies' => ['queries', 'query'],
            'ing' => ['billing', 'bill'],
            'ed' => ['charged', 'charge'],
            'ied' => ['retried', 'retries'],
            'doubled consonant' => ['resetting', 'reset'],
            'possessive' => ["company's", 'companys'],
            'cards' => ['cards', 'card'],
        ];
    }

    public function test_stop_words_are_not_indexed_but_stay_in_the_phrase_sequence(): void
    {
        $analyzer = new Analyzer;

        $this->assertSame(['refund', 'window'], $analyzer->terms('The refund window'));
        $this->assertSame(['the', 'refund', 'window'], $analyzer->sequence('The refund window'));
    }

    public function test_term_frequencies_count_repeats_after_folding(): void
    {
        $this->assertSame(['webhook' => 3], (new Analyzer)->termFrequencies('Webhook webhooks WEBHOOK'));
    }

    public function test_tokens_keep_byte_offsets_for_highlighting(): void
    {
        $tokens = (new Analyzer)->tokenize('Pay now, زائر');

        $this->assertSame('Pay', $tokens[0]['raw']);
        $this->assertSame(0, $tokens[0]['start']);
        $this->assertSame('زائر', $tokens[2]['raw']);
    }
}
