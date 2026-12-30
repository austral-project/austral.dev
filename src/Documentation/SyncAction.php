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

/**
 * Sync Action.
 *
 * What the synchronisation does, or reports, for a file and its page.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
enum SyncAction: string
{
  case PageCreated = 'page created';
  case PageUpdated = 'page updated';
  case PageMoved = 'page moved';
  case FileCreated = 'file created';
  case FileUpdated = 'file updated';
  case Conflict = 'conflict';
  case FileDeleted = 'file deleted';
  case PageDeleted = 'page deleted';
  case Error = 'error';

  /**
   * needsAttention
   * Whether someone has to decide: nothing was changed.
   *
   * @return bool
   */
  public function needsAttention(): bool
  {
    return match ($this)
    {
      self::Conflict, self::FileDeleted, self::PageDeleted, self::Error => true,
      default => false,
    };
  }
}
