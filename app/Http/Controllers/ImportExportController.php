<?php

namespace App\Http\Controllers;

use App\Models\Import;
use App\Models\Store;
use App\Services\Csv\CsvReader;
use App\Services\Csv\CsvWriter;
use App\Services\Exports\ExportService;
use App\Services\Imports\CustomerImporter;
use App\Services\Imports\ImportResult;
use App\Services\Imports\InventoryImporter;
use App\Services\Imports\ProductImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportExportController extends Controller
{
    private const IMPORT_TYPES = ['products', 'customers', 'inventory'];

    public function index(): Response
    {
        return Inertia::render('settings/import-export', [
            'history' => Import::query()->latest('id')->paginate(10, ['*'], 'history_page')->withQueryString(),
        ]);
    }

    public function export(Request $request, string $type, ExportService $exports): StreamedResponse
    {
        abort_unless(in_array($type, ExportService::TYPES, true), 404);

        return $exports->download($type, $request->attributes->get('store')->slug);
    }

    public function import(Request $request, string $type): RedirectResponse
    {
        abort_unless(in_array($type, self::IMPORT_TYPES, true), 404);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'update_existing' => ['boolean'],
        ], [
            'file.required' => 'Choose a CSV file to import.',
            'file.mimes' => 'The file must be a .csv file.',
            'file.max' => 'The file must be smaller than 5 MB.',
        ]);

        /** @var Store $store */
        $store = $request->attributes->get('store');
        $file = $request->file('file');

        try {
            $rows = CsvReader::read($file->getRealPath());
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'The file has no data rows.']);
        }

        $update = $request->boolean('update_existing');

        /** @var ImportResult $result */
        $result = match ($type) {
            'products' => app(ProductImporter::class)->import($store, $rows, $update),
            'customers' => app(CustomerImporter::class)->import($rows, true),
            'inventory' => app(InventoryImporter::class)->import($rows, $request->user()),
        };

        Import::create([
            'user_id' => $request->user()->id,
            'type' => $type,
            'filename' => $file->getClientOriginalName(),
            'created_count' => $result->created,
            'updated_count' => $result->updated,
            'skipped_count' => $result->skipped,
            'errors' => $result->errors ?: null,
        ]);

        $summary = "Imported {$result->created} new, updated {$result->updated}".($result->skipped ? ", skipped {$result->skipped}" : '').'.';

        return back()->toast($summary, $result->created + $result->updated > 0 ? 'success' : 'warning');
    }

    public function sample(string $type): StreamedResponse
    {
        abort_unless(in_array($type, self::IMPORT_TYPES, true), 404);

        $samples = [
            'products' => [
                ExportService::PRODUCT_HEADERS,
                ['block-print-kurta', 'Block-print Kurta', '<p>Hand block printed cotton.</p>', 'Kora & Co.', 'Kurta', 'cotton, summer', 'TRUE', 'Size', 'S', '', '', '', '', 'KUR-S', '300', 'shopify', '10', 'deny', '1299.00', '1599.00', 'TRUE', '', '600', 'https://example.com/kurta.jpg', '1', 'Front view', '', '', 'active', 'Women, Kurtas', '6204', '12'],
                ['block-print-kurta', '', '', '', '', '', '', '', 'M', '', '', '', '', 'KUR-M', '300', 'shopify', '8', 'deny', '1299.00', '1599.00', 'TRUE', '', '600', '', '', '', '', '', '', '', '', ''],
            ],
            'customers' => [
                ['First Name', 'Last Name', 'Email', 'Phone', 'Accepts Email Marketing', 'Address1', 'Address2', 'City', 'Province', 'Zip', 'Tags', 'Note'],
                ['Asha', 'Rao', 'asha@example.com', '9876543210', 'yes', '12 MG Road', 'Near Metro', 'Bengaluru', 'Karnataka', '560001', 'vip', 'Prefers WhatsApp'],
            ],
            'inventory' => [
                ['SKU', 'Quantity'],
                ['KUR-S', '25'],
                ['KUR-M', '18'],
            ],
        ];

        [$headers, $rows] = [$samples[$type][0], array_slice($samples[$type], 1)];

        return CsvWriter::download("sample-{$type}.csv", $headers, $rows);
    }
}
