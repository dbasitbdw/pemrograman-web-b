<?php
class Csv {
    public static function safe($value): string {
        $value = (string) $value;
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }
    public static function download(string $filename, array $headers, array $rows): void {
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) ?: 'export.csv';
        header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="' . $filename . '"'); header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'wb'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out, $headers, ';', '"', '');
        foreach ($rows as $row) fputcsv($out, array_map([self::class, 'safe'], array_values($row)), ';', '"', '');
        fclose($out); exit;
    }
}
