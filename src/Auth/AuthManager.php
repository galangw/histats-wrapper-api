<?php

declare(strict_types=1);

namespace Histats\Auth;

use DateTime;
use Histats\Exception\InvalidCredentialsException;
use Histats\Exception\SessionExpiredException;
use Histats\Http\HttpClient;

class AuthManager implements AuthManagerInterface
{
    private const LOGIN_URL = 'https://www.histats.com/viewstats/?DOLOGIN=1';
    private const CONTROL_PANEL_URL = 'https://www.histats.com/viewstats/?act=1';
    
    private ?Session $currentSession = null;

    public function __construct(private HttpClient $httpClient) {}

    public function authenticate(string $email, string $password): Session
    {
        // Submit login form
        $response = $this->httpClient->post(self::LOGIN_URL, [
            'form_params' => [
                'u_email' => $email,
                'u_password' => $password,
                'B1' => 'Login',
            ],
            'allow_redirects' => true,
        ]);

        $body = (string) $response->getBody();
        
        // Check for login failure indicators
        if (str_contains($body, 'Invalid login') || 
            str_contains($body, 'try again') ||
            str_contains($body, 'password-protected')) {
            throw new InvalidCredentialsException('Invalid email or password');
        }

        // Check for successful login indicators
        $isLoggedIn = str_contains($body, 'Control panel') && 
                      str_contains($body, 'DOLOGOUT') &&
                      !str_contains($body, 'please LOGIN');

        if (!$isLoggedIn) {
            throw new InvalidCredentialsException('Login failed - unable to access control panel');
        }

        $cookies = $this->httpClient->getCookies();
        $sessionId = $this->extractSessionId($cookies);

        $this->currentSession = new Session(
            sessionId: $sessionId,
            cookies: $cookies,
            createdAt: new DateTime(),
            expiresAt: new DateTime('+24 hours'),
            isValid: true
        );

        return $this->currentSession;
    }

    public function validateSession(Session $session): bool
    {
        if ($session->isExpired()) {
            return false;
        }

        try {
            $response = $this->httpClient->get(self::CONTROL_PANEL_URL);
            $body = (string) $response->getBody();
            
            // Check if we're still logged in
            return str_contains($body, 'DOLOGOUT') && 
                   str_contains($body, 'Control panel') &&
                   !str_contains($body, 'please LOGIN');
        } catch (\Exception $e) {
            return false;
        }
    }

    public function refreshSession(Session $session): Session
    {
        if (!$session->isExpired() && $this->validateSession($session)) {
            return $session;
        }

        throw new SessionExpiredException('Session expired and cannot be refreshed without credentials');
    }

    public function destroySession(Session $session): void
    {
        // Logout from Histats
        try {
            $this->httpClient->get('https://www.histats.com/viewstats/?DOLOGOUT=1');
        } catch (\Exception $e) {
            // Ignore logout errors
        }
        
        $this->currentSession = null;
    }

    public function getCurrentSession(): ?Session
    {
        return $this->currentSession;
    }

    public function hasValidSession(): bool
    {
        return $this->currentSession !== null && 
               !$this->currentSession->isExpired() && 
               $this->currentSession->isValid;
    }

    private function extractSessionId(array $cookies): string
    {
        foreach ($cookies as $cookie) {
            $name = $cookie['Name'] ?? $cookie['name'] ?? '';
            if (str_contains(strtolower($name), 'acc') || str_contains(strtolower($name), 'sess')) {
                return $cookie['Value'] ?? $cookie['value'] ?? '';
            }
        }
        
        return uniqid('histats_', true);
    }
}
