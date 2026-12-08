<?php

namespace App\Services\Communication;

use Illuminate\Support\Str;

class MockCommunicationProvider implements CommunicationProviderInterface
{
    protected bool $shouldFail = false;
    protected string $failureReason = 'Mock provider simulated failure';

    public function setShouldFail(bool $fail, string $reason = 'Mock provider simulated failure'): self
    {
        $this->shouldFail = $fail;
        $this->failureReason = $reason;
        return $this;
    }

    public function sendMessage(string $phone, string $body, array $options = []): array
    {
        if ($this->shouldFail) {
            return [
                'success' => false,
                'status' => 'FAILED',
                'provider_message_id' => null,
                'error' => $this->failureReason,
            ];
        }

        return [
            'success' => true,
            'status' => 'SENT',
            'provider_message_id' => 'MOCK-MSG-' . strtoupper(Str::random(10)),
            'error' => null,
        ];
    }

    public function sendTemplate(string $phone, string $templateCode, array $variables = [], array $options = []): array
    {
        if ($this->shouldFail) {
            return [
                'success' => false,
                'status' => 'FAILED',
                'provider_message_id' => null,
                'error' => $this->failureReason,
            ];
        }

        return [
            'success' => true,
            'status' => 'SENT',
            'provider_message_id' => 'MOCK-TPL-' . strtoupper(Str::random(10)),
            'error' => null,
        ];
    }

    public function getProviderName(): string
    {
        return 'MOCK';
    }
}
