<?php

namespace App\Services\Parsers;

use Generator;
use Override;
use App\Services\Parsers\AbstractCsvParser;
use App\Services\Parsers\Contracts\FileParserInterface;

class CsvParser extends AbstractCsvParser implements FileParserInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    #[Override]
    public function getHeaders(string $filePath, string $separator): array
    {
        $file = $this->openFile($filePath, $separator);
        $headers = $file->current();

        return $headers !== false ? $headers : [];
    }

    #[Override]
    public function parse(string $filePath, string $separator): Generator
    {
        $file = $this->openFile($filePath, $separator);
        
        $headers = $file->current();
        $file->next();

        while(!$file->eof()) {
            $row = $file->current();

            if(!empty($row) && count($headers) == count($row))
                yield array_combine($headers, $row);

            $file->next();
        }
    }

    #[Override]
    public function totalRows(string $filePath, string $separator, bool $withHeaders): int
    {
        $file = $this->openFile($filePath, $separator);
        $file->seek(PHP_INT_MAX);
        return $withHeaders ? $file->key() : ($file->key() - 1);
    }
}