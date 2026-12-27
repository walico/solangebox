<?php

declare(strict_types=1);

final class ExportService
{
    public static function dir(): string
    {
        $slug = preg_replace('/[^a-z0-9_-]/i', '', (string) (Shop::current()['slug'] ?? 'shop')) ?: 'shop';
        $dir = ROOT_PATH . '/storage/exports/' . $slug;
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the exports folder.');
        }
        return $dir;
    }

    /** @return list<array<string, mixed>> */
    public static function all(string $format = ''): array
    {
        if (in_array($format, ['csv', 'pdf'], true)) {
            $stmt = db()->prepare('SELECT * FROM exports WHERE format = :format ORDER BY id DESC');
            $stmt->execute(['format' => $format]);
            return $stmt->fetchAll();
        }
        return db()->query('SELECT * FROM exports ORDER BY id DESC')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM exports WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(string $type, string $format, string $range): array
    {
        $format = $format === 'pdf' ? 'pdf' : 'csv';
        $type = in_array($type, ['receipts', 'members', 'tenders', 'zreports', 'products', 'everything'], true) ? $type : 'receipts';
        [$from, $to, $label] = self::range($range);
        $rows = self::rows($type, $from, $to);
        $name = ($type === 'members' ? 'Customers' : ucfirst($type)) . ' · ' . $label;
        $filename = $type . '-' . date('Ymd-His') . ($format === 'pdf' ? '.html' : '.csv');
        $path = self::dir() . '/' . $filename;
        if ($format === 'pdf') {
            file_put_contents($path, self::html($name, $rows));
        } else {
            $out = fopen($path, 'w');
            if ($out === false) {
                throw new RuntimeException('Could not write the export.');
            }
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }
        db()->prepare(
            'INSERT INTO exports (name, type, format, range_label, rows, file_path, user_id)
             VALUES (:name, :type, :format, :range_label, :rows, :file_path, :user_id)'
        )->execute([
            'name' => $name,
            'type' => $type,
            'format' => $format,
            'range_label' => $label,
            'rows' => max(0, count($rows) - 1),
            'file_path' => $path,
            'user_id' => Auth::id(),
        ]);
        $id = (int) db()->lastInsertId();
        ShopActivity::log('settings', 'Created export ' . $name, ['type' => 'export', 'id' => $id]);
        return self::find($id) ?: [];
    }

    public static function recordExisting(string $name, string $type, string $format, string $rangeLabel, array $rows): array
    {
        $format = $format === 'pdf' ? 'pdf' : 'csv';
        $filename = $type . '-' . date('Ymd-His') . ($format === 'pdf' ? '.html' : '.csv');
        $path = self::dir() . '/' . $filename;
        if ($format === 'pdf') {
            file_put_contents($path, self::html($name, $rows));
        } else {
            $out = fopen($path, 'w');
            if ($out === false) {
                throw new RuntimeException('Could not write the export.');
            }
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }
        db()->prepare(
            'INSERT INTO exports (name, type, format, range_label, rows, file_path, user_id)
             VALUES (:name, :type, :format, :range_label, :rows, :file_path, :user_id)'
        )->execute([
            'name' => $name,
            'type' => $type,
            'format' => $format,
            'range_label' => $rangeLabel,
            'rows' => max(0, count($rows) - 1),
            'file_path' => $path,
            'user_id' => Auth::id(),
        ]);
        return self::find((int) db()->lastInsertId()) ?: [];
    }

    public static function download(int $id): never
    {
        $row = self::find($id);
        if (!$row || empty($row['file_path']) || !is_file((string) $row['file_path'])) {
            http_response_code(404);
            exit('Export not found.');
        }
        $format = (string) $row['format'];
        if ($format === 'pdf') {
            header('Content-Type: text/html; charset=utf-8');
            header('Content-Disposition: inline; filename="' . basename((string) $row['file_path']) . '"');
        } else {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . basename((string) $row['file_path']) . '"');
        }
        readfile((string) $row['file_path']);
        exit;
    }

    public static function delete(int $id): void
    {
        $row = self::find($id);
        if (!$row) {
            return;
        }
        if (!empty($row['file_path']) && is_file((string) $row['file_path'])) {
            @unlink((string) $row['file_path']);
        }
        db()->prepare('DELETE FROM exports WHERE id = :id')->execute(['id' => $id]);
    }

    /** @return array{0:string,1:string,2:string} */
    public static function range(string $range): array
    {
        $to = date('Y-m-d 23:59:59');
        if ($range === 'today') {
            return [date('Y-m-d 00:00:00'), $to, 'Today'];
        }
        if ($range === '30d') {
            return [date('Y-m-d 00:00:00', strtotime('-29 days')), $to, 'Last 30 days'];
        }
        if ($range === 'month') {
            return [date('Y-m-01 00:00:00'), $to, date('F Y')];
        }
        return [date('Y-m-d 00:00:00', strtotime('-6 days')), $to, 'Last 7 days'];
    }

    /** @return list<list<string|int>> */
    public static function rows(string $type, string $from, string $to): array
    {
        if ($type === 'members') {
            $out = [['Name', 'Phone', 'Email', 'Tier', 'Points', 'Spent']];
            foreach (Customer::all() as $row) {
                $out[] = [$row['name'], $row['phone'] ?? '', $row['email'] ?? '', $row['tier'] ?? 'sprout', (int) ($row['points'] ?? 0), (int) ($row['spent'] ?? 0)];
            }
            return $out;
        }
        if ($type === 'tenders') {
            $out = [['Receipt', 'When', 'Tender', 'Total', 'Refunded']];
            $stmt = db()->prepare(
                "SELECT id, created_at, payment_method, total, IFNULL(refunded_amount, 0) AS refunded_amount
                 FROM orders WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
                 ORDER BY id"
            );
            $stmt->execute(['from' => $from, 'to' => $to]);
            foreach ($stmt->fetchAll() as $row) {
                $out[] = [(int) $row['id'], $row['created_at'], $row['payment_method'] ?? '', (int) $row['total'], (int) $row['refunded_amount']];
            }
            return $out;
        }
        if ($type === 'zreports') {
            $out = [['Z', 'Day', 'Net', 'Sales', 'Cash', 'Card', 'Refunds', 'Variance']];
            foreach (db()->query('SELECT * FROM z_reports ORDER BY z_number')->fetchAll() as $row) {
                $out[] = [(int) $row['z_number'], $row['day'], (int) $row['net'], (int) $row['sales_count'], (int) $row['cash'], (int) $row['card'], (int) $row['refunds'], (int) $row['variance']];
            }
            return $out;
        }
        if ($type === 'products') {
            return ReportService::exportRows('product', substr($from, 0, 10), substr($to, 0, 10));
        }
        if ($type === 'everything') {
            $out = [['Kind', 'Id', 'When', 'Detail', 'Amount']];
            foreach (Order::all(['limit' => 100]) as $order) {
                $out[] = ['receipt', (int) $order['id'], $order['created_at'], $order['customer_name'], (int) $order['total']];
            }
            foreach (Customer::all() as $member) {
                $out[] = ['customer', (int) $member['id'], $member['created_at'], $member['name'], (int) ($member['spent'] ?? 0)];
            }
            return $out;
        }
        $out = [['Receipt', 'When', 'Customer', 'Tender', 'Total', 'Status']];
        $stmt = db()->prepare(
            'SELECT id, created_at, customer_name, payment_method, total, status
             FROM orders WHERE created_at >= :from AND created_at <= :to ORDER BY id'
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        foreach ($stmt->fetchAll() as $row) {
            $out[] = [(int) $row['id'], $row['created_at'], $row['customer_name'], $row['payment_method'] ?? '', (int) $row['total'], $row['status']];
        }
        return $out;
    }

    /** @param list<list<string|int>> $rows */
    public static function html(string $title, array $rows): string
    {
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . e($title) . '</title>';
        $html .= '<style>body{font-family:DM Sans,sans-serif;padding:32px;color:#2a241c}table{border-collapse:collapse;width:100%}th,td{border-bottom:1px solid #e7e0d6;padding:8px;text-align:left;font-size:13px}h1{font-size:22px}</style></head><body>';
        $html .= '<h1>' . e($title) . '</h1><p>' . e(setting('shop_name', 'Shop')) . ' · ' . e(date('j M Y H:i')) . '</p><table>';
        $numeric = [];
        foreach (($rows[0] ?? []) as $column => $header) {
            $name = strtolower(trim((string) $header));
            if (in_array($name, ['points', 'spent', 'total', 'refunded', 'net', 'sales', 'cash', 'card', 'refunds', 'variance', 'amount', 'price', 'stock', 'sold', 'revenue', 'qty', 'quantity', 'margin', 'units', 'cost', 'profit'], true)) {
                $numeric[$column] = true;
            }
        }
        foreach ($rows as $i => $row) {
            $html .= '<tr>';
            foreach ($row as $column => $cell) {
                $tag = $i === 0 ? 'th' : 'td';
                $align = isset($numeric[$column]) ? ' style="text-align:right;font-variant-numeric:tabular-nums"' : '';
                $html .= '<' . $tag . $align . '>' . e((string) $cell) . '</' . $tag . '>';
            }
            $html .= '</tr>';
        }
        $html .= '</table><script>window.print()</script></body></html>';
        return $html;
    }
}
