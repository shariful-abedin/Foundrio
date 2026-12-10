<?php

namespace App\View\Components\Site;

use App\Services\SuperAdmin\CompanyLogo;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The browser-tab icon for every layout: the logo the Super Admin uploaded,
 * or the built-in favicon while none is set.
 */
class Favicon extends Component
{
    /**
     * The uploaded logo's address, or null for the built-in icon.
     */
    public ?string $logoUrl;

    public function __construct(CompanyLogo $logo)
    {
        $this->logoUrl = $logo->publicUrl();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.site.favicon');
    }
}
