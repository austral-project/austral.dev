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
use App\Entity\BundleStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Bundle Status Updater.
 *
 * Keeps what Packagist and GitHub say of each bundle (BundleStatusReader). Without answer, the last status known stays.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class BundleStatusUpdater
{
  /**
   * BundleStatusUpdater constructor
   *
   * @param EntityManagerInterface $entityManager
   * @param BundleStatusReader     $reader
   */
  public function __construct(
    private EntityManagerInterface $entityManager,
    private BundleStatusReader $reader,
  ) {
  }

  /**
   * update
   *
   * @return array{statuses: list<BundleStatus>, errors: list<string>}
   */
  public function update(): array
  {
    $bundles = $this->entityManager->getRepository(Bundle::class)->selectDocuments();
    $known = $this->entityManager->getRepository(BundleStatus::class)->findAll();
    $known = array_combine(array_map(static fn (BundleStatus $status): string => $status->getKeyname(), $known), $known);
    // Every request leaves before the first answer is read
    $requests = array_map(fn (Bundle $bundle): array => [$this->reader->requestPackage($bundle), $this->reader->requestBuild($bundle)], $bundles);
    $statuses = $errors = [];
    foreach ($bundles as $index => $bundle)
    {
      $keyname = (string) $bundle->getKeyname();
      $status = $known[$keyname] ?? new BundleStatus($keyname);
      unset($known[$keyname]);
      [$package, $build] = $requests[$index];
      foreach ([fn () => $this->readPackage($status, $package), fn () => $this->readBuild($status, $build)] as $read)
      {
        try
        {
          $read();
        }
        catch (ExceptionInterface $exception)
        {
          $errors[] = $keyname.': '.$exception->getMessage();
        }
      }
      $this->entityManager->persist($status);
      $statuses[] = $status;
    }
    // The bundles deleted
    array_walk($known, $this->entityManager->remove(...));
    $this->entityManager->flush();

    return ['statuses' => $statuses, 'errors' => $errors];
  }

  /**
   * readPackage
   *
   * @param BundleStatus           $status
   * @param ResponseInterface|null $response
   *
   * @return void
   *
   * @throws ExceptionInterface
   */
  private function readPackage(BundleStatus $status, ?ResponseInterface $response): void
  {
    $package = null !== $response ? $this->reader->readPackage($response) : null;
    $status->setVersion($package['version'] ?? null)
      ->setPhpVersion($package['php'] ?? null)
      ->setSymfonyVersion($package['symfony'] ?? null)
      ->setLicense($package['license'] ?? null)
      ->setDownloads($package['downloads'] ?? null);
  }

  /**
   * readBuild
   *
   * @param BundleStatus           $status
   * @param ResponseInterface|null $response
   *
   * @return void
   *
   * @throws ExceptionInterface
   */
  private function readBuild(BundleStatus $status, ?ResponseInterface $response): void
  {
    $build = null !== $response ? $this->reader->readBuild($response) : null;
    $status->setIsBuildSuccessful($build['isSuccessful'] ?? null)->setBuildUrl($build['url'] ?? null);
  }
}
