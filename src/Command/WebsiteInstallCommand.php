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

namespace App\Command;

use App\Entity\Austral\WebsiteBundle\Page;
use App\Website\ComponentInstaller;
use App\Website\ContentInstaller;
use App\Website\Exception\WebsiteException;
use App\Website\FaqInstaller;
use App\Website\PageLanguages;
use App\Website\RoadmapInstaller;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Austral\WebsiteBundle\Entity\Interfaces\PageInterface;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Website Install Command.
 *
 * Creates the components of the pages of austral.dev, their first content and the first questions of the FAQ. Run it again at any time: a component that
 * exists and a page that has blocks are not changed. With --add-missing, a page that has blocks gets the new sections of
 * the project, those already there stay as they are. With --reset, the homepage, the FAQ and the items to come are created
 * again from config/website, after a confirmation.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsCommand(name: 'app:website:install', description: 'Creates the sections and the first content of austral.dev')]
final class WebsiteInstallCommand extends Command
{
  /**
   * Keyname of the page of the FAQ.
   */
  private const string FAQ = 'austral-faq';

  /**
   * WebsiteInstallCommand constructor
   *
   * @param ComponentInstaller  $componentInstaller
   * @param ContentInstaller    $contentInstaller
   * @param DomainEntityManager $domains
   * @param PageEntityManager   $pages
   * @param FaqInstaller        $faqInstaller
   * @param RoadmapInstaller    $roadmapInstaller
   * @param PageLanguages       $pageLanguages
   * @param TranslatorInterface $translator
   */
  public function __construct(
    private readonly ComponentInstaller $componentInstaller,
    private readonly ContentInstaller $contentInstaller,
    private readonly DomainEntityManager $domains,
    private readonly PageEntityManager $pages,
    private readonly FaqInstaller $faqInstaller,
    private readonly RoadmapInstaller $roadmapInstaller,
    private readonly PageLanguages $pageLanguages,
    private readonly TranslatorInterface $translator,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritDoc}
   */
  protected function configure(): void
  {
    $this->addOption('add-missing', null, InputOption::VALUE_NONE, 'Adds the sections that the page does not have, also those deleted in the back office');
    $this->addOption('reset', null, InputOption::VALUE_NONE, 'Creates the homepage, the FAQ and the items to come again from their files: what was changed in the back office is lost');
  }

  /**
   * {@inheritDoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int
  {
    $io = new SymfonyStyle($input, $output);
    foreach ($this->componentInstaller->install() as $keyname)
    {
      $io->writeln(\sprintf('Component <info>%s</info> created.', $keyname));
    }
    $isReset = true === $input->getOption('reset');
    if ($isReset && !$io->confirm('The homepage, the FAQ and the items to come are created again from config/website: what was changed in the back office is lost. Continue?', false))
    {
      return Command::FAILURE;
    }
    $isCompleted = $isReset || true === $input->getOption('add-missing');
    foreach ($isCompleted ? $this->componentInstaller->complete() : [] as $field)
    {
      $io->writeln(\sprintf('Field <info>%s</info> completed.', $field));
    }
    $site = $this->domains->getRepository()?->findOneBy(['keyname' => 'austral']);
    $homepage = null !== $site ? $this->pages->getRepository()?->retrieveHomepage([(string) $site->getId()]) : null;
    if (null === $homepage)
    {
      $io->error('The site austral.dev does not exist: run "php bin/console app:install".');

      return Command::FAILURE;
    }
    foreach ($isReset ? array_keys($homepage->getTranslatesByLanguage()) : [] as $language)
    {
      $this->faqInstaller->clear((string) $language);
      $this->roadmapInstaller->clear((string) $language);
    }
    foreach ($homepage->getTranslatesByLanguage() as $language => $translate)
    {
      try
      {
        if ($translate instanceof ComponentsInterface && ($isCompleted || !$this->contentInstaller->hasContent($translate)))
        {
          $this->installFaq($homepage, (string) $language, $io);
          $items = $this->roadmapInstaller->install((string) $language);
          if ($items > 0)
          {
            $io->writeln(\sprintf('Roadmap <info>%s</info>: %d item(s) created or translated.', $language, $items));
          }
        }
        $isInstalled = $translate instanceof ComponentsInterface && ($isReset ? $this->contentInstaller->reset($translate, (string) $language) : $this->contentInstaller->install($translate, (string) $language));
        $added = $translate instanceof ComponentsInterface && !$isInstalled && $isCompleted ? $this->contentInstaller->addMissing($translate, (string) $language) : [];
      }
      catch (WebsiteException $exception)
      {
        $io->error($exception->getMessage());

        return Command::FAILURE;
      }
      $io->writeln(match (true)
      {
        $isInstalled => \sprintf('Content <info>%s</info> created.', $language),
        [] !== $added => \sprintf('Content <info>%s</info>: section(s) %s added.', $language, implode(', ', $added)),
        default => \sprintf('Content <info>%s</info>: nothing was changed.', $language),
      });
    }
    $io->success('The page of austral.dev is installed.');

    return Command::SUCCESS;
  }

  /**
   * installFaq
   * The first questions, and the page that shows all of them in the languages of the homepage, under it. Before the content of the homepage, which has
   * a link to this page.
   *
   * @param PageInterface $homepage
   * @param string        $language
   * @param SymfonyStyle  $io
   *
   * @return void
   *
   * @throws WebsiteException when a component is missing
   */
  private function installFaq(PageInterface $homepage, string $language, SymfonyStyle $io): void
  {
    $questions = $this->faqInstaller->install($language);
    if ($questions > 0)
    {
      $io->writeln(\sprintf('FAQ <info>%s</info>: %d question(s) created or translated.', $language, $questions));
    }
    $names = [];
    foreach (array_keys($homepage->getTranslatesByLanguage()) as $code)
    {
      $names[(string) $code] = $this->translator->trans('website.faq.title', [], 'austral', (string) $code);
    }
    $page = $this->pages->getRepository()?->findOneBy(['keyname' => self::FAQ]);
    $added = [];
    if (null === $page)
    {
      $page = $this->pages->create();
      \assert($page instanceof Page);
      $added[] = (string) $page->getLanguageCurrent();
      $page->setDomainId($homepage->getDomainId());
      $page->setName($names[$added[0]] ?? $this->translator->trans('website.faq.title', [], 'austral'));
      $page->setKeyname(self::FAQ)->setParent($homepage);
      $this->pages->update($page);
    }
    \assert($page instanceof Page);
    foreach ([...$added, ...$this->pageLanguages->add($page, $names)] as $code)
    {
      $translate = $page->getTranslateByLanguage($code);
      if ($translate instanceof ComponentsInterface)
      {
        $this->contentInstaller->install($translate, $code, 'faq');
      }
      $io->writeln(\sprintf('Page <info>%s</info> created (%s).', self::FAQ, $code));
    }
  }
}
