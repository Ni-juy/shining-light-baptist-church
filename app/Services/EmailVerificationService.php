<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EmailVerificationService
{
     public string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.email_verification.api_key');
    }

    public function verify(string $email): bool
{
    $caPath = base_path('cacert.pem');

    $response = Http::withOptions([
        'verify' => $caPath
    ])->get('https://emailvalidation.abstractapi.com/v1/', [
        'api_key' => $this->apiKey,
        'email' => $email,
    ]);

    if ($response->successful()) {
        $data = $response->json();
        return isset($data['deliverability']) && $data['deliverability'] === 'DELIVERABLE';
    }

    return false;
}

}
