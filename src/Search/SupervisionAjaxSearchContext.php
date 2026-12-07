<?php

declare(strict_types=1);

namespace GlpiPlugin\Projecttaskdashboard\Search;

use Glpi\Exception\Http\AccessDeniedHttpException;
use ProjectTask;
use Throwable;

/**
 * Applies the supervision search scope to AJAX result refreshes (sort,
 * pagination, export). No criterion is forced and no right is elevated.
 */
final class SupervisionAjaxSearchContext
{
    private bool $active = false;

    public function __construct(
        private readonly SupervisionSearchSession $searchSession = new SupervisionSearchSession(),
        private readonly SearchFormPreferenceScope $searchFormPreference = new SearchFormPreferenceScope(),
    ) {
    }

    public function activateFromRequest(array &$request): void
    {
        if ($this->active || !$this->isSupervisionResultRequest($request)) {
            return;
        }

        if (!ProjectTask::canView()) {
            throw new AccessDeniedHttpException();
        }

        $request['usesession'] = 0;

        $this->active = true;
        try {
            $this->searchSession->enter();
            $this->searchFormPreference->enter();
            register_shutdown_function([$this, 'restore']);
        } catch (Throwable $e) {
            $this->restore();
            throw $e;
        }
    }

    public function restore(): void
    {
        if (!$this->active) {
            return;
        }

        $this->searchFormPreference->leave();
        $this->searchSession->leave();
        $this->active = false;
    }

    private function isSupervisionResultRequest(array $request): bool
    {
        return ($request['action'] ?? '') === 'display_results'
            && ($request['itemtype'] ?? '') === ProjectTask::class
            && ($request['ptd_scope'] ?? '') === SupervisionSearchSession::SCOPE;
    }
}
