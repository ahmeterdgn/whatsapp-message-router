<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Represents a WhatsApp message
 * Uses PHP 8 constructor property promotion
 */
class Message
{
    public function __construct(
        private string $id,
        private string $from,
        private string $fromName,
        private string $type,
        private string $content,
        private int $timestamp,
        private ?string $mediaId = null,
        private ?string $mediaUrl = null
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getFrom(): string
    {
        return $this->from;
    }

    public function getFromName(): string
    {
        return $this->fromName;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    public function getMediaId(): ?string
    {
        return $this->mediaId;
    }

    public function getMediaUrl(): ?string
    {
        return $this->mediaUrl;
    }

    public function hasMedia(): bool
    {
        return $this->mediaId !== null || $this->mediaUrl !== null;
    }
}
