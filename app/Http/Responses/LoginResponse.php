<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

/**
 * Sends each role to its own area: super administrators to
 * /super-admin/dashboard, administrators to /admin/dashboard and employees
 * to /employee/dashboard (UserRole::homeRoute()). A previously
 * intended URL is honoured only when it belongs to the signed-in user's
 * area (or the pages all staff share), so a link to an admin page never
 * bounces an employee into a 403.
 */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        /** @var User $user */
        $user = $request->user();

        $intended = (string) $request->session()->pull('url.intended', '');

        foreach ($user->role->workspacePaths() as $path) {
            $area = url($path);

            if ($intended === $area || str_starts_with($intended, $area.'/')) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route($user->role->homeRoute());
    }
}
