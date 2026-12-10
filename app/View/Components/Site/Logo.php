<?php

namespace App\View\Components\Site;

use App\Services\SuperAdmin\CompanyLogo;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The company logo and name, used by the public website, the sign-in pages
 * and the admin and employee panels. Shows the logo the Super Admin
 * uploaded (Settings), or the built-in Foundrio mark while none is set.
 */
class Logo extends Component
{
    /**
     * The uploaded logo's address, or null for the built-in mark.
     */
    public ?string $logoUrl;

    public function __construct(CompanyLogo $logo, public string $size = 'md')
    {
        $this->logoUrl = $logo->publicUrl();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.site.logo');
    }
}
