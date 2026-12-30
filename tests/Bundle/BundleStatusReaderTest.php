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

namespace App\Tests\Bundle;

use App\Bundle\BundleStatusReader;
use App\Entity\Bundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * What is read of the answers of Packagist and GitHub.
 */
#[CoversClass(BundleStatusReader::class)]
final class BundleStatusReaderTest extends TestCase
{
  /**
   * testTheVersion
   *
   * @param list<string> $versions
   * @param string|null  $expected
   *
   * @return void
   */
  #[DataProvider('versions')]
  public function testTheVersion(array $versions, ?string $expected): void
  {
    $reader = new BundleStatusReader(new MockHttpClient(new JsonMockResponse(['package' => ['versions' => array_fill_keys($versions, [])]])), '4.x');
    $package = $reader->readPackage($this->request($reader));

    self::assertSame($expected, $package['version'] ?? null);
  }

  /**
   * versions
   *
   * @return iterable<string, array{list<string>, string|null}>
   */
  public static function versions(): iterable
  {
    yield 'only the branch' => [['4.x-dev', '3.1.10', '3.1.9'], '4.x-dev'];
    yield 'the last release' => [['4.x-dev', 'v4.0.2', 'v4.0.10', '3.1.10'], 'v4.0.10'];
    yield 'not a release candidate' => [['4.x-dev', '4.0.0-RC1'], '4.x-dev'];
    yield 'not the branch 40' => [['40.0.0', '3.1.10'], null];
  }

  /**
   * testTheRequirements
   *
   * @return void
   */
  public function testTheRequirements(): void
  {
    $reader = new BundleStatusReader(new MockHttpClient(new JsonMockResponse(['package' => [
      'downloads' => ['total' => 2469],
      'versions' => ['4.x-dev' => ['license' => ['MIT'], 'require' => ['php' => '>=8.4 <9.0', 'symfony/event-dispatcher-contracts' => '^3.5', 'symfony/polyfill-intl-icu' => '^1.30', 'symfony/yaml' => '^7.4']]],
    ]])), '4.x');

    self::assertSame(['version' => '4.x-dev', 'php' => '8.4', 'symfony' => '7.4', 'license' => 'MIT', 'downloads' => 2469], $reader->readPackage($this->request($reader)));
  }

  /**
   * testTheBuild
   *
   * @param string|null $conclusion
   * @param bool|null   $expected
   *
   * @return void
   */
  #[DataProvider('builds')]
  public function testTheBuild(?string $conclusion, ?bool $expected): void
  {
    $client = new MockHttpClient(new JsonMockResponse(['workflow_runs' => null !== $conclusion ? [['conclusion' => $conclusion, 'html_url' => 'https://github.com/run']] : []]));
    $reader = new BundleStatusReader($client, '4.x');
    $response = $reader->requestBuild(new Bundle()->setRepositoryUrl('https://github.com/austral-project/list-bundle.git'));

    self::assertNotNull($response);
    self::assertSame($expected, $reader->readBuild($response)['isSuccessful'] ?? null);
    self::assertStringStartsWith('https://api.github.com/repos/austral-project/list-bundle/actions/workflows/ci.yml/runs?branch=4.x', $response->getInfo('url'));
  }

  /**
   * builds
   *
   * @return iterable<string, array{string|null, bool|null}>
   */
  public static function builds(): iterable
  {
    yield 'success' => ['success', true];
    yield 'failure' => ['failure', false];
    yield 'cancelled: not known' => ['cancelled', null];
    yield 'no build' => [null, null];
  }

  /**
   * testWithoutPackageNorRepository
   * An address typed in the back office never leads the server elsewhere.
   *
   * @return void
   */
  public function testWithoutPackageNorRepository(): void
  {
    $client = new MockHttpClient();
    $reader = new BundleStatusReader($client, '4.x');
    foreach ([[null, null], ['', ''], ['../search', 'https://example.com/austral-project/list-bundle'], ['austral', 'https://github.com/austral-project']] as [$package, $repository])
    {
      $bundle = new Bundle()->setPackage($package)->setRepositoryUrl($repository);
      self::assertNull($reader->requestPackage($bundle));
      self::assertNull($reader->requestBuild($bundle));
    }
    self::assertSame(0, $client->getRequestsCount());
  }

  /**
   * testAnError
   *
   * @return void
   */
  public function testAnError(): void
  {
    $reader = new BundleStatusReader(new MockHttpClient(new JsonMockResponse(['message' => 'rate limit'], ['http_code' => 403])), '4.x');
    $this->expectException(ExceptionInterface::class);

    $reader->readPackage($this->request($reader));
  }

  /**
   * request
   *
   * @param BundleStatusReader $reader
   *
   * @return ResponseInterface
   */
  private function request(BundleStatusReader $reader): ResponseInterface
  {
    $response = $reader->requestPackage(new Bundle()->setPackage('austral/list-bundle'));
    self::assertNotNull($response);

    return $response;
  }
}
