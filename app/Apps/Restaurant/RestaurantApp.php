<?php

namespace App\Apps\Restaurant;

use App\Apps\Restaurant\Http\KitchenController;
use App\Apps\Restaurant\Http\OrderTypeController;
use App\Apps\Restaurant\Http\RestaurantController;
use App\Apps\Restaurant\Listeners\OpenTicket;
use App\Events\Orders\OrderPlaced;
use App\Models\Order;
use App\Platform\Apps\AppContext;
use App\Platform\Apps\AppEntry;
use Illuminate\Support\Facades\Route;

/**
 * For restaurants and cafes: launch online ordering by choosing a logo and a colour, take delivery, takeaway and dine-in orders,
 * and ring up counter sales on a simple POS. Menu items are ordinary products, so online and counter orders share one menu,
 * one stock count and one set of reports.
 */
class RestaurantApp implements AppEntry
{
    public function register(AppContext $app): void
    {
        $app->admin(function () {
            Route::get('restaurant', [RestaurantController::class, 'launch'])->name('restaurant.launch');
            Route::post('restaurant', [RestaurantController::class, 'launchStore'])->name('restaurant.launch.store');
            Route::get('pos', [RestaurantController::class, 'counter'])->name('pos.counter');
            Route::post('pos', [RestaurantController::class, 'sell'])->middleware('throttle:60,1')->name('pos.sell');
            Route::get('pos/receipt/{order}', [RestaurantController::class, 'receipt'])->name('pos.receipt');
            Route::post('pos/{order}/pay', [KitchenController::class, 'pay'])->middleware('throttle:60,1')->name('pos.pay');
            Route::get('kitchen', [KitchenController::class, 'board'])->name('kitchen.board');
            Route::post('kitchen/{ticket}', [KitchenController::class, 'move'])->middleware('throttle:120,1')->name('kitchen.move');
            Route::post('kitchen/menu/{product}', [KitchenController::class, 'availability'])->middleware('throttle:60,1')->name('kitchen.availability');
            Route::get('restaurant/tables', [KitchenController::class, 'tables'])->name('restaurant.tables');
        });

        // The counter is a sidebar link registered from code; the launch page is declared in app.json.
        $app->nav('Counter (POS)', '/pos');
        $app->nav('Kitchen board', '/kitchen');
        $app->nav('Table QR codes', '/restaurant/tables');

        // Every food order, online or from the counter, becomes a kitchen ticket; its stage is shown to the customer on their order page.
        $app->listen(OrderPlaced::class, OpenTicket::class, 'handle');
        $app->orderContext(fn (Order $order) => ($tracker = app(Kitchen::class)->tracker($order)) ? ['tracker' => $tracker] : null);

        $app->storefront(function () {
            Route::post('restaurant/order-type', [OrderTypeController::class, 'choose'])->middleware('throttle:60,1')->name('restaurant.order-type');
            Route::get('table/{table}', [OrderTypeController::class, 'table'])->where('table', '[A-Za-z0-9-]{1,12}')->middleware('throttle:60,1')->name('restaurant.table');
        });

        // The menu learns which order types are on offer, and checkout stops asking for an address when there is nothing to deliver.
        $app->sectionExtras('menu_list', fn () => app(OrderTypes::class)->forMenu());
        $app->checkoutMode(fn () => app(OrderTypes::class)->forCheckout());
    }
}
