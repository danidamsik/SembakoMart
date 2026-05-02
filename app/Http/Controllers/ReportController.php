<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Support\ProfitCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ReportController extends Controller
{
    private const REPORTS = [
        'sales' => 'Laporan Penjualan',
        'purchases' => 'Laporan Pembelian',
        'expenses' => 'Laporan Pengeluaran',
        'stock' => 'Laporan Stok',
        'low-stock' => 'Laporan Stok Menipis',
        'profit' => 'Laporan Laba Sederhana',
    ];

    private const DATE_REQUIRED = ['sales', 'purchases', 'expenses', 'profit'];

    public function index(): Response
    {
        return Inertia::render('Reports/Index', [
            'reports' => $this->reportMenu(),
        ]);
    }

    public function show(Request $request, string $report): Response
    {
        abort_unless(array_key_exists($report, self::REPORTS), 404);

        $filters = $this->filters($request);
        $dateMissing = $this->requiresDate($report) && (! $filters['date_from'] || ! $filters['date_to']);
        $dataset = $dateMissing ? $this->emptyDataset($report) : $this->dataset($report, $filters, true);

        return Inertia::render('Reports/Show', [
            'reports' => $this->reportMenu(),
            'report' => [
                'key' => $report,
                'title' => self::REPORTS[$report],
                'requiresDate' => $this->requiresDate($report),
                'dateMissing' => $dateMissing,
            ],
            'columns' => $dataset['columns'],
            'rows' => $dataset['rows'],
            'summary' => $dataset['summary'],
            'filters' => $filters,
            'suppliers' => DB::table('suppliers')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(array_key_exists($report, self::REPORTS), 404);

        $validated = $request->validate([
            'format' => ['required', Rule::in(['pdf', 'xlsx'])],
            'date_from' => [$this->requiresDate($report) ? 'required' : 'nullable', 'date'],
            'date_to' => [$this->requiresDate($report) ? 'required' : 'nullable', 'date', 'after_or_equal:date_from'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
        ]);

        $filters = $this->filters(new Request($validated));
        $dataset = $this->dataset($report, $filters, false);
        $format = $validated['format'];
        $filename = $this->filename($report, $format, $filters);
        $content = $format === 'pdf'
            ? $this->makePdf(self::REPORTS[$report], $dataset, $filters)
            : $this->makeXlsx(self::REPORTS[$report], $dataset);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'export_report',
            'module' => 'reports',
            'description' => 'Export '.$this->titleForLog($report).' format '.$format,
            'reference_type' => 'reports',
            'reference_id' => null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'payload' => [
                'report' => $report,
                'format' => $format,
                'filters' => $filters,
            ],
        ]);

        return response()->streamDownload(
            fn () => print($content),
            $filename,
            ['Content-Type' => $format === 'pdf'
                ? 'application/pdf'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function dataset(string $report, array $filters, bool $paginated): array
    {
        return match ($report) {
            'sales' => $this->salesDataset($filters, $paginated),
            'purchases' => $this->purchasesDataset($filters, $paginated),
            'expenses' => $this->expensesDataset($filters, $paginated),
            'stock' => $this->stockDataset(false, $paginated),
            'low-stock' => $this->stockDataset(true, $paginated),
            'profit' => $this->profitDataset($filters, $paginated),
        };
    }

    private function salesDataset(array $filters, bool $paginated): array
    {
        $query = Sale::query()
            ->with(['customer:id,name', 'user:id,name'])
            ->withCount('items')
            ->where('status', 'completed')
            ->whereDate('sale_date', '>=', $filters['date_from'])
            ->whereDate('sale_date', '<=', $filters['date_to'])
            ->latest('sale_date');

        $rows = $this->collectRows($query, $paginated)->map(fn (Sale $sale): array => [
            'code' => $sale->sale_code,
            'date' => $sale->sale_date?->format('Y-m-d H:i'),
            'customer' => $sale->customer?->name ?? 'Umum',
            'cashier' => $sale->user?->name ?? '-',
            'items' => (int) ($sale->items_count ?? 0),
            'total' => (float) $sale->total_amount,
            'payment' => $sale->payment_method,
        ]);

        return [
            'columns' => $this->columns([
                'code' => 'Kode', 'date' => 'Tanggal', 'customer' => 'Customer', 'cashier' => 'Kasir',
                'items' => 'Item', 'total' => 'Total', 'payment' => 'Bayar',
            ], ['items', 'total']),
            'rows' => $rows,
            'summary' => ['total_sales' => $rows->sum('total'), 'transactions' => $rows->count()],
        ];
    }

    private function purchasesDataset(array $filters, bool $paginated): array
    {
        $query = Purchase::query()
            ->with(['supplier:id,name', 'user:id,name'])
            ->withCount('items')
            ->where('status', 'completed')
            ->whereDate('purchase_date', '>=', $filters['date_from'])
            ->whereDate('purchase_date', '<=', $filters['date_to'])
            ->when($filters['supplier_id'], fn ($query, $supplierId) => $query->where('supplier_id', $supplierId))
            ->latest('purchase_date');

        $rows = $this->collectRows($query, $paginated)->map(fn (Purchase $purchase): array => [
            'code' => $purchase->purchase_code,
            'date' => $purchase->purchase_date?->format('Y-m-d'),
            'supplier' => $purchase->supplier?->name ?? '-',
            'user' => $purchase->user?->name ?? '-',
            'items' => (int) ($purchase->items_count ?? 0),
            'total' => (float) $purchase->total_amount,
        ]);

        return [
            'columns' => $this->columns([
                'code' => 'Kode', 'date' => 'Tanggal', 'supplier' => 'Supplier', 'user' => 'User',
                'items' => 'Item', 'total' => 'Total',
            ], ['items', 'total']),
            'rows' => $rows,
            'summary' => ['total_purchases' => $rows->sum('total'), 'transactions' => $rows->count()],
        ];
    }

    private function expensesDataset(array $filters, bool $paginated): array
    {
        $query = Expense::query()
            ->with('user:id,name')
            ->whereDate('expense_date', '>=', $filters['date_from'])
            ->whereDate('expense_date', '<=', $filters['date_to'])
            ->latest('expense_date');

        $rows = $this->collectRows($query, $paginated)->map(fn (Expense $expense): array => [
            'date' => $expense->expense_date?->format('Y-m-d'),
            'category' => $expense->category,
            'description' => $expense->description,
            'user' => $expense->user?->name ?? '-',
            'amount' => (float) $expense->amount,
        ]);

        return [
            'columns' => $this->columns([
                'date' => 'Tanggal', 'category' => 'Kategori', 'description' => 'Deskripsi',
                'user' => 'User', 'amount' => 'Nominal',
            ], ['amount']),
            'rows' => $rows,
            'summary' => ['total_expenses' => $rows->sum('amount'), 'records' => $rows->count()],
        ];
    }

    private function stockDataset(bool $lowOnly, bool $paginated): array
    {
        $query = Product::query()
            ->with(['category:id,name', 'unit:id,symbol'])
            ->when($lowOnly, fn ($query) => $query->whereColumn('stock', '<=', 'low_stock_threshold'))
            ->orderBy('stock')
            ->orderBy('name');

        $rows = $this->collectRows($query, $paginated)->map(fn (Product $product): array => [
            'code' => $product->code,
            'product' => $product->name,
            'category' => $product->category?->name,
            'unit' => $product->unit?->symbol,
            'stock' => (float) $product->stock,
            'threshold' => (float) $product->low_stock_threshold,
            'status' => (float) $product->stock <= 0 ? 'Habis' : ((float) $product->stock <= (float) $product->low_stock_threshold ? 'Menipis' : 'Aman'),
        ]);

        return [
            'columns' => $this->columns([
                'code' => 'Kode', 'product' => 'Produk', 'category' => 'Kategori', 'unit' => 'Satuan',
                'stock' => 'Stok', 'threshold' => 'Batas', 'status' => 'Status',
            ], ['stock', 'threshold']),
            'rows' => $rows,
            'summary' => ['products' => $rows->count(), 'stock_total' => $rows->sum('stock')],
        ];
    }

    private function profitDataset(array $filters, bool $paginated): array
    {
        $query = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'completed')
            ->whereDate('sales.sale_date', '>=', $filters['date_from'])
            ->whereDate('sales.sale_date', '<=', $filters['date_to'])
            ->selectRaw('products.code, products.name as product, SUM(sale_items.quantity) as quantity, SUM(sale_items.subtotal) as revenue, SUM(sale_items.quantity * sale_items.purchase_price_snapshot) as cost')
            ->groupBy('products.id', 'products.code', 'products.name')
            ->orderByDesc('revenue');

        $rows = $this->collectRows($query, $paginated)->map(fn ($row): array => [
            'code' => $row->code,
            'product' => $row->product,
            'quantity' => (float) $row->quantity,
            'revenue' => (float) $row->revenue,
            'cost' => (float) $row->cost,
            'gross_profit' => ProfitCalculator::gross((float) $row->revenue, (float) $row->cost),
        ]);

        return [
            'columns' => $this->columns([
                'code' => 'Kode', 'product' => 'Produk', 'quantity' => 'Qty',
                'revenue' => 'Penjualan', 'cost' => 'HPP', 'gross_profit' => 'Laba Kotor',
            ], ['quantity', 'revenue', 'cost', 'gross_profit']),
            'rows' => $rows,
            'summary' => ['revenue' => $rows->sum('revenue'), 'cost' => $rows->sum('cost'), 'gross_profit' => $rows->sum('gross_profit')],
        ];
    }

    private function collectRows($query, bool $paginated): Collection
    {
        return $paginated ? $query->limit(200)->get() : $query->get();
    }

    private function emptyDataset(string $report): array
    {
        $dataset = $this->dataset($report === 'profit' ? 'stock' : ($report === 'low-stock' ? 'low-stock' : 'stock'), ['date_from' => null, 'date_to' => null, 'supplier_id' => null], true);

        return ['columns' => $this->columnsFor($report), 'rows' => collect(), 'summary' => []];
    }

    private function columnsFor(string $report): array
    {
        return match ($report) {
            'sales' => $this->columns(['code' => 'Kode', 'date' => 'Tanggal', 'customer' => 'Customer', 'cashier' => 'Kasir', 'items' => 'Item', 'total' => 'Total', 'payment' => 'Bayar'], ['items', 'total']),
            'purchases' => $this->columns(['code' => 'Kode', 'date' => 'Tanggal', 'supplier' => 'Supplier', 'user' => 'User', 'items' => 'Item', 'total' => 'Total'], ['items', 'total']),
            'expenses' => $this->columns(['date' => 'Tanggal', 'category' => 'Kategori', 'description' => 'Deskripsi', 'user' => 'User', 'amount' => 'Nominal'], ['amount']),
            'profit' => $this->columns(['code' => 'Kode', 'product' => 'Produk', 'quantity' => 'Qty', 'revenue' => 'Penjualan', 'cost' => 'HPP', 'gross_profit' => 'Laba Kotor'], ['quantity', 'revenue', 'cost', 'gross_profit']),
            default => $this->columns(['code' => 'Kode', 'product' => 'Produk', 'category' => 'Kategori', 'unit' => 'Satuan', 'stock' => 'Stok', 'threshold' => 'Batas', 'status' => 'Status'], ['stock', 'threshold']),
        };
    }

    private function filters(Request $request): array
    {
        return [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'supplier_id' => $request->query('supplier_id'),
        ];
    }

    private function columns(array $labels, array $right = []): array
    {
        return collect($labels)->map(fn ($label, $key) => [
            'key' => $key,
            'label' => $label,
            'align' => in_array($key, $right, true) ? 'right' : 'left',
        ])->values()->all();
    }

    private function reportMenu(): array
    {
        return collect(self::REPORTS)->map(fn ($title, $key) => ['key' => $key, 'title' => $title])->values()->all();
    }

    private function requiresDate(string $report): bool
    {
        return in_array($report, self::DATE_REQUIRED, true);
    }

    private function filename(string $report, string $format, array $filters): string
    {
        $range = $filters['date_from'] && $filters['date_to'] ? '-'.$filters['date_from'].'-'.$filters['date_to'] : '-'.now()->format('Y-m-d');

        return 'sembakomart-'.$report.$range.'.'.$format;
    }

    private function titleForLog(string $report): string
    {
        return strtolower(self::REPORTS[$report]);
    }

    private function makePdf(string $title, array $dataset, array $filters): string
    {
        $lines = [$title];
        if ($filters['date_from'] || $filters['date_to']) {
            $lines[] = 'Periode: '.($filters['date_from'] ?? '-').' s/d '.($filters['date_to'] ?? '-');
        }
        $lines[] = str_repeat('-', 80);
        $lines[] = implode(' | ', array_column($dataset['columns'], 'label'));
        foreach ($dataset['rows'] as $row) {
            $lines[] = implode(' | ', array_map(fn ($column) => (string) ($row[$column['key']] ?? ''), $dataset['columns']));
        }
        $lines[] = str_repeat('-', 80);
        foreach ($dataset['summary'] as $key => $value) {
            $lines[] = str_replace('_', ' ', $key).': '.$value;
        }

        return $this->plainTextPdf($lines);
    }

    private function plainTextPdf(array $lines): string
    {
        $content = "BT /F1 10 Tf 40 780 Td 14 TL\n";
        foreach ($lines as $line) {
            $content .= '('.$this->pdfEscape(substr((string) $line, 0, 120)).") Tj T*\n";
        }
        $content .= 'ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }
        $pdf .= "trailer << /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    private function pdfEscape(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }

    private function makeXlsx(string $title, array $dataset): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->worksheetXml($title, $dataset));
        $zip->close();

        $content = file_get_contents($tmp);
        unlink($tmp);

        return $content;
    }

    private function worksheetXml(string $title, array $dataset): string
    {
        $rows = [[$title], array_column($dataset['columns'], 'label')];
        foreach ($dataset['rows'] as $row) {
            $rows[] = array_map(fn ($column) => $row[$column['key']] ?? '', $dataset['columns']);
        }
        $rows[] = [];
        foreach ($dataset['summary'] as $key => $value) {
            $rows[] = [str_replace('_', ' ', $key), $value];
        }

        $xmlRows = '';
        foreach ($rows as $index => $row) {
            $xmlRows .= '<row r="'.($index + 1).'">';
            foreach (array_values($row) as $cellIndex => $value) {
                $cell = $this->excelColumn($cellIndex + 1).($index + 1);
                $xmlRows .= '<c r="'.$cell.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1).'</t></is></c>';
            }
            $xmlRows .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xmlRows.'</sheetData></worksheet>';
    }

    private function excelColumn(int $index): string
    {
        $name = '';
        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }
}
