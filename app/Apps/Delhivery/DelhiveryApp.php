<?php

namespace App\Apps\Delhivery;

use App\Apps\Delhivery\Http\LabelController;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use Illuminate\Support\Facades\Route;

class DelhiveryApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->shippingCarrier('delhivery', 'Delhivery', DelhiveryCarrier::class);

        $app->admin(function () {
            Route::get('shipping/delhivery/label/{awb}', LabelController::class)->where('awb', '[A-Za-z0-9-]{6,40}')->middleware('throttle:60,1')->name('delhivery.label');
        });
    }
}
