<?php

namespace App\Apps\Delhivery\Http;

use App\Models\Fulfillment;
use App\Platform\Apps\AppInstaller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/** The Delhivery packing slip for one of this store's shipments, fetched with the store's own token. */
class LabelController
{
    public function __invoke(Request $request, string $awb, AppInstaller $settings): Response
    {
        $store = $request->attributes->get('store');

        // Only a waybill this store shipped with Delhivery can be asked for.
        abort_unless(Fulfillment::query()->where('carrier', 'delhivery')->where('tracking_number', $awb)->whereHas('order')->exists(), 404);

        $token = (string) $settings->setting($store, 'delhivery', 'api_token');
        $base = $settings->setting($store, 'delhivery', 'mode') === 'live' ? 'https://track.delhivery.com' : 'https://staging-express.delhivery.com';

        $slip = Http::withHeaders(['Authorization' => "Token $token"])->timeout(25)->get("$base/api/p/packing_slip", ['wbns' => $awb, 'pdf' => 'true']);

        abort_unless($slip->successful() && str_contains((string) $slip->header('Content-Type'), 'pdf'), 502, 'Delhivery did not return the packing slip. Try again in a moment, or print it from the Delhivery dashboard.');

        return response($slip->body(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="delhivery-'.$awb.'.pdf"', 'X-Content-Type-Options' => 'nosniff']);
    }
}
