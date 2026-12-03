<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DocumentNumber
{
    /**
     * Generate a sequential, race-safe document number such as INV-260204-0001.
     * Sequence resets daily per document type.
     */
    public static function generate(string $type, string $prefix = 'DOC'): string
    {
        return DB::transaction(function () use ($type, $prefix) {
            $key = $type.':'.now()->format('Ymd');
            $row = DB::table('number_sequences')->where('key', $key)->lockForUpdate()->first();

            if (! $row) {
                try {
                    DB::table('number_sequences')->insert([
                        'key' => $key,
                        'next_number' => 2,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $number = 1;
                } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                    $row = DB::table('number_sequences')->where('key', $key)->lockForUpdate()->first();
                    $number = (int) $row->next_number;
                    DB::table('number_sequences')->where('key', $key)->increment('next_number');
                }
            } else {
                $number = (int) $row->next_number;
                DB::table('number_sequences')->where('key', $key)->increment('next_number');
            }

            return strtoupper($prefix).'-'.now()->format('ymd').'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
        });
    }
}
