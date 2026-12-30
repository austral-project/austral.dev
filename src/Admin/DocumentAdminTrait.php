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

namespace App\Admin;

use Austral\ContentBlockBundle\Bridge\Admin\Form\ContentBlockField;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\FormBundle\Field\TextareaField;
use Austral\FormBundle\Field\TextField;
use Austral\FormBundle\Mapper\FormMapper;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Document Admin Trait.
 *
 * Fields shared by the bundles and the pages of the documentation.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
trait DocumentAdminTrait
{
  /**
   * addDocumentFieldsets
   *
   * @param FormMapper $mapper
   *
   * @return void
   */
  private function addDocumentFieldsets(FormMapper $mapper): void
  {
    $mapper->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('title', ['constraints' => [new NotBlank()]]))
      ->add(TextareaField::create('summary', options: ['helper' => 'fields.summary.information']));

    $mapper->addFieldset('contentBlock', 'fieldset.contentBlock')
      ->add(ContentBlockField::create(ComponentsInterface::DEFAULT_AREA));
  }
}
