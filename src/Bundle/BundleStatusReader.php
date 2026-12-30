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

namespace App\Bundle;

use App\Entity\Bundle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Bundle Status Reader.
 *
 * Asks the public API of Packagist and GitHub about a bundle, without account: GitHub accepts 60 requests an hour from an
 * address, one by bundle here.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class BundleStatusReader
{
  /**
   * Seconds without answer.
   */
  private const int TIMEOUT = 10;

  /**
   * BundleStatusReader constructor
   *
   * @param HttpClientInterface $httpClient
   * @param string              $branch
   */
  public function __construct(
    private HttpClientInterface $httpClient,
    #[Autowire('%app.bundles.branch%')] private string $branch,
  ) {
  }

  /**
   * requestPackage
   * The request is sent at once: ask for every bundle, then read the answers.
   *
   * @param Bundle $bundle
   *
   * @return ResponseInterface|null null without Composer package
   */
  public function requestPackage(Bundle $bundle): ?ResponseInterface
  {
    $package = (string) $bundle->getPackage();

    return 1 === preg_match('#^[a-z0-9][a-z0-9._-]*/[a-z0-9][a-z0-9._-]*$#D', $package)
      ? $this->httpClient->request('GET', \sprintf('https://packagist.org/packages/%s.json', $package), ['timeout' => self::TIMEOUT])
      : null;
  }

  /**
   * requestBuild
   *
   * @param Bundle $bundle
   *
   * @return ResponseInterface|null null without repository on GitHub
   */
  public function requestBuild(Bundle $bundle): ?ResponseInterface
  {
    return 1 === preg_match('#^https://github\.com/(\w[\w-]*/\w[\w.-]*?)(?:\.git)?/?$#D', (string) $bundle->getRepositoryUrl(), $matches)
      ? $this->httpClient->request('GET', \sprintf('https://api.github.com/repos/%s/actions/workflows/ci.yml/runs', $matches[1]), [
        'query' => ['branch' => $this->branch, 'status' => 'completed', 'per_page' => 1],
        'headers' => ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'austral.dev'],
        'timeout' => self::TIMEOUT,
      ])
      : null;
  }

  /**
   * readPackage
   *
   * @param ResponseInterface $response
   *
   * @return array{version: string, php: string|null, symfony: string|null, license: string|null, downloads: int|null}|null null when the branch is not published
   *
   * @throws ExceptionInterface when Packagist does not answer
   */
  public function readPackage(ResponseInterface $response): ?array
  {
    $package = $response->toArray()['package'] ?? [];
    $version = $this->version(array_map(strval(...), array_keys($package['versions'] ?? [])));
    if (null === $version)
    {
      return null;
    }
    $definition = $package['versions'][$version];
    $symfony = array_filter($definition['require'] ?? [], static fn (string $name): bool => 1 === preg_match('#^symfony/(?!polyfill|flex|.*-contracts$|.*-bundle$)#', $name) || 'symfony/framework-bundle' === $name, \ARRAY_FILTER_USE_KEY);

    return [
      'version' => $version,
      'php' => $this->lowest($definition['require']['php'] ?? null),
      'symfony' => $this->lowest($symfony['symfony/framework-bundle'] ?? array_values($symfony)[0] ?? null),
      'license' => $definition['license'][0] ?? null,
      'downloads' => $package['downloads']['total'] ?? null,
    ];
  }

  /**
   * readBuild
   *
   * @param ResponseInterface $response
   *
   * @return array{isSuccessful: bool, url: string|null}|null null without build
   *
   * @throws ExceptionInterface when GitHub does not answer
   */
  public function readBuild(ResponseInterface $response): ?array
  {
    $run = $response->toArray()['workflow_runs'][0] ?? null;

    // Cancelled by a more recent one, skipped: it says nothing of the code
    return \in_array($run['conclusion'] ?? null, ['success', 'failure', 'timed_out', 'startup_failure'], true)
      ? ['isSuccessful' => 'success' === $run['conclusion'], 'url' => $run['html_url'] ?? null]
      : null;
  }

  /**
   * version
   *
   * @param list<string> $versions
   *
   * @return string|null the last release of the branch, else the branch
   */
  private function version(array $versions): ?string
  {
    $major = strstr($this->branch, '.', true).'.';
    $releases = array_filter($versions, static fn (string $version): bool => str_starts_with(ltrim($version, 'v'), $major) && 1 === preg_match('/^v?\d+(\.\d+)+$/', $version));
    usort($releases, static fn (string $first, string $second): int => version_compare(ltrim($second, 'v'), ltrim($first, 'v')));
    $development = $this->branch.'-dev';

    return $releases[0] ?? (\in_array($development, $versions, true) ? $development : null);
  }

  /**
   * lowest
   *
   * @param string|null $constraint a constraint of Composer
   *
   * @return string|null its first version: 8.4 for ">=8.4 <9.0"
   */
  private function lowest(?string $constraint): ?string
  {
    return 1 === preg_match('/\d+(?:\.\d+)?/', (string) $constraint, $matches) ? $matches[0] : null;
  }
}
