<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;

class ParserController extends Controller
{
    public function parse(Request $request)
    {
        $text = $request->input('message');

        // Bersihkan simbol WA
        $clean = preg_replace('/[*_]/', '', $text);

        // Split baris
        $lines = array_values(array_filter(array_map('trim', explode("\n", $clean))));

        $result = [
            "date" => null,
            "origin" => null,
            "items" => [],
            "safetyNote" => null
        ];

        foreach ($lines as $line) {

        $lineLower = strtolower($line);

        // DATE
        if (!$result['date'] && preg_match('/\d{1,2}\s+[a-zA-Z]+\s+\d{4}/', $line)) {
            $result['date'] = $this->parseDate($line);
        }

        // ORIGIN 
        if (str_contains($lineLower, 'origin')) {
            $result['origin'] = trim(preg_replace('/origin/i', '', $line));
        }

        if (str_contains($lineLower, 'pastikan')) {
            $result['safetyNote'] = trim($line);
        }

        // ITEM
        if (preg_match('/\d+\s*cbm/i', $line)) {
            $result['items'][] = $this->parseItem($line);
        }
    }

        return response()->json($result);
    }

    private function parseItem($line)
    {
        $original = $line;

        $line = preg_replace('/urgent/i', '', $line);

        $item = [
            "destinations" => [],
            "volumeCbm" => null,
            "unitCount" => null,
            "poDate" => null,
            "notes" => null
        ];
        // VOLUME
        // =====================
        preg_match('/(\d+)\s*cbm/i', $line, $vol);
        $item['volumeCbm'] = isset($vol[1]) ? (int)$vol[1] : null;

        // =====================
        // UNIT
        // =====================
        preg_match('/(\d+)\s*unit/i', $line, $unit);
        $item['unitCount'] = isset($unit[1]) ? (int)$unit[1] : null;

        // =====================
        // NOTES
        // =====================
        preg_match_all('/\((.*?)\)/', $original, $notes);
        if (!empty($notes[1])) {
            $item['notes'] = implode(', ', $notes[1]);
        }

        // =====================
        // PO DATE
        // =====================
        preg_match('/po.*?(\d{1,2}.*?\d{2,4})/i', $original, $po);
        if ($po) {
            $item['poDate'] = $this->parseDate($po[1]);
        }

        // =====================
        // DESTINATIONS
        // =====================

        // Ambil bagian sebelum angka
        $dest = preg_split('/\d+/', $original)[0];

        // Bersihkan kata tidak penting
        $dest = preg_replace('/cbm|unit/i', '', $dest);

        // Split berdasarkan +
        $destParts = explode('+', $dest);

        $item['destinations'] = array_map(function ($d) {
            return trim($d);
        }, $destParts);

        return $item;
    }

    private function parseDate($date)
    {
        $bulan = [
            'januari' => '01','jan' => '01',
            'februari' => '02','feb' => '02',
            'maret' => '03','mar' => '03',
            'april' => '04','apr' => '04',
            'mei' => '05',
            'juni' => '06','jun' => '06',
            'juli' => '07','jul' => '07',
            'agustus' => '08','agu' => '08',
            'september' => '09','sep' => '09',
            'oktober' => '10','okt' => '10',
            'november' => '11','nov' => '11',
            'desember' => '12','des' => '12'
        ];

        $date = strtolower($date);

        // Hapus hari
        $date = preg_replace('/^[a-z]+,?\s*/', '', $date);

        // Convert bulan
        foreach ($bulan as $key => $val) {
            $date = str_replace($key, $val, $date);
        }

        try {
            return Carbon::createFromFormat('d m Y', $date)->format('Y-m-d');
        } catch (\Exception $e) {
            try {
                return Carbon::parse($date)->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }
    }
}