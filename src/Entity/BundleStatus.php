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

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Bundle Status Entity.
 *
 * What GitHub and Packagist say of a bundle: its last build, its version... Written by app:bundles:refresh, never in the
 * back office. It has its own table: a bundle and its documentation do not change with the number of installations.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_bundle_status')]
#[ORM\Entity]
class BundleStatus
{
  /**
   * @var string key of the bundle
   */
  #[ORM\Id]
  #[ORM\Column(name: 'keyname', type: 'string', length: 128)]
  private string $keyname;

  /**
   * @var string|null version on Packagist: the last release of the branch 4.x, or this branch
   */
  #[ORM\Column(type: 'string', length: 64, nullable: true)]
  private ?string $version = null;

  /**
   * @var string|null lowest version of PHP
   */
  #[ORM\Column(name: 'php_version', type: 'string', length: 32, nullable: true)]
  private ?string $phpVersion = null;

  /**
   * @var string|null lowest version of Symfony, null for a package that does not need it
   */
  #[ORM\Column(name: 'symfony_version', type: 'string', length: 32, nullable: true)]
  private ?string $symfonyVersion = null;

  /**
   * @var string|null
   */
  #[ORM\Column(type: 'string', length: 64, nullable: true)]
  private ?string $license = null;

  /**
   * @var int|null installations since the first version
   */
  #[ORM\Column(type: 'integer', nullable: true)]
  private ?int $downloads = null;

  /**
   * @var bool|null last build of the branch 4.x, null when it is not known
   */
  #[ORM\Column(name: 'is_build_successful', type: 'boolean', nullable: true)]
  private ?bool $isBuildSuccessful = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'build_url', type: 'string', length: 255, nullable: true)]
  private ?string $buildUrl = null;

  /**
   * BundleStatus constructor
   *
   * @param string $keyname
   */
  public function __construct(string $keyname)
  {
    $this->keyname = $keyname;
  }

  /**
   * getKeyname
   *
   * @return string
   */
  public function getKeyname(): string
  {
    return $this->keyname;
  }

  /**
   * getVersion
   *
   * @return string|null version on Packagist: the last release of the branch 4.x, or this branch
   */
  public function getVersion(): ?string
  {
    return $this->version;
  }

  /**
   * setVersion
   *
   * @param string|null $version
   *
   * @return $this
   */
  public function setVersion(?string $version): static
  {
    $this->version = $version;

    return $this;
  }

  /**
   * getPhpVersion
   *
   * @return string|null lowest version of PHP
   */
  public function getPhpVersion(): ?string
  {
    return $this->phpVersion;
  }

  /**
   * setPhpVersion
   *
   * @param string|null $phpVersion
   *
   * @return $this
   */
  public function setPhpVersion(?string $phpVersion): static
  {
    $this->phpVersion = $phpVersion;

    return $this;
  }

  /**
   * getSymfonyVersion
   *
   * @return string|null lowest version of Symfony, null for a package that does not need it
   */
  public function getSymfonyVersion(): ?string
  {
    return $this->symfonyVersion;
  }

  /**
   * setSymfonyVersion
   *
   * @param string|null $symfonyVersion
   *
   * @return $this
   */
  public function setSymfonyVersion(?string $symfonyVersion): static
  {
    $this->symfonyVersion = $symfonyVersion;

    return $this;
  }

  /**
   * getLicense
   *
   * @return string|null
   */
  public function getLicense(): ?string
  {
    return $this->license;
  }

  /**
   * setLicense
   *
   * @param string|null $license
   *
   * @return $this
   */
  public function setLicense(?string $license): static
  {
    $this->license = $license;

    return $this;
  }

  /**
   * getDownloads
   *
   * @return int|null installations since the first version
   */
  public function getDownloads(): ?int
  {
    return $this->downloads;
  }

  /**
   * setDownloads
   *
   * @param int|null $downloads
   *
   * @return $this
   */
  public function setDownloads(?int $downloads): static
  {
    $this->downloads = $downloads;

    return $this;
  }

  /**
   * isBuildSuccessful
   *
   * @return bool|null last build of the branch 4.x, null when it is not known
   */
  public function isBuildSuccessful(): ?bool
  {
    return $this->isBuildSuccessful;
  }

  /**
   * setIsBuildSuccessful
   *
   * @param bool|null $isBuildSuccessful
   *
   * @return $this
   */
  public function setIsBuildSuccessful(?bool $isBuildSuccessful): static
  {
    $this->isBuildSuccessful = $isBuildSuccessful;

    return $this;
  }

  /**
   * getBuildUrl
   *
   * @return string|null
   */
  public function getBuildUrl(): ?string
  {
    return $this->buildUrl;
  }

  /**
   * setBuildUrl
   *
   * @param string|null $buildUrl
   *
   * @return $this
   */
  public function setBuildUrl(?string $buildUrl): static
  {
    $this->buildUrl = $buildUrl;

    return $this;
  }
}
