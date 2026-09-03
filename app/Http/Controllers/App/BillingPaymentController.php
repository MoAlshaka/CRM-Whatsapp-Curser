<?php

namespace App\Http\Controllers\App;

use App\Actions\Billing\CompleteSubscriptionPaymentAction;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class BillingPaymentController extends Controller
{
    public function return(Request $request, string $locale, Payment $payment, CompleteSubscriptionPaymentAction $action): RedirectResponse
    {
        abort_unless(auth('web')->check(), 403);
        abort_unless(auth('web')->user()->tenant_id === $payment->tenant_id, 403);
        abort_unless(auth('web')->user()->can('billing.manage'), 403);

        set_tenant(auth('web')->user()->tenant);

        $action->execute($payment, [
            'reference' => $request->query('reference'),
        ]);

        return redirect()
            ->route('app.billing', ['locale' => $locale])
            ->with('billing_success', __('billing.payment_success'));
    }
}
