<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class OAuthService
{
    private $httpClient;
    private $config;

    public function __construct()
    {
        $this->httpClient = new Client(['timeout' => 30]);
        $this->config = config('oauth.sso_server');
    }

    public function getAuthorizationUrl($state = null)
    {
        $params = [
            'response_type' => 'code',
            'client_id' => $this->config['client_id'],
            'redirect_uri' => $this->config['redirect_uri'],
            'scope' => $this->config['scopes'],
            'state' => $state ?? bin2hex(random_bytes(16)),
        ];

        return $this->config['base_url'] . '/oauth/authorize?' . http_build_query($params);
    }

    public function getAccessToken($code)
    {
        try {
            $response = $this->httpClient->post($this->config['base_url'] . '/api/oauth/token', [
                'form_params' => [
                    'grant_type' => 'authorization_code',
                    'client_id' => $this->config['client_id'],
                    'client_secret' => $this->config['client_secret'],
                    'redirect_uri' => $this->config['redirect_uri'],
                    'code' => $code,
                ],
                'headers' => ['Accept' => 'application/json'],
            ]);

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            throw new \Exception('Token request failed: ' . $e->getMessage());
        }
    }

    public function getUserInfo($accessToken)
    {
        try {
            $response = $this->httpClient->get($this->config['base_url'] . '/api/oauth/userinfo', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Accept' => 'application/json',
                ],
            ]);

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            throw new \Exception('User info request failed: ' . $e->getMessage());
        }
    }
}