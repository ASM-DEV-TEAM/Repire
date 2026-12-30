<?php

declare(strict_types=1);

namespace App\Controllers\Guest;

use App\Contracts\PublicPage;
use App\Controllers\BaseController;
use App\Models\SubscriptionPlanModel;
use CodeIgniter\HTTP\RedirectResponse;

class Home extends BaseController implements PublicPage
{
    public function index(): string|RedirectResponse
    {
        helper('auth');

        $hasMarker = (string) ($this->request->getCookie('repire_last_auth') ?? '') === '1';
        $user      = auth_user();

        if (is_array($user) && $user !== []) {
            mark_known_device();
            return redirect()->to(site_url('dashboard'));
        }

        if ($hasMarker) {
            clear_known_device();
        }

        $plans = [];

        try {
            $plans = (new SubscriptionPlanModel())
                ->where('is_active', 1)
                ->where('code !=', 'free')
                ->orderBy('price_cents', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();
        } catch (\Throwable) {
            // Landing page should remain available even when plan data is unavailable.
            $plans = [];
        }

        return view('home', [
            'pageTitle'        => 'Home',
            'plans'            => $plans,
            'currentLocale'    => service('request')->getLocale(),
            'supportedLocales' => config('App')->supportedLocales,
        ]);
    }
}

