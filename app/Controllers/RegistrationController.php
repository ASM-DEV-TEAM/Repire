<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\DomainException;
use App\Services\AuthService;
use Config\Services;

class RegistrationController extends BaseController
{
    public function index()
    {
        if (auth_user() !== null) {
            return redirect()->to($this->destination());
        }

        return view('auth/register', [
            'pageTitle' => 'Create Organization',
            'cardSize'  => 'lg',
        ]);
    }

    public function create()
    {
        if (auth_user() !== null) {
            return redirect()->to($this->destination());
        }

        $payload = [
            'shop_name'          => (string) $this->request->getPost('shop_name'),
            'slug'               => (string) $this->request->getPost('slug'),
            'owner_name'         => (string) $this->request->getPost('owner_name'),
            'email'              => (string) $this->request->getPost('email'),
            'password'           => (string) $this->request->getPost('password'),
            'password_confirm'   => (string) $this->request->getPost('password_confirm'),
            'currency_code'      => (string) $this->request->getPost('currency_code'),
            'tax_rate_bps'       => $this->request->getPost('tax_rate_bps'),
        ];

        $validation = Services::validation();
        $validation->setRules([
            'shop_name'        => 'required|min_length[2]|max_length[150]',
            'owner_name'       => 'required|min_length[1]|max_length[150]',
            'email'            => 'required|valid_email|max_length[190]',
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ]);

        if (! $validation->run($payload)) {
            return redirect()->to(site_url('register'))
                ->withInput()
                ->with('errors', $validation->getErrors());
        }

        try {
            $result = Services::tenantRegistration()->register($payload);
        } catch (DomainException $e) {
            return redirect()->to(site_url('register'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        session()->regenerate(true);
        Services::auth()->loginUser($result['user']);

        return redirect()->to(site_url('app/dashboard'))
            ->with('success', 'Your organization has been created. Welcome to Repire.');
    }

    private function destination(): string
    {
        return Services::context()->isPlatformScope()
            ? site_url('platform/dashboard')
            : site_url('app/dashboard');
    }
}
