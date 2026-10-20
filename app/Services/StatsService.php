<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\CurrentStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures for the dashboard and analytics (current store scope).
 * Cancelled orders are excluded; refunds are subtracted from sales.
 */
class StatsService
{
    /**
     * @return array{sales: int, orders: int, average_order_value: int, customers: int, series: array<int, array{date: string, sales: int, orders: int}>}
     */
    public function summary(int $days): array
    {
        $from = Carbon::today()->subDays($days - 1)->startOfDay();

        $orders = Order::query()->where('status', '!=', 'cancelled')->where('placed_at', '>=', $from);

        $sales = (int) (clone $orders)->sum('total') - (int) (clone $orders)->sum('refunded_total');
        $count = (clone $orders)->count();

        $daily = (clone $orders)
            ->selectRaw('DATE(placed_at) as day, SUM(total - refunded_total) as sales, COUNT(*) as orders')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i)->toDateString();
            $row = $daily->get($date);
            $series[] = ['date' => $date, 'sales' => (int) ($row->sales ?? 0), 'orders' => (int) ($row->orders ?? 0)];
        }

        return [
            'sales' => $sales,
            'orders' => $count,
            'average_order_value' => $count ? intdiv($sales, $count) : 0,
            'customers' => Customer::query()->where('created_at', '>=', $from)->count(),
            'series' => $series,
        ];
    }

    /**
     * What shoppers did with their carts: how many were started, reached checkout, became orders or were left behind,
     * and which products were added most or left behind most.
     *
     * @return array{started: int, checkout: int, converted: int, abandoned: int, abandoned_value: int, recovered: int, top_added: array<int, array{title: string, quantity: int}>, top_abandoned: array<int, array{title: string, quantity: int}>}
     */
    public function carts(int $days): array
    {
        $from = Carbon::today()->subDays($days - 1)->startOfDay();
        $base = Cart::query()->where('created_at', '>=', $from);

        $abandoned = (clone $base)->abandoned();
        $tally = function ($query) {
            $totals = [];

            // A cap keeps this quick on very busy stores: the biggest names still come out on top.
            foreach ($query->latest('id')->limit(2000)->pluck('items') as $items) {
                foreach (is_array($items) ? $items : json_decode((string) $items, true) ?? [] as $i) {
                    $totals[$i['title']] = ($totals[$i['title']] ?? 0) + (int) $i['qty'];
                }
            }

            arsort($totals);

            return array_map(fn ($title, $qty) => ['title' => (string) $title, 'quantity' => $qty], array_keys(array_slice($totals, 0, 5, true)), array_slice($totals, 0, 5, true));
        };

        return [
            'started' => (clone $base)->count(),
            'checkout' => (clone $base)->whereNotNull('checkout_started_at')->count(),
            'converted' => (clone $base)->whereNotNull('converted_order_id')->count(),
            'abandoned' => (clone $abandoned)->count(),
            'abandoned_value' => (int) (clone $abandoned)->sum('subtotal'),
            'recovered' => (clone $base)->whereNotNull('converted_order_id')->whereNotNull('recovered_at')->count(),
            'top_added' => $tally(clone $base),
            'top_abandoned' => $tally(clone $abandoned),
        ];
    }

    /**
     * The same four figures for the window just before the current one, to show the change.
     *
     * @return array{sales: int, orders: int, average_order_value: int, customers: int}
     */
    public function previous(int $days): array
    {
        $to = Carbon::today()->subDays($days)->endOfDay();
        $from = Carbon::today()->subDays(2 * $days - 1)->startOfDay();

        $orders = Order::query()->where('status', '!=', 'cancelled')->whereBetween('placed_at', [$from, $to]);
        $sales = (int) (clone $orders)->sum('total') - (int) (clone $orders)->sum('refunded_total');
        $count = (clone $orders)->count();

        return [
            'sales' => $sales,
            'orders' => $count,
            'average_order_value' => $count ? intdiv($sales, $count) : 0,
            'customers' => Customer::query()->whereBetween('created_at', [$from, $to])->count(),
        ];
    }

    /**
     * @return array<int, array{title: string, quantity: int, revenue: int}>
     */
    public function topProducts(int $days, int $limit = 5): array
    {
        $from = Carbon::today()->subDays($days - 1)->startOfDay();

        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.store_id', app(CurrentStore::class)->id())
            ->where('orders.status', '!=', 'cancelled')
            ->where('orders.placed_at', '>=', $from)
            ->groupBy('order_items.title')
            ->orderByDesc(DB::raw('SUM(order_items.total)'))
            ->limit($limit)
            ->get([
                'order_items.title',
                DB::raw('SUM(order_items.quantity) as quantity'),
                DB::raw('SUM(order_items.total) as revenue'),
            ])
            ->map(fn ($r) => ['title' => $r->title, 'quantity' => (int) $r->quantity, 'revenue' => (int) $r->revenue])
            ->all();
    }

    /**
     * @return array<string, int>
     */
    public function paymentMethods(int $days): array
    {
        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->where('placed_at', '>=', Carbon::today()->subDays($days - 1)->startOfDay())
            ->groupBy('payment_method')
            ->selectRaw('payment_method, COUNT(*) as c')
            ->pluck('c', 'payment_method')
            ->map(fn ($c) => (int) $c)
            ->all();
    }
}
