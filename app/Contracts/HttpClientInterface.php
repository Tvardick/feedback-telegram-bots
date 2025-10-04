<?php

namespace App\Contracts;

use Illuminate\Http\Client\Response;

interface HttpClientInterface
{
    public function post(string $url, array $data): Response;
}