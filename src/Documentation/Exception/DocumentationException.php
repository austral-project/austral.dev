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

namespace App\Documentation\Exception;

/**
 * Documentation Exception.
 *
 * A Markdown file, or a page of the site, that cannot be converted into the other one.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class DocumentationException extends \RuntimeException
{
}
