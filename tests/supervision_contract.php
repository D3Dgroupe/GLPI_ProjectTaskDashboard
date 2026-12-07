<?php

declare(strict_types=1);

$read = static function (string $path): string {
    $c = @file_get_contents(__DIR__ . '/../' . $path);
    assert($c !== false, $path . ' must exist');
    return (string) $c;
};

$route = $read('front/supervision.php');
foreach (["Session::checkCentralAccess()", "'projecttaskdashboard_tasks'", "'supervision'", 'SupervisionRenderer'] as $n) {
    assert(str_contains($route, $n), 'route missing ' . $n);
}

$renderer = $read('src/SupervisionRenderer.php');
foreach (['ProjectTask::canView()', 'projecttaskdashboard-mytasks', 'data-mytasks-target', 'supervision.php'] as $n) {
    assert(str_contains($renderer, $n), 'renderer missing ' . $n);
}

// No forced criterion and no right elevation: GLPI's native visibility rules apply.
$adapter = $read('src/Search/SupervisionSearchAdapter.php');
$ctx = $read('src/Search/SupervisionAjaxSearchContext.php');
$stripComments = static fn(string $php): string => (string) preg_replace('#/\*.*?\*/|^\s*//.*$#ms', '', $php);
foreach ([$stripComments($adapter), $stripComments($ctx)] as $src) {
    assert(!str_contains($src, 'ProjectSearchRightsScope'), 'supervision must not elevate Project rights');
    assert(!str_contains($src, 'CriteriaGuard'), 'supervision must not force criteria');
    assert(!str_contains($src, 'ScopeProvider'), 'supervision must not scope by task ids');
}
foreach (["'supervision'", "'display_results'", "['usesession'] = 0", 'searchSession->enter()', 'register_shutdown_function'] as $n) {
    assert(str_contains($ctx . $read('src/Search/SupervisionSearchSession.php'), $n), 'context missing ' . $n);
}

$setup = $read('setup.php');
assert(str_contains($setup, "=== 'supervision'") && str_contains($setup, 'SupervisionAjaxSearchContext'));

echo "supervision contract ok\n";
