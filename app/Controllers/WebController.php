<?php

declare(strict_types=1);

namespace App\Controllers;

use Phalcon\Mvc\Controller;

class WebController extends Controller
{
    public function initialize(): void
    {
        $this->view->setVar(
            'api_token',
            getenv('API_TOKEN') ?: 'dev-secret-token'
        );
    }

    public function roleAction(): void
    {
    }

    public function clientAction(): void
    {
    }

    public function managerAction(): void
    {
    }
}
