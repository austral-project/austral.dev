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

namespace App\Repository;

use App\Entity\DocumentationFile;
use Doctrine\ORM\EntityRepository;

/**
 * Documentation File Repository.
 *
 * @extends EntityRepository<DocumentationFile>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class DocumentationFileRepository extends EntityRepository
{
}
