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

use App\Entity\FaqCategory;
use App\EntityManager\FaqCategoryEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FormBundle\Field\TextField;
use Austral\ListBundle\Column\ValueColumn;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Faq Category Admin.
 *
 * Module faq/category: the themes of the FAQ, in the order of its page.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsAdminModule(
  key: 'category',
  parent: 'faq',
  name: 'Categories',
  entityManager: FaqCategoryEntityManager::class,
  entity: FaqCategory::class,
  picto: 'austral-picto/folder',
  navigation: ['position' => 2],
  sortable: true,
  disabledActions: ['duplicate'],
)]
final class FaqCategoryAdmin extends Admin
{
  /**
   * FaqCategoryAdmin constructor
   *
   * @param FaqCategoryEntityManager $categories
   */
  public function __construct(private readonly FaqCategoryEntityManager $categories)
  {
  }

  /**
   * {@inheritDoc}
   */
  public function getEvents(): array
  {
    return [AdminEvents::FORM_SAVE_BEFORE => 'placeLast'];
  }

  /**
   * {@inheritDoc}
   */
  public function configureQuery(QueryAdminEvent $event): void
  {
    if ($event->is(QueryAdminEvent::CONTEXT_LIST))
    {
      $event->getQueryBuilder()->leftJoin("{$event->getRootAlias()}.translates", 'translates')->addSelect('translates');
    }
  }

  /**
   * {@inheritDoc}
   */
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->setPerPage(0);
    $event->getMapper()->add(new ValueColumn('title'));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('title', ['constraints' => [new NotBlank()]]));
  }

  /**
   * placeLast
   * A new category comes after the others.
   *
   * @param FormAdminEvent $event
   *
   * @return void
   */
  protected function placeLast(FormAdminEvent $event): void
  {
    $category = $event->getObject();
    if ($event->isCreate() && $category instanceof FaqCategory)
    {
      $category->setPosition($this->categories->countAll() + 1);
    }
  }
}
