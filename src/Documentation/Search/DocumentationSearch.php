<?php

/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Documentation\Search;

/**
 * Documentation Search.
 *
 * The sections that have all the words of a query, in their title, the one of their page or their text; the case, the
 * accents and the plural do not matter. A word found in a title counts more than in a text. When no section has all the
 * words, the ones that have the most of them are given.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class DocumentationSearch
{
  /**
   * Number of characters of a query, the others are ignored.
   */
  public const int MAX_LENGTH = 100;

  /**
   * Number of characters of the shortest query.
   */
  public const int MIN_LENGTH = 2;

  /**
   * Maximum number of results of one page: the others leave room for the other pages.
   */
  private const int MAX_BY_PAGE = 3;

  /**
   * Number of characters of an excerpt.
   */
  private const int EXCERPT_LENGTH = 160;

  /**
   * Letters without accent, one character for one character: the positions are the same in the original text.
   */
  private const array LETTERS = [
    'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
    'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
    'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', '’' => "'",
  ];

  /**
   * DocumentationSearch constructor
   *
   * @param SearchIndex $searchIndex
   */
  public function __construct(private SearchIndex $searchIndex)
  {
  }

  /**
   * search
   *
   * @param string $query
   * @param int    $limit
   *
   * @return list<SearchResult> the best ones first
   *
   * @throws \JsonException
   */
  public function search(string $query, int $limit = 20): array
  {
    $query = $this->normalize(trim(mb_substr($query, 0, self::MAX_LENGTH)));
    if (mb_strlen($query) < self::MIN_LENGTH)
    {
      return [];
    }
    // The words are searched inside the others: without its "s", a plural is found too
    $words = array_map(static fn (string $word): string => preg_replace('/(?<=\p{L}{3})s$/u', '', $word) ?? $word, preg_split('/\s+/u', $query, flags: \PREG_SPLIT_NO_EMPTY) ?: []);
    $words = array_values(array_unique($words));
    $found = [];
    $wordCount = 1;
    foreach ($this->searchIndex->sections() as $section)
    {
      [$score, $count] = $this->score($section, $words, $query);
      if ($score > 0 && $count >= $wordCount)
      {
        $found = $count > $wordCount ? [] : $found;
        $wordCount = $count;
        $found[] = [$score, $section];
      }
    }
    usort($found, static fn (array $a, array $b): int => $b[0] <=> $a[0]);

    $results = $countByPage = [];
    foreach ($found as [, $section])
    {
      $page = strtok($section['path'], '#');
      $countByPage[$page] = ($countByPage[$page] ?? 0) + 1;
      if ($countByPage[$page] > self::MAX_BY_PAGE)
      {
        continue;
      }
      $results[] = new SearchResult($section['path'], $section['folder'], $section['title'], $section['heading'], $this->excerpt($section['text'], $words));
      if (\count($results) === $limit)
      {
        break;
      }
    }

    return $results;
  }

  /**
   * score
   *
   * @param array{path: string, folder: string, title: string, heading: string|null, text: string} $section
   * @param list<string>                                                                             $words
   * @param string                                                                                   $query
   *
   * @return array{int, int} score and number of words found
   */
  private function score(array $section, array $words, string $query): array
  {
    // The title of a page counts for its first section: the others are found by their own title or text
    $weights = null === $section['heading']
      ? [[$section['title'], 40], [$section['folder'], 15], [$section['text'], 2]]
      : [[$section['heading'], 25], [$section['title'], 5], [$section['folder'], 5], [$section['text'], 2]];
    $weights = array_map(fn (array $weight): array => [$this->normalize($weight[0]), $weight[1]], $weights);
    $score = $count = 0;
    foreach ($words as $word)
    {
      $wordScore = 0;
      foreach ($weights as [$text, $weight])
      {
        $wordScore += str_contains($text, $word) ? $weight : 0;
      }
      $score += $wordScore;
      $count += 0 < $wordScore ? 1 : 0;
    }
    [$title, $weight] = $weights[0];

    // A section whose own words are only in the titles of its page tells nothing more than the page
    $score = match (true)
    {
      $title === $query => $score + 100,
      str_starts_with($title, $query) => $score + $weight,
      null !== $section['heading'] && !$this->hasOneOf($title.' '.$this->normalize($section['text']), $words) => 0,
      default => $score,
    };

    return [$score, $count];
  }

  /**
   * hasOneOf
   *
   * @param string       $text
   * @param list<string> $words
   *
   * @return bool
   */
  private function hasOneOf(string $text, array $words): bool
  {
    return array_any($words, static fn (string $word): bool => str_contains($text, $word));
  }

  /**
   * excerpt
   * The text around the first word found, cut in parts: the words found and the others.
   *
   * @param string       $text
   * @param list<string> $words
   *
   * @return list<array{text: string, isMatch: bool}>
   */
  private function excerpt(string $text, array $words): array
  {
    $normalized = $this->normalize($text);
    $positions = array_filter(array_map(static fn (string $word): int|false => mb_strpos($normalized, $word), $words), \is_int(...));
    $start = max(0, ([] !== $positions ? min($positions) : 0) - 40);
    if ($start > 0)
    {
      // From the start of a word
      $space = mb_strpos($text, ' ', $start);
      $start = \is_int($space) && $space < $start + 20 ? $space + 1 : $start;
    }
    $text = mb_substr($text, $start, self::EXCERPT_LENGTH).($start + self::EXCERPT_LENGTH < mb_strlen($text) ? '…' : '');
    $pattern = '/'.implode('|', array_map(static fn (string $word): string => preg_quote($word, '/'), $words)).'/u';
    $parts = [];
    $offset = 0;
    foreach (preg_split($pattern, $this->normalize($text), flags: \PREG_SPLIT_OFFSET_CAPTURE) ?: [] as $index => [$part, $bytes])
    {
      $position = mb_strlen(substr($this->normalize($text), 0, $bytes));
      if ($index > 0 && $position > $offset)
      {
        $parts[] = ['text' => mb_substr($text, $offset, $position - $offset), 'isMatch' => true];
      }
      if ('' !== $part)
      {
        $parts[] = ['text' => mb_substr($text, $position, mb_strlen($part)), 'isMatch' => false];
      }
      $offset = $position + mb_strlen($part);
    }

    return $start > 0 ? [['text' => '…', 'isMatch' => false], ...$parts] : $parts;
  }

  /**
   * normalize
   *
   * @param string $text
   *
   * @return string
   */
  private function normalize(string $text): string
  {
    return strtr(mb_strtolower($text), self::LETTERS);
  }
}
