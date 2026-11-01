<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Fortify;

/**
 * Signing out of the admin panel returns to the admin sign-in page with a
 * confirmation; signing out anywhere else returns to the website.
 */
class LogoutResponse implements LogoutResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', JsonResponse::HTTP_NO_CONTENT);
        }

        if ($request->routeIs('admin.logout')) {
            return redirect()->route('admin.login')->with('status', __('You have been signed out.'));
        }

        return redirect(Fortify::redirects('logout', '/'));
    }
}
