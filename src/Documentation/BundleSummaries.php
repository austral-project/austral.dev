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

namespace App\Documentation;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Bundle Summaries.
 *
 * The first summary of the bundles, shown under their name on the homepage of the documentation: one file by language,
 * config/documentation/summaries.<language>.yaml. It is then changed in the back office.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class BundleSummaries
{
  /**
   * BundleSummaries constructor
   *
   * @param string $directory
   */
  public function __construct(
    #[Autowire('%kernel.project_dir%/config/documentation')]
    private string $directory,
  ) {
  }

  /**
   * of
   *
   * @param string $keyname
   * @param string $language
   *
   * @return string|null null without summary in this language
   */
  public function of(string $keyname, string $language): ?string
  {
    $file = \sprintf('%s/summaries.%s.yaml', $this->directory, $language);

    return is_file($file) ? Yaml::parseFile($file)[$keyname] ?? null : null;
  }
}
