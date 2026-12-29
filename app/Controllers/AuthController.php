<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use Config\Services;

class AuthController extends BaseController
{
    public function login()
    {
        if (auth_user() !== null) {
            $intended = session()->get('intended_url');
            if (is_string($intended) && $intended !== '') {
                session()->remove('intended_url');
                return redirect()->to($intended);
            }
            return redirect()->to($this->destination());
        }

        return view('auth/login', [
            'pageTitle' => 'Sign In',
            'cardSize'  => 'md',
        ]);
    }

    public function attempt(): \CodeIgniter\HTTP\RedirectResponse
    {
        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        $validation = \Config\Services::validation();
        $validation->setRules([
            'email'    => 'required|valid_email',
            'password' => 'required',
        ]);

        if (! $validation->run(['email' => $email, 'password' => $password])) {
            return redirect()->to(site_url('login'))
                ->withInput()
                ->with('errors', $validation->getErrors());
        }

        $result = Services::auth()->attempt($email, $password, (string) $this->request->getIPAddress());

        if (! $result['success']) {
            return redirect()->to(site_url('login'))
                ->withInput()
                ->with('error', (string) $result['message']);
        }

        session()->regenerate(true);
        Services::auth()->loginUser($result['user']);

        $intended = session()->get('intended_url');
        if (is_string($intended) && $intended !== '') {
            session()->remove('intended_url');
            return redirect()->to($intended)
                ->with('success', 'Welcome back, ' . (string) (is_array($result['user']) ? ($result['user']['full_name'] ?? $result['user']['email'] ?? '') : ''));
        }

        return redirect()->to($this->destination())
            ->with('success', 'Welcome back, ' . (string) (is_array($result['user']) ? ($result['user']['full_name'] ?? $result['user']['email'] ?? '') : ''));
    }

    public function logout(): \CodeIgniter\HTTP\RedirectResponse
    {
        Services::auth()->logout();
        session()->regenerate(true);

        return redirect()->to(site_url('login'))
            ->with('success', 'You have been signed out.');
    }

    private function destination(): string
    {
        $context = Services::context();

        return site_url('dashboard');
    }
}
