<?php

declare(strict_types=1);

namespace GlpiPlugin\Projecttaskdashboard;

use Glpi\Exception\Http\AccessDeniedHttpException;
use GlpiPlugin\Projecttaskdashboard\Search\SupervisionSearchAdapter;
use GlpiPlugin\Projecttaskdashboard\Task\InlineEditUrl;
use ProjectTask;

final class SupervisionRenderer
{
    public const TARGET = '/plugins/projecttaskdashboard/front/supervision.php';

    public function __construct(
        private readonly SupervisionSearchAdapter $search = new SupervisionSearchAdapter(),
        private readonly ProjectStatePalette $statePalette = new ProjectStatePalette(),
    ) {
    }

    public function render(): void
    {
        if (!ProjectTask::canView()) {
            throw new AccessDeniedHttpException();
        }

        $userParams = $this->search->readUserParams($_GET);
        // Same root class as "Mes tâches": inline edit, modal, state colours
        // and saved-search links are bound to it by js/projecttaskdashboard.js.
        echo '<div class="projecttaskdashboard-mytasks projecttaskdashboard-supervision" '
            . 'data-mytasks-target="' . htmlescape(self::TARGET) . '" '
            . 'data-ptd-inline-edit-url="' . htmlescape(InlineEditUrl::get()) . '" '
            . $this->statePalette->dataAttribute() . '>';
        echo '<div class="d-flex align-items-center mb-3"><h2 class="m-0">🔭 Tâches</h2></div>';
        $this->search->render($userParams, self::TARGET);
        echo '</div>';
    }
}
