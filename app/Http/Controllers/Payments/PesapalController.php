<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Support\Payments\OnlinePayments;
use App\Support\Payments\PesapalException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The two addresses Pesapal calls (FR-80, D-35). Neither trusts what it is sent: both
 * look the payment up by Pesapal's tracking id and our reference, then ask Pesapal for
 * its status (OnlinePayments::refresh), so a forged call can do no more than a check.
 */
class PesapalController extends Controller
{
    /** The person comes back from Pesapal's page (OrderNotificationType=CALLBACKURL). */
    public function return(Request $request, OnlinePayments $payments): RedirectResponse
    {
        $payment = $this->find($request);
        abort_unless($payment, 404);
        try {
            $payment = $payments->refresh($payment);
        } catch (PesapalException) {
            // Pesapal is slow or down: the scheduled check picks the payment up later.
        }
        $payable = $payment->payable;
        abort_unless($payable instanceof Invoice || $payable instanceof Order, 404);

        return redirect()->route($payable instanceof Order ? 'dashboard.orders.show' : 'dashboard.invoices.show', $payable)->with('payment', match ($payment->status) {
            'completed' => $payment->applied_at ? 'paid' : 'unapplied',
            'failed' => 'failed',
            default => 'pending',
        });
    }

    /** Pesapal's instant payment notification (IPNCHANGE), registered as GET. */
    public function ipn(Request $request, OnlinePayments $payments): JsonResponse
    {
        $payment = $this->find($request);
        $ok = false;
        if ($payment) {
            try {
                $payments->refresh($payment);
                $ok = true;
            } catch (PesapalException $e) {
                report($e);
            }
        }

        // The answer Pesapal expects; 500 asks it to try again later.
        return response()->json([
            'orderNotificationType' => (string) $request->query('OrderNotificationType', 'IPNCHANGE'),
            'orderTrackingId' => (string) $request->query('OrderTrackingId', ''),
            'orderMerchantReference' => (string) $request->query('OrderMerchantReference', ''),
            'status' => $ok ? 200 : 500,
        ]);
    }

    private function find(Request $request): ?OnlinePayment
    {
        $tracking = (string) $request->query('OrderTrackingId', '');
        $reference = (string) $request->query('OrderMerchantReference', '');

        return $tracking === '' || $reference === '' ? null
            : OnlinePayment::where('tracking_id', $tracking)->where('reference', $reference)->first();
    }
}
