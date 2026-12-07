<?php

declare(strict_types=1);

namespace GlpiPlugin\Projecttaskdashboard\Search;

use Glpi\Application\View\TemplateRenderer;
use Glpi\Search\Input\QueryBuilder;
use Glpi\Search\SearchEngine;
use ProjectTask;

/**
 * Native ProjectTask search over every project, with no forced criterion.
 *
 * Unlike "Mes tâches", nothing narrows the result set here and the Project
 * rights are deliberately NOT elevated (no ProjectSearchRightsScope): GLPI's
 * own visibility rules decide which projects and tasks a user sees.
 */
final class SupervisionSearchAdapter
{
    public function __construct(
        private readonly MyTasksSearchAdapter $columns = new MyTasksSearchAdapter(),
        private readonly SupervisionSearchSession $searchSession = new SupervisionSearchSession(),
        private readonly SearchFormPreferenceScope $searchFormPreference = new SearchFormPreferenceScope(),
    ) {
    }

    public function readUserParams(array $request): array
    {
        return $this->searchSession->run(
            static fn(): array => QueryBuilder::manageParams(ProjectTask::class, $request, true)
        );
    }

    public function render(array $userParams, string $target): void
    {
        $this->searchSession->setCriteria($userParams['criteria'] ?? []);

        $this->searchSession->run(function () use ($userParams, $target): void {
            $this->searchFormPreference->run(function () use ($userParams, $target): void {
                $formParams = $userParams;
                $formParams['target'] = $target;
                $formParams['addhidden'] = [
                    'ptd_scope' => SupervisionSearchSession::SCOPE,
                    'usesession' => 0,
                ];

                echo "<div class='search_page row search-no-forced-height' data-testid='search-page'>";
                TemplateRenderer::getInstance()->display('layout/parts/saved_searches.html.twig', [
                    'itemtype' => ProjectTask::class,
                ]);
                echo "<div class='col search-container' data-glpi-search-container>";
                QueryBuilder::showGenericSearch(ProjectTask::class, $formParams);

                $forced = (new DefaultColumnsPolicy())->forcedDisplay($this->columns->defaultColumns());
                if ($forced !== []) {
                    $userParams['forcetoview'] = $forced;
                }
                SearchEngine::showOutput(ProjectTask::class, $userParams);
                echo '</div></div>';
            });
        });
    }
}
