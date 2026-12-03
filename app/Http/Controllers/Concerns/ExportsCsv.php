<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait ExportsCsv
{
    /**
     * Stream a CSV download that opens cleanly in Excel.
     */
    protected function csv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '-', $filename).'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                fputcsv($out, is_array($row) ? $row : (array) $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
