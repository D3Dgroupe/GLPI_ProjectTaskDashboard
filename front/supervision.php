<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/inc/includes.php';

Session::checkCentralAccess();
Html::header('Tâches', $_SERVER['PHP_SELF'], 'projecttaskdashboard_tasks', 'supervision');
(new \GlpiPlugin\Projecttaskdashboard\SupervisionRenderer())->render();
Html::footer();
