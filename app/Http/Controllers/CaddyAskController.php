<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Support\Hosts;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Caddy calls this before it asks Let's Encrypt for a certificate
 * (on_demand_tls { ask ... }). Approving only domains merchants have
 * connected and verified stops anyone from using our server to burn
 * certificate quota with arbitrary hostnames.
 */
class CaddyAskController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $expected = (string) config('storefolks.domains.caddy_ask_token');
        $given = (string) $request->query('token', '');

        // No token configured means the endpoint is off.
        if ($expected === '' || ! hash_equals($expected, $given)) {
            return response('', 404);
        }

        $host = Hosts::normalise((string) $request->query('domain', ''));

        $approved = $host !== ''
            && ! Hosts::isAppHost($host)
            && Domain::query()->where('hostname', $host)->where('status', 'active')->exists();

        return response('', $approved ? 200 : 404);
    }
}
