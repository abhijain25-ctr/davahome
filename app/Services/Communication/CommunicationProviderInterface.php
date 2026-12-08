<?php

namespace App\Services\Communication;

interface CommunicationProviderInterface
{
    public function sendMessage(string $phone, string $body, array $options = []): array;

    public function sendTemplate(string $phone, string $templateCode, array $variables = [], array $options = []): array;

    public function getProviderName(): string;
}
