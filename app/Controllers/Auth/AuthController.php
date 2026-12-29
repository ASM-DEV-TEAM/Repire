<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;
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

    public function attempt(): RedirectResponse
    {
        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        $validation = Services::validation();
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

        $welcomeName = (string) (is_array($result['user']) ? ($result['user']['full_name'] ?? $result['user']['email'] ?? '') : '');

        $intended = session()->get('intended_url');
        if (is_string($intended) && $intended !== '') {
            session()->remove('intended_url');

            return redirect()->to($intended)
                ->with('success', 'Welcome back, ' . $welcomeName);
        }

        return redirect()->to($this->destination())
            ->with('success', 'Welcome back, ' . $welcomeName);
    }

    public function logout(): RedirectResponse
    {
        Services::auth()->logout();
        session()->regenerate(true);

        return redirect()->to(site_url('login'))
            ->with('success', 'You have been signed out.');
    }

    private function destination(): string
    {
        return site_url('dashboard');
    }
}
