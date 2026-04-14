<?php

namespace App\Livewire\Concerns;

use Symfony\Component\HttpFoundation\Response;

trait AuthorizesDashboardPermissions
{
    protected function authorizeDashboardPermission(string $permission): void
    {
        $user = auth()->user();

        if (! $user || ! $user->hasPermission($permission)) {
            abort(Response::HTTP_FORBIDDEN, 'Forbidden. You do not have permission for this action.');
        }
    }
}
