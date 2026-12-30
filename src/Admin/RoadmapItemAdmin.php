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
use App\Entity\RoadmapItem;
use App\EntityManager\RoadmapItemEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FilterBundle\Filter\BooleanFilter;
use Austral\FilterBundle\Filter\ChoiceFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field\EntityField;
use Austral\FormBundle\Field\SelectField;
use Austral\FormBundle\Field\SwitchField;
use Austral\FormBundle\Field\TextareaField;
use Austral\FormBundle\Field\TextField;
use Austral\FormBundle\Layout\Fieldset;
use Austral\ListBundle\Column\ChoicesColumn;
use Austral\ListBundle\Column\SwitchColumn;
use Austral\ListBundle\Column\ValueColumn;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Roadmap Item Admin.
 *
 * Module roadmap: what is to come in Austral, in the order of the sites.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsAdminModule(
  key: 'roadmap',
  name: 'Roadmap',
  entityManager: RoadmapItemEntityManager::class,
  entity: RoadmapItem::class,
  picto: 'austral-picto/map',
  navigation: ['position' => 22],
  sortable: true,
  batchActions: true,
)]
final class RoadmapItemAdmin extends Admin
{
  /**
   * RoadmapItemAdmin constructor
   *
   * @param RoadmapItemEntityManager $items
   */
  public function __construct(private readonly RoadmapItemEntityManager $items)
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
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new ChoicesColumn('status', ['choices' => array_flip($this->statuses())]))
      ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['translates.title', 'translates.text']]))
      ->add(new ChoiceFilter('status', ['choices' => $this->statuses()]))
      ->add(new BooleanFilter('isPublished'));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFormMapper(FormAdminEvent $event): void
  {
    $mapper = $event->getMapper();
    $mapper->addFieldset('right', false, Fieldset::POSITION_RIGHT)
      ->add(SelectField::create('status', $this->statuses()))
      ->add(SwitchField::create('isPublished'));
    $mapper->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('title', ['constraints' => [new NotBlank()]]))
      ->add(TextareaField::create('text', options: ['constraints' => [new NotBlank()]]));
    $mapper->addFieldset('documentation', 'fieldset.documentation')
      ->add(EntityField::create('bundles', Bundle::class, ['multiple' => true, 'allow' => ['create' => false], 'query_builder' => $this->bundles(...)]));
  }

  /**
   * placeLast
   * A new item comes after the others.
   *
   * @param FormAdminEvent $event
   *
   * @return void
   */
  protected function placeLast(FormAdminEvent $event): void
  {
    $item = $event->getObject();
    if ($event->isCreate() && $item instanceof RoadmapItem)
    {
      $item->setPosition($this->items->countAll() + 1);
    }
  }

  /**
   * statuses
   *
   * @return array<string, string> by translation key
   */
  private function statuses(): array
  {
    return array_combine(array_map(static fn (string $status): string => 'choices.roadmap_status.'.$status, RoadmapItem::STATUSES), RoadmapItem::STATUSES);
  }

  /**
   * bundles
   *
   * @param EntityRepository<Bundle> $repository
   *
   * @return QueryBuilder
   */
  private function bundles(EntityRepository $repository): QueryBuilder
  {
    return $repository->createQueryBuilder('bundle')
      ->leftJoin('bundle.translates', 'bundleTranslate')->addSelect('bundleTranslate')
      ->orderBy('bundle.keyname', 'ASC');
  }
}
