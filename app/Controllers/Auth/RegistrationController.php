<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Exceptions\DomainException;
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

        $password = (string) $this->request->getPost('password');
        $passwordConfirm = $this->request->getPost('password_confirm');
        $passwordConfirm = $passwordConfirm === null ? $password : (string) $passwordConfirm;

        $payload = [
            'shop_name'        => (string) $this->request->getPost('shop_name'),
            'email'            => (string) $this->request->getPost('email'),
            'password'         => $password,
            'password_confirm' => $passwordConfirm,
            // Optional fields (kept for backward compatibility / future use)
            'slug'             => (string) $this->request->getPost('slug'),
            'owner_name'       => (string) $this->request->getPost('owner_name'),
            'first_name'       => (string) $this->request->getPost('first_name'),
            'last_name'        => (string) $this->request->getPost('last_name'),
            'currency_code'    => (string) $this->request->getPost('currency_code'),
            'tax_rate_bps'     => $this->request->getPost('tax_rate_bps'),
        ];

        $validation = Services::validation();
        $validation->setRules([
            'shop_name' => 'required|min_length[2]|max_length[150]',
            'email'     => 'required|valid_email|max_length[190]',
            'password'  => 'required|min_length[8]',
        ]);

        $errors = [];
        if (! $validation->run($payload)) {
            $errors = $validation->getErrors();
        }

        if ($passwordConfirm !== $password) {
            $errors['password_confirm'] = 'Password confirmation does not match.';
        }

        if ($errors !== []) {
            return redirect()->to(site_url('register'))
                ->withInput()
                ->with('errors', $errors);
        }

        try {
            $result = Services::tenantRegistration()->register($payload);
        } catch (DomainException $e) {
            return redirect()->to(site_url('register'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $tenantStatus = (string) ($result['tenant']['status'] ?? 'active');
        if ($tenantStatus === 'pending') {
            return redirect()->to(site_url('login'))
                ->with('success', 'Registration submitted. Your organization is pending admin approval before you can sign in.');
        }

        session()->regenerate(true);
        Services::auth()->loginUser($result['user']);

        return redirect()->to(site_url('dashboard'))
            ->with('success', 'Your organization has been created. Welcome to Repire.');
    }

    private function destination(): string
    {
        return site_url('dashboard');
    }
}
