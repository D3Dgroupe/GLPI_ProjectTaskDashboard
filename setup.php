<?php

declare(strict_types=1);

use Glpi\Plugin\Hooks;
use GlpiPlugin\Projecttaskdashboard\Api\GithubLinkController;
use GlpiPlugin\Projecttaskdashboard\DashboardTab;
use GlpiPlugin\Projecttaskdashboard\Search\DashboardAjaxSearchContext;
use GlpiPlugin\Projecttaskdashboard\Search\MyTasksAjaxSearchContext;
use GlpiPlugin\Projecttaskdashboard\Search\SupervisionAjaxSearchContext;

const PLUGIN_PROJECTTASKDASHBOARD_VERSION = '0.8.0';
const PLUGIN_PROJECTTASKDASHBOARD_MIN_GLPI_VERSION = '11.0.0';
const PLUGIN_PROJECTTASKDASHBOARD_MAX_GLPI_VERSION = '12.0.0';

function plugin_init_projecttaskdashboard(): void
{
    global $PLUGIN_HOOKS;

    if (!Plugin::isPluginActive('projecttaskdashboard')) {
        return;
    }

    Plugin::registerClass(DashboardTab::class, ['addtabon' => Project::class]);
    $PLUGIN_HOOKS[Hooks::ADD_CSS]['projecttaskdashboard'][] = 'css/projecttaskdashboard.css';
    $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['projecttaskdashboard'][] = 'js/projecttaskdashboard.js';
    $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['projecttaskdashboard'][] = 'js/ticketprojecttask.js';

    $PLUGIN_HOOKS[Hooks::REDEFINE_MENUS]['projecttaskdashboard']
        = 'plugin_projecttaskdashboard_redefine_menus';

    $projectMenuLifecycleHooks = [
        Project::class => 'plugin_projecttaskdashboard_project_menu_changed',
        ProjectState::class => 'plugin_projecttaskdashboard_project_menu_changed',
    ];
    $PLUGIN_HOOKS[Hooks::ITEM_ADD]['projecttaskdashboard'] = [
        Project::class => 'plugin_projecttaskdashboard_project_added',
    ] + $projectMenuLifecycleHooks;
    $PLUGIN_HOOKS[Hooks::ITEM_UPDATE]['projecttaskdashboard'] = $projectMenuLifecycleHooks;
    $PLUGIN_HOOKS[Hooks::ITEM_DELETE]['projecttaskdashboard'] = $projectMenuLifecycleHooks;
    $PLUGIN_HOOKS[Hooks::ITEM_PURGE]['projecttaskdashboard'] = [
        Project::class => 'plugin_projecttaskdashboard_project_purged',
        ProjectTask::class => 'plugin_projecttaskdashboard_githublink_purged',
    ] + $projectMenuLifecycleHooks;
    $PLUGIN_HOOKS[Hooks::ITEM_RESTORE]['projecttaskdashboard'] = $projectMenuLifecycleHooks;

    // Issue #23: per-project emoji / quick-menu visibility on the project form.
    $PLUGIN_HOOKS[Hooks::POST_ITEM_FORM]['projecttaskdashboard'] = 'plugin_projecttaskdashboard_post_item_form';
    $PLUGIN_HOOKS[Hooks::PRE_ITEM_UPDATE]['projecttaskdashboard'] = [
        Project::class => 'plugin_projecttaskdashboard_project_pre_update',
    ];

    // High-Level API (v2) routes: /Plugin/Projecttaskdashboard/{Status,GithubLink}.
    $PLUGIN_HOOKS[Hooks::API_CONTROLLERS]['projecttaskdashboard'] = [GithubLinkController::class];

    if (($_REQUEST['ptd_scope'] ?? '') === 'mytasks') {
        (new MyTasksAjaxSearchContext())->activateFromRequest($_REQUEST);
    } elseif (($_REQUEST['ptd_scope'] ?? '') === 'supervision') {
        (new SupervisionAjaxSearchContext())->activateFromRequest($_REQUEST);
    } elseif (isset($_REQUEST['ptd_project_id'])) {
        (new DashboardAjaxSearchContext())->activateFromRequest($_REQUEST);
    }
}

function plugin_version_projecttaskdashboard(): array
{
    return [
        'name' => 'Project Task Dashboard',
        'version' => PLUGIN_PROJECTTASKDASHBOARD_VERSION,
        'author' => 'D3D Groupe',
        'license' => 'MIT',
        'homepage' => 'https://github.com/D3Dgroupe/GLPI_ProjectTaskDashboard',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_PROJECTTASKDASHBOARD_MIN_GLPI_VERSION,
                'max' => PLUGIN_PROJECTTASKDASHBOARD_MAX_GLPI_VERSION,
            ],
            'php' => [
                'min' => '8.2.0',
            ],
        ],
    ];
}

function plugin_projecttaskdashboard_check_prerequisites(): bool
{
    return version_compare(PHP_VERSION, '8.2.0', '>=');
}

function plugin_projecttaskdashboard_check_config(bool $verbose = false): bool
{
    return true;
}
