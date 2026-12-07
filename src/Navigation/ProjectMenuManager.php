<?php

declare(strict_types=1);

namespace GlpiPlugin\Projecttaskdashboard\Navigation;

use GlpiPlugin\Projecttaskdashboard\Project\ActiveProjectProvider;
use GlpiPlugin\Projecttaskdashboard\Project\ProjectMenuSettings;
use Project;
use ProjectTask;
use Session;
use Throwable;

final class ProjectMenuManager
{
    private const SUPERVISION_PAGE = '/plugins/projecttaskdashboard/front/supervision.php';

    public function __construct(
        private readonly ActiveProjectProvider $projects = new ActiveProjectProvider(),
        private readonly ProjectDashboardUrl $dashboardUrl = new ProjectDashboardUrl(),
        private readonly ProjectMenuSettings $settings = new ProjectMenuSettings(),
    ) {
    }

    public function redefine(array $menu): array
    {
        if (Session::getCurrentInterface() !== 'central' || !Project::canView()) {
            return $menu;
        }

        $sector = [
            'title' => 'Projet',
            'icon' => Project::getIcon(),
            'content' => [
                'projects' => [
                    'title' => '📋 Projets',
                    'page' => Project::getSearchURL(false),
                    'icon' => Project::getIcon(),
                ],
            ],
        ];

        try {
            foreach ($this->projects->all() as $project) {
                $id = (int) ($project['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }

                $settings = $this->settings->get($id);
                if (!$settings['show_in_menu']) {
                    continue;
                }

                $sector['content']['project_' . $id] = [
                    'title' => $settings['emoji'] . ' ' . (string) ($project['name'] ?? ('Projet #' . $id)),
                    'page' => $this->dashboardUrl->forProjectId($id),
                    'icon' => Project::getIcon(),
                ];
            }
        } catch (Throwable) {
            // Keep static entries usable if dynamic project loading fails.
        }

        if (ProjectTask::canView()) {
            $sector['content']['mytasks'] = [
                'title' => '👤 Mes tâches',
                'page' => '/plugins/projecttaskdashboard/front/mytasks.php',
                'icon' => 'ti ti-user-check',
            ];
        }

        $menu['projecttaskdashboard_project'] = $sector;

        // Top-level "Tâches" entry: every task of every project in one click.
        // `default` makes the sector itself clickable in the left menu.
        if (ProjectTask::canView()) {
            $menu['projecttaskdashboard_tasks'] = [
                'title' => 'Tâches',
                'icon' => 'ti ti-list-check',
                'default' => self::SUPERVISION_PAGE,
                'content' => [
                    'supervision' => [
                        'title' => '🔭 Toutes les tâches',
                        'page' => self::SUPERVISION_PAGE,
                        'icon' => 'ti ti-list-check',
                    ],
                ],
            ];
        }
        return $menu;
    }
}
