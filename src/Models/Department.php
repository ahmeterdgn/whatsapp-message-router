<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Represents a department for message routing
 */
class Department
{
    public function __construct(
        private string $id,
        private string $name,
        private string $email
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }
}
