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

use App\Entity\Bundle;
use App\EntityManager\BundleEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FilterBundle\Filter\ChoiceFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field\SelectField;
use Austral\FormBundle\Field\TextField;
use Austral\FormBundle\Layout\Fieldset;
use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemField;
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;
use Austral\ListBundle\Column\ChoicesColumn;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Url;

/**
 * Bundle Admin.
 *
 * Module documentation/bundle: the bundles, in the order of the documentation. The key of a bundle is the folder of its
 * Markdown files: it is typed when the bundle is created, then it does not change.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsAdminModule(
  parent: 'documentation',
  name: 'Bundles',
  entityManager: BundleEntityManager::class,
  entity: Bundle::class,
  picto: 'austral-picto/package',
  sortable: true,
  disabledActions: ['duplicate'],
)]
final class BundleAdmin extends Admin
{
  use DocumentAdminTrait;

  /**
   * {@inheritDoc}
   */
  public function configureQuery(QueryAdminEvent $event): void
  {
    if ($event->is(QueryAdminEvent::CONTEXT_LIST))
    {
      $alias = $event->getRootAlias();
      $event->getQueryBuilder()
        ->leftJoin("{$alias}.translates", 'translates')->addSelect('translates')
        ->orderBy("{$alias}.position", 'ASC');
    }
  }

  /**
   * {@inheritDoc}
   */
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->setPerPage(0);
    $event->getMapper()
      ->add(new GraphicItemColumn('picto'))
      ->add(new ValueColumn('title'))
      ->add(new ChoicesColumn('category', ['choices' => array_flip($this->categories())]))
      ->add(new ValueColumn('package'))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['translates.title', 'keyname']]))
      ->add(new ChoiceFilter('category', ['choices' => $this->categories()]));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFormMapper(FormAdminEvent $event): void
  {
    $mapper = $event->getMapper();
    $mapper->addFieldset('right', false, Fieldset::POSITION_RIGHT)
      ->add(TextField::create('keyname', [
        'visible' => $event->isCreate(),
        'helper' => 'fields.keyname.information',
        'constraints' => [new Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'errors.documentation_folder')],
      ]))
      ->add(SelectField::create('category', $this->categories()))
      ->add(GraphicItemField::create('picto'))
      ->add(TextField::create('package'))
      ->add(TextField::create('repositoryUrl', ['constraints' => [new Url(requireTld: true)]]));
    $this->addDocumentFieldsets($mapper);
  }

  /**
   * categories
   *
   * @return array<string, string>
   */
  private function categories(): array
  {
    return array_combine(array_map(static fn (string $category): string => 'choices.bundle_category.'.$category, Bundle::CATEGORIES), Bundle::CATEGORIES);
  }
}
