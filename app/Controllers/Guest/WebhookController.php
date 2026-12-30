<?php

declare(strict_types=1);

namespace App\Controllers\Guest;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class WebhookController extends BaseController
{
    public function subscription(): ResponseInterface
    {
        return $this->response
            ->setStatusCode(501)
            ->setJSON([
                'ok' => false,
                'message' => 'Subscription webhook provider is not configured.',
            ]);
    }
}
