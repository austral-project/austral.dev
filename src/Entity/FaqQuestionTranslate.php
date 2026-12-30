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

use App\Repository\FaqQuestionTranslateRepository;
use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateChildTrait;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Faq Question Translate Entity.
 *
 * A question and its answer in a language.
 *
 * @extends Entity<object>
 *
 * @implements TranslateChildInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_faq_question_translate')]
#[ORM\Entity(repositoryClass: FaqQuestionTranslateRepository::class)]
class FaqQuestionTranslate extends Entity implements TranslateChildInterface
{
  /** @use EntityTranslateChildTrait<object> */
  use EntityTranslateChildTrait;

  /**
   * @var string
   */
  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  /**
   * @var TranslateMasterInterface<object>
   */
  #[ORM\ManyToOne(targetEntity: FaqQuestion::class, inversedBy: 'translates')]
  #[ORM\JoinColumn(name: 'master_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
  protected TranslateMasterInterface $master;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'question', type: 'string', length: 255, nullable: false)]
  protected ?string $question = null;

  /**
   * @var string|null HTML
   */
  #[ORM\Column(name: 'answer', type: 'text', nullable: true)]
  protected ?string $answer = null;

  /**
   * FaqQuestionTranslate constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  /**
   * __toString
   *
   * @return string
   */
  public function __toString(): string
  {
    return (string) $this->question;
  }

  /**
   * getQuestion
   *
   * @return string|null
   */
  public function getQuestion(): ?string
  {
    return $this->question;
  }

  /**
   * setQuestion
   *
   * @param string|null $question
   *
   * @return $this
   */
  public function setQuestion(?string $question): static
  {
    $this->question = $question;

    return $this;
  }

  /**
   * getAnswer
   *
   * @return string|null
   */
  public function getAnswer(): ?string
  {
    return $this->answer;
  }

  /**
   * setAnswer
   *
   * @param string|null $answer
   *
   * @return $this
   */
  public function setAnswer(?string $answer): static
  {
    $this->answer = $answer;

    return $this;
  }
}
