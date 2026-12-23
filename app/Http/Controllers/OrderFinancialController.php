<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderFinancialWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderFinancialController extends Controller
{
    public function submitWork(Request $request, Order $order, OrderFinancialWorkflow $workflow): RedirectResponse
    {
        $workflow->submitWork($order, $request->user());

        return back()->with('status', 'Work submitted. The buyer has been notified to review it.');
    }

    public function approveWork(Request $request, Order $order, OrderFinancialWorkflow $workflow): RedirectResponse
    {
        $workflow->approveWork($order, $request->user());

        return back()->with('status', 'Work approved. Publisher funds will release after the configured holding period.');
    }

    public function requestRevision(Request $request, Order $order, OrderFinancialWorkflow $workflow): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $workflow->requestRevision($order, $request->user(), $validated['reason']);

        return back()->with('status', 'Revision requested. Publisher funds remain held.');
    }

    public function raiseDispute(Request $request, Order $order, OrderFinancialWorkflow $workflow): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $workflow->raiseDispute($order, $request->user(), $validated['reason']);

        return back()->with('status', 'Dispute opened. Publisher release is paused and administrators have been notified.');
    }
}
