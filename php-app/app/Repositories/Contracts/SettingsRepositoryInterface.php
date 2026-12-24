<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface SettingsRepositoryInterface
{
    /** @return array<string, mixed>|null */
    public function getRestaurantSettings(): ?array;

    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    public function updateRestaurantSettings(array $data): array;
}
