<?php

declare(strict_types=1);

namespace E2060\Security;

final class TemporaryPasswordGenerator
{
    public static function generate(): string
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*';
        $password = '';
        for ($index = 0, $length = 18; $index < $length; $index++) {
            $password .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $password;
    }

    public static function generateRegistrationAdmin(): string
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $password = '2027EBAS!';
        for ($index = 0, $length = 8; $index < $length; $index++) {
            $password .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $password;
    }
}
