import { Link, usePage } from '@inertiajs/react';

import { billing as billingPage } from '@/routes/settings';

type Billing = { status: string; trialDaysLeft: number | null; goodStanding: boolean; cancelAtPeriodEnd: boolean } | null;

/** One line above the page when the plan needs attention: a trial running out, a payment that failed, or a plan that ended. Nothing while all is well. */
export function BillingBanner() {
    const { billing } = usePage<{ billing?: Billing }>().props;

    if (!billing || billing.status === 'pending') {
        return null;
    }

    const { status, trialDaysLeft } = billing;
    const trialEnding = status === 'trialing' && trialDaysLeft !== null && trialDaysLeft <= 7;
    const message = trialEnding
        ? trialDaysLeft === 0
            ? 'Your free trial ends today.'
            : `${trialDaysLeft} day${trialDaysLeft === 1 ? '' : 's'} left in your free trial.`
        : status === 'past_due'
          ? 'Your last plan payment did not go through.'
          : status === 'trialing' && !billing.goodStanding
            ? 'Your free trial has ended.'
            : status === 'cancelled' || status === 'expired'
              ? billing.goodStanding
                  ? 'Your plan will not renew.'
                  : 'Your plan has ended.'
              : null;

    if (!message) {
        return null;
    }

    const urgent = status === 'past_due' || !billing.goodStanding;

    return (
        <div role="status" className={`flex flex-wrap items-center justify-center gap-x-3 gap-y-1 px-4 py-2 text-sm ${urgent ? 'bg-destructive-soft text-destructive' : 'bg-warning-soft text-warning'}`}>
            <span className="font-medium">{message}</span>
            <Link href={billingPage.url()} className="font-semibold underline underline-offset-4">
                Choose a plan
            </Link>
        </div>
    );
}
