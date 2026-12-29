<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\DomainException;
use App\Services\AuthService;
use Config\Services;

class InviteController extends BaseController
{
    public function show(string $token)
    {
        $pending = Services::staffOnboarding()->findPendingInvite($token);

        if ($pending === null) {
            $this->response->setStatusCode(404);

            return view('auth/invite_invalid', [
                'pageTitle' => 'Invalid Invitation',
                'cardSize'  => 'md',
            ]);
        }

        return view('auth/invite', [
            'pageTitle'    => 'Accept Invitation',
            'cardSize'     => 'md',
            'token'        => $token,
            'pending'      => $pending,
        ]);
    }

    public function accept(string $token)
    {
        $pending = Services::staffOnboarding()->findPendingInvite($token);

        if ($pending === null) {
            $this->response->setStatusCode(404);

            return view('auth/invite_invalid', [
                'pageTitle' => 'Invalid Invitation',
                'cardSize'  => 'md',
            ]);
        }

        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        try {
            $result = Services::staffOnboarding()->acceptInvite($token, $email, $password);
        } catch (DomainException $e) {
            return redirect()->to(site_url('invite/' . $token))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        session()->regenerate(true);
        Services::auth()->loginUser($result['user']);

        return redirect()->to(site_url('app/dashboard'))
            ->with('success', 'Welcome to ' . ($pending['tenant']['name'] ?? 'your organization') . '.');
    }
}
