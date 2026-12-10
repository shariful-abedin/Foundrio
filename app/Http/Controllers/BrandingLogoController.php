<?php

namespace App\Http\Controllers;

use App\Services\SuperAdmin\CompanyLogo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The company logo for every page, the public website included. It serves
 * only the re-drawn PNG that CompanyLogo stores, never the original upload.
 */
class BrandingLogoController extends Controller
{
    public function __invoke(Request $request, CompanyLogo $logo): BinaryFileResponse
    {
        $path = $logo->pngPath();

        abort_if($path === null, 404);

        // A request naming the current version can be cached for good: a new
        // upload gets a new version, and so a new address.
        $isCurrentVersion = $request->query('v') === $logo->version();

        return response()->file($path, [
            'Content-Type' => 'image/png',
            'Cache-Control' => $isCurrentVersion ? 'public, max-age=31536000, immutable' : 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }
}
