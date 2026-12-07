<?php

declare(strict_types=1);

namespace GlpiPlugin\Projecttaskdashboard\Search;

/**
 * Own search session for the cross-project supervision page, so its filters
 * and saved search never leak into "Mes tâches", the dashboard tabs or the
 * native ProjectTask list.
 */
final class SupervisionSearchSession extends ScopedProjectTaskSearchSession
{
    public const SCOPE = 'supervision';

    public function __construct()
    {
        parent::__construct(self::SCOPE);
    }
}
