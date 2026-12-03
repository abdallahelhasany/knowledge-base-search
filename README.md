# Knowledge Base Search with Citations

Full-text search over a knowledge base of articles. It is a search product, not a chatbot: a query returns ranked
results, each with a relevance score, a highlighted snippet, and a **citation** that links to the exact section and
paragraph where the match occurred. The article page opens scrolled to that passage and highlights it.

Built by Abdallah Elhasany | عبدالله الحسني. Laravel 13, PHP 8.3, sqlite for the demo, MySQL-compatible migrations.

![Search results](docs/screenshots/02-search-refund-window.png)
![Article opened at the cited passage](docs/screenshots/06-article-cited-passage.png)

## What it does

- Ranked full-text search with a real relevance score (TF-IDF family, BM25 style), not `LIKE`.
- A title match is weighted above a body match, a tag match sits in between.
- Highlighted snippets: the sentence that matches the most query words, padded with neighbouring sentences, never
  cut in the middle of a word.
- Phrase search with quotes: `"refund window"` matches only those words adjacent and in order.
- Field filters: category, tag, author. They combine with the query, and the facet counts show what each filter would leave.
- Passage-level citations. Every result links to `/articles/{slug}?q=...&hl={anchor}#{anchor}`. Each section has an
  id (`#refund-window`) and every paragraph, list or code block has its own (`#refund-window-p1`).
- Search analytics: most frequent queries, zero-result queries (the gaps to write for), a zero-result rate, the most
  surfaced articles, and per article "found via these searches" with best rank and clicks.
- Article management with policies: authors edit their own articles, admins edit all. Saving re-indexes in one transaction.
- JSON endpoint: `GET /api/search?q=...` returns score, snippet and citation per result.

## How the search works

Everything lives in `app/Search`. The pure classes have no database or HTTP dependency and are unit tested.

| Class | Job |
|---|---|
| `Analyzer` | Tokenising, case folding, stop words, light stemmer |
| `ArticleParser` | Splits a body into sections and passages with stable anchors |
| `Indexer` | Title, tags and body into per-term frequencies (pure) |
| `Ranker` | Scores documents (pure arithmetic) |
| `QueryParser` | Free terms plus quoted phrases |
| `PhraseMatcher` | Verifies a phrase occurs verbatim |
| `SnippetBuilder`, `Highlighter` | Excerpt and `<mark>` highlighting, HTML-escaped |
| `SearchService` | Orchestrates match, phrase check, rank, filter, snippets, citations, logging |
| `SearchAnalytics` | Read queries over the search log |

The index is two ordinary tables, so the query path is plain SQL that behaves the same on sqlite and MySQL:

- `article_terms(article_id, term, title_tf, tag_tf, body_tf)` is the inverted index at article level.
- `passages(article_id, position, section_anchor, section_heading, anchor, kind, text)` holds the citable units.

### Ranking

```
idf(t)      = ln(1 + (N - df + 0.5) / (df + 0.5))
body(t,d)   = idf * tf*(k1+1) / (tf + k1*(1 - b + b*len/avgLen))     k1 = 1.2, b = 0.75
title(t,d)  = idf * 3.0 * tf*(k1+1) / (tf + k1)
tag(t,d)    = idf * 1.5 * tf*(k1+1) / (tf + k1)
score(d)    = sum over query terms of body + title + tag
```

A term that appears in few articles counts for more (idf). Repeating a word helps with diminishing returns. A shorter
article beats a longer one with the same frequency. One title match is worth three saturated body matches, so it beats any
number of body mentions of the same word. Ties break on article id so ordering is deterministic. The passage cited for a
result is the passage with the best idf-weighted frequency (plus a large bonus when it contains a searched phrase).

### What is supported

- Case folding, Unicode word splitting, apostrophes folded (`don't` is `dont`), combining marks removed (Arabic diacritics).
- Stemming: plurals (`invoices`, `queries`), `-ing`, `-ed`, `-ied` and a trailing silent `e`, so `charge`, `charges`,
  `charged`, `charging` meet. It is a light English stemmer, not Porter: irregular forms (`ran`, `children`) do not match.
- A small English stop-word list. Stop words are ignored in free terms but kept inside quoted phrases.
- Other scripts are matched exactly after case folding, without stemming.
- All free terms and all phrases must match (AND). Only published articles are searchable.
- Not supported: fuzzy matching, synonyms, `-exclusion`, OR.

### Scaling notes

Matching reads one indexed table (`article_terms.term`). Phrase verification and snippets run in PHP only over the
articles that already match every term. For a corpus of tens of thousands of articles the next step would be MySQL
`FULLTEXT` or a search server behind the same `SearchService`.

## Run it

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm ci && npm run build      # compiled stylesheet, no CDN
php artisan serve
```

Demo accounts (password `password`): `sara@example.test` (admin), `omar@example.test`, `hana@example.test` (authors).
The seeder loads 14 articles for a fictional hosting product. Try `refund window`, `"refund window"`, `webhook retries`,
`credit cards`, and a gap such as `dark mode`.

```bash
php artisan test          # 86 tests
php artisan kb:reindex    # rebuild passages and the index (idempotent), or --article=ID
```

For MySQL set `DB_CONNECTION=mysql` and the usual `DB_*` variables. The migrations use only portable column types.

## Pages

| URL | Purpose |
|---|---|
| `/` | Search box, categories, popular searches |
| `/search?q=&category=&tag=&author=` | Ranked results with facets |
| `/articles/{slug}?hl={anchor}` | Article, cited passage highlighted |
| `/api/search?q=` | JSON results with citations |
| `/admin/articles` | Create, edit, delete (own articles, or all for admins) |
| `/admin/articles/{id}/searches` | Found via these searches (owner or admin) |
| `/admin/analytics` | Frequent queries, zero-result queries, reach (admin) |

## Article format

Plain text with a small markdown subset: `## Heading` and `### Heading` start sections, a blank line separates
paragraphs, `- item` lines form one list passage, and a fenced block is one code passage. Text before the first heading
belongs to an "Overview" section. Each paragraph, list and code block is one citable passage.

## Tests

`tests/Unit` covers the analyzer, parser, ranker (with explicit fixtures for ordering), snippet builder and phrase
matcher without touching the database. `tests/Feature` covers ranking through the real stack, phrase search, snippets,
citations and the cited article page, filters and facets, zero-result recording, analytics, policies and validation.
