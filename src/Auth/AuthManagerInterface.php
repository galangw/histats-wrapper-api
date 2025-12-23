<?php

declare(strict_types=1);

namespace Histats\Auth;

interface AuthManagerInterface
{
    public function authenticate(string $email, string $password): Session;
    public function validateSession(Session $session): bool;
    public function refreshSession(Session $session): Session;
    public function destroySession(Session $session): void;
}
