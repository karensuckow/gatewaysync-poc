<?php

namespace App\Services\Parsers;

use InvalidArgumentException;
use RuntimeException;
use SplFileObject;

abstract class AbstractCsvParser
{
    protected function openFile(string $filePath, string $separator): SplFileObject
    {
        try {
            $file = new SplFileObject($filePath, 'r');
        
            $file->setFlags(
                SplFileObject::READ_CSV |
                SplFileObject::SKIP_EMPTY |
                SplFileObject::DROP_NEW_LINE
            );

            $file->setCsvControl($separator);

            return $file;

        } catch (RuntimeException $e) {
            throw new InvalidArgumentException("The uploaded file coult not be read. Please check if it is a valid file and try again.");
        }
    }
}
