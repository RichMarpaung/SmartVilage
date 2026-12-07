<?php

namespace App\Http\Controllers;

use App\Livewire\Dashboard;
use App\Support\PortalPages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PortalPageController extends Controller
{
    /**
     * Beranda portal. Mendukung URL modular bersih dan kompatibilitas parameter query ?page=...
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (! session()->has('smart_village_role')) {
            return redirect()->route('home');
        }

        $legacyPage = $request->query('page');

        if (is_string($legacyPage) && $legacyPage !== '' && $legacyPage !== 'dashboard' && ! ctype_digit($legacyPage)) {
            $page = $legacyPage === 'citizen_status' ? 'citizen_services' : $legacyPage;

            return $this->render($page, strict: false);
        }

        return $this->render('dashboard');
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! session()->has('smart_village_role')) {
            return redirect()->route('home');
        }

        return $this->render((string) $request->route()->defaults['portalPage'], strict: true);
    }

    private function render(string $page, bool $strict = false): View
    {
        $shellData = app(Dashboard::class)->resolveShellData($page, strictPage: $strict);

        return view('pages.dashboard', $shellData);
    }
}
