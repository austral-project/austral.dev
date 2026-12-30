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
use App\Entity\DocumentationPage;
use App\EntityManager\DocumentationPageEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FilterBundle\Filter\EntityFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field\EntityField;
use Austral\FormBundle\Field\NumberField;
use Austral\FormBundle\Layout\Fieldset;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Documentation Page Admin.
 *
 * Module documentation/page: the pages of the bundles and of the guides. A page is under a bundle, under the first page
 * of a guide, or is this first page. Its key is the path of its Markdown file, made from its title when it is created:
 * the key and the place of a page do not change afterwards, its file and its URL would move.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsAdminModule(
  parent: 'documentation',
  key: 'page',
  name: 'Pages of the documentation',
  entityManager: DocumentationPageEntityManager::class,
  entity: DocumentationPage::class,
  picto: 'austral-picto/file-text',
  disabledActions: ['duplicate'],
)]
final class DocumentationPageAdmin extends Admin
{
  use DocumentAdminTrait;

  /**
   * DocumentationPageAdmin constructor
   *
   * @param SluggerInterface               $slugger
   * @param DocumentationPageEntityManager $pages
   */
  public function __construct(
    private readonly SluggerInterface $slugger,
    private readonly DocumentationPageEntityManager $pages,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public function getEvents(): array
  {
    return [AdminEvents::FORM_SAVE_BEFORE => 'formSaveBefore'];
  }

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
        ->leftJoin("{$alias}.bundle", 'bundle')->addSelect('bundle')
        ->leftJoin('bundle.translates', 'bundleTranslates')->addSelect('bundleTranslates')
        ->leftJoin("{$alias}.parent", 'parent')->addSelect('parent')
        ->leftJoin('parent.translates', 'parentTranslates')->addSelect('parentTranslates')
        ->orderBy('bundle.position', 'ASC')
        ->addOrderBy("{$alias}.position", 'ASC');
    }
  }

  /**
   * {@inheritDoc}
   */
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new ValueColumn('folder', [
        'label' => 'fields.bundle.entitled',
        'getter' => static fn (DocumentationPage $page): string => (string) ($page->getBundle() ?? $page->getParent() ?? ''),
      ]))
      ->add(new ValueColumn('keyname'))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['translates.title', 'keyname']]))
      ->add(new EntityFilter('bundle', [
        'class' => Bundle::class,
        'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository->createQueryBuilder('bundle')
          ->leftJoin('bundle.translates', 'translates')->addSelect('translates')
          ->orderBy('bundle.position', 'ASC'),
      ]));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFormMapper(FormAdminEvent $event): void
  {
    $mapper = $event->getMapper();
    $mapper->addFieldset('right', false, Fieldset::POSITION_RIGHT)
      ->add(EntityField::create('bundle', Bundle::class, [
        'visible' => $event->isCreate(),
        'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository->createQueryBuilder('bundle')->orderBy('bundle.position', 'ASC'),
      ]))
      ->add(EntityField::create('parent', DocumentationPage::class, [
        'visible' => $event->isCreate(),
        'helper' => 'fields.documentationParent.information',
        'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository->createQueryBuilder('page')
          ->andWhere('page.bundle IS NULL')
          ->andWhere('page.parent IS NULL')
          ->orderBy('page.position', 'ASC'),
      ]))
      ->add(NumberField::create('position', ['integer' => true, 'min' => 0]));
    $this->addDocumentFieldsets($mapper);
  }

  /**
   * formSaveBefore
   * A new page gets its key, "<folder>/<title>", or the first free one; a page of a bundle is not in a guide.
   *
   * @param FormAdminEvent $event
   *
   * @return void
   */
  protected function formSaveBefore(FormAdminEvent $event): void
  {
    $page = $event->getObject();
    if (!$page instanceof DocumentationPage || null !== $page->getKeyname())
    {
      return;
    }
    if (null !== $page->getBundle())
    {
      $page->setParent(null);
    }
    $folder = ($page->getBundle() ?? $page->getParent())?->getFolder();
    $keyname = (null !== $folder ? $folder.'/' : '').$this->slugger->slug((string) $page->getTitle())->lower()->truncate(80)->trimEnd('-');
    $free = $keyname;
    for ($suffix = 2; ($this->pages->getRepository()?->count(['keyname' => $free]) ?? 0) > 0; ++$suffix)
    {
      $free = $keyname.'-'.$suffix;
    }
    $page->setKeyname($free);
  }
}
