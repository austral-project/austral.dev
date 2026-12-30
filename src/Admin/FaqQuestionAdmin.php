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
use App\Entity\FaqCategory;
use App\Entity\FaqQuestion;
use App\EntityManager\FaqQuestionEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FilterBundle\Filter\BooleanFilter;
use Austral\FilterBundle\Filter\EntityFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field\EntityField;
use Austral\FormBundle\Field\SwitchField;
use Austral\FormBundle\Field\TextField;
use Austral\FormBundle\Field\WysiwygField;
use Austral\FormBundle\Layout\Fieldset;
use Austral\ListBundle\Column\SwitchColumn;
use Austral\ListBundle\Column\ValueColumn;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Faq Question Admin.
 *
 * Module faq/question: the questions of the FAQ. Their place on the homepage and their publication change from the list, for one
 * or several questions.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsAdminModule(
  key: 'question',
  parent: 'faq',
  name: 'Questions',
  entityManager: FaqQuestionEntityManager::class,
  entity: FaqQuestion::class,
  picto: 'austral-picto/circle-help',
  navigation: ['position' => 1],
  sortable: true,
  batchActions: true,
)]
final class FaqQuestionAdmin extends Admin
{
  /**
   * FaqQuestionAdmin constructor
   *
   * @param FaqQuestionEntityManager $questions
   */
  public function __construct(private readonly FaqQuestionEntityManager $questions)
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
      $alias = $event->getRootAlias();
      $event->getQueryBuilder()
        ->leftJoin("{$alias}.translates", 'translates')->addSelect('translates')
        ->leftJoin("{$alias}.category", 'category')->addSelect('category')
        ->leftJoin('category.translates', 'categoryTranslates')->addSelect('categoryTranslates');
    }
  }

  /**
   * {@inheritDoc}
   */
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->setPerPage(0);
    $event->getMapper()
      ->add(new ValueColumn('question'))
      ->add(new ValueColumn('category'))
      ->add(new SwitchColumn('isHighlighted', $event->toggle('isHighlighted')))
      ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['translates.question', 'translates.answer']]))
      ->add(new EntityFilter('category', ['class' => FaqCategory::class, 'query_builder' => $this->categories(...)]))
      ->add(new EntityFilter('bundles', ['class' => Bundle::class, 'query_builder' => $this->bundles(...)]))
      ->add(new BooleanFilter('isHighlighted'))
      ->add(new BooleanFilter('isPublished'));
  }

  /**
   * {@inheritDoc}
   */
  public function configureFormMapper(FormAdminEvent $event): void
  {
    $mapper = $event->getMapper();
    $mapper->addFieldset('right', false, Fieldset::POSITION_RIGHT)
      ->add(EntityField::create('category', FaqCategory::class, ['query_builder' => $this->categories(...)]))
      ->add(SwitchField::create('isHighlighted'))
      ->add(SwitchField::create('isPublished'));
    $mapper->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('question', ['constraints' => [new NotBlank()]]))
      ->add(WysiwygField::create('answer', ['constraints' => [new NotBlank()]]));
    $mapper->addFieldset('documentation', 'fieldset.documentation')
      ->add(EntityField::create('bundles', Bundle::class, ['multiple' => true, 'allow' => ['create' => false], 'query_builder' => $this->bundles(...)]))
      ->add(EntityField::create('pages', DocumentationPage::class, ['multiple' => true, 'choice_label' => 'keyname', 'allow' => ['create' => false], 'query_builder' => $this->pages(...)]));
  }

  /**
   * placeLast
   * A new question comes after the others.
   *
   * @param FormAdminEvent $event
   *
   * @return void
   */
  protected function placeLast(FormAdminEvent $event): void
  {
    $question = $event->getObject();
    if ($event->isCreate() && $question instanceof FaqQuestion)
    {
      $question->setPosition($this->questions->countAll() + 1);
    }
  }

  /**
   * categories
   *
   * @param EntityRepository<FaqCategory> $repository
   *
   * @return QueryBuilder
   */
  private function categories(EntityRepository $repository): QueryBuilder
  {
    return $repository->createQueryBuilder('category')
      ->leftJoin('category.translates', 'categoryTranslate')->addSelect('categoryTranslate')
      ->orderBy('category.position', 'ASC');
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

  /**
   * pages
   *
   * @param EntityRepository<DocumentationPage> $repository
   *
   * @return QueryBuilder
   */
  private function pages(EntityRepository $repository): QueryBuilder
  {
    return $repository->createQueryBuilder('page')
      ->leftJoin('page.translates', 'pageTranslate')->addSelect('pageTranslate')
      ->orderBy('page.keyname', 'ASC');
  }
}
