<?php

namespace App\Services\Parsers\Contracts;

interface FileParserInterface
{
    public function parse(string $filePath, string $separator): iterable;
    public function getHeaders(string $filePath, string $separator): array;
    public function totalRows(string $filePath, string $separator, bool $withHeaders): int;
}
