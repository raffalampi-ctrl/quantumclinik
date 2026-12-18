<?php

namespace App\Domain\Tenancy;

use App\Domain\Tenancy\Models\Clinic;
use App\Domain\Tenancy\Models\ClinicMembership;
use RuntimeException;

final class ClinicContext
{
    private ?Clinic $clinic = null;

    private ?ClinicMembership $membership = null;

    public function set(Clinic $clinic, ?ClinicMembership $membership = null): void
    {
        $this->clinic = $clinic;
        $this->membership = $membership;
    }

    public function clear(): void
    {
        $this->clinic = null;
        $this->membership = null;
    }

    public function clinic(): ?Clinic
    {
        return $this->clinic;
    }

    public function membership(): ?ClinicMembership
    {
        return $this->membership;
    }

    public function id(): ?int
    {
        return $this->clinic?->id;
    }

    public function hasClinic(): bool
    {
        return $this->clinic !== null;
    }

    public function require(): Clinic
    {
        if ($this->clinic === null) {
            throw new RuntimeException('No active clinic resolved in ClinicContext.');
        }

        return $this->clinic;
    }
}
