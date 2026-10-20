<?php

namespace App\Apps\Reviews\Listeners;

use App\Apps\Reviews\ReviewService;
use App\Events\Orders\OrderFulfilled;

class ScheduleReviewRequests
{
    public function __construct(private ReviewService $reviews) {}

    public function handle(OrderFulfilled $event): void
    {
        $this->reviews->scheduleRequests($event->order, $event->fulfillment);
    }
}
