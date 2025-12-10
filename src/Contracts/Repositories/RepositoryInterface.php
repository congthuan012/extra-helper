<?php


namespace Thuan\ExtraHelper\Contracts\Repositories;

interface RepositoryInterface
{
    public function find(int $id, string $column = 'id'): mixed;
    public function updateCaseWhen($columnCondition, $columnUpdate, array $arrDataUpdate = [], array $additionalConditions = []): bool;
}