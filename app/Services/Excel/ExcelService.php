<?php

namespace App\Services\Excel;

use Rap2hpoutre\FastExcel\FastExcel;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExcelService
{
    /**
     * Download an array of rows or generator as XLSX streamed response.
     *
     * @param  iterable  $rows
     */
    public function download(iterable $rows, string $filename): StreamedResponse
    {
        return (new FastExcel($rows))->download($filename);
    }

    /**
     * Import rows from an uploaded file path.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function import(string $filePath): \Illuminate\Support\Collection
    {
        return (new FastExcel)->import($filePath);
    }
}
