<?php

namespace App\Policies;

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\Report;
use App\Models\User;

/**
 * Not covered by the super-admin Gate::before shortcut, so that
 * submitted reports stay locked for everyone.
 */
class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Report $report): bool
    {
        return $user->isSupervisor() || $this->ownInstitution($user, $report);
    }

    /** Institution staff create their own reports; supervisors may enter a paper report on an institution's behalf. */
    public function create(User $user): bool
    {
        return $user->isSupervisor() || $user->canWriteForInstitution();
    }

    public function update(User $user, Report $report): bool
    {
        return $report->isEditable() && ($user->isSupervisor() || $user->canWriteForInstitution($report->institution_id));
    }

    public function submit(User $user, Report $report): bool
    {
        if (! $report->isEditable()) {
            return false;
        }

        return $user->isSupervisor()
            || ($user->canWriteForInstitution($report->institution_id) && $user->hasRole(Role::InstitutionHead->value));
    }

    /**
     * Inspectors accept a submitted report or return it for correction, but never one they
     * submitted themselves (separation of duties for paper reports entered by supervisors).
     */
    public function review(User $user, Report $report): bool
    {
        return $user->isSupervisor()
            && $report->status === ReportStatus::Submitted
            && $report->submitted_by !== $user->id;
    }

    /** An accepted report can be reopened by a supervisor if an error is found later. */
    public function reopen(User $user, Report $report): bool
    {
        return $user->isSupervisor() && $report->status === ReportStatus::Accepted;
    }

    public function delete(User $user, Report $report): bool
    {
        return $report->status === ReportStatus::Draft
            && ($user->isSuperAdmin() || $user->canWriteForInstitution($report->institution_id));
    }

    private function ownInstitution(User $user, Report $report): bool
    {
        return $user->institution_id !== null && $user->institution_id === $report->institution_id;
    }
}
