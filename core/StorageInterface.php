<?php
declare(strict_types=1);

interface StorageInterface
{
    public function connect(array $config): bool;
    public function fetchAll(string $table): array;
    public function find(string $table, int $id): ?array;
    public function insert(string $table, array $data, string $primaryKey = 'id'): int;
    public function update(string $table, int $id, array $data, string $primaryKey = 'id'): bool;
    public function delete(string $table, int $id, string $primaryKey = 'id'): bool;
    public function setupTable(string $table, array $fields, string $primaryKey = 'id'): void;
}