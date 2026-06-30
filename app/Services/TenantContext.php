<?php

namespace App\Services;

use App\Models\Organization;
use RuntimeException;

class TenantContext
{
    private ?Organization $organization = null;

    public function set(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    public function clear(): void
    {
        $this->organization = null;
    }

    public function organization(): ?Organization
    {
        return $this->organization;
    }

    public function requireOrganization(): Organization
    {
        if ($this->organization === null) {
            throw new RuntimeException('No active organization has been resolved.');
        }

        return $this->organization;
    }

    public function id(): ?int
    {
        return $this->organization?->id;
    }
}
