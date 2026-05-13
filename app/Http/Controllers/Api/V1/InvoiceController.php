<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Invoice\CreateInvoiceRequest;
use App\Http\Requests\Api\V1\Invoice\ListInvoiceRequest;
use App\Http\Requests\Api\V1\Invoice\RecordPaymentRequest;
use App\Http\Requests\Api\V1\Invoice\UpdateInvoiceRequest;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Mail\InvoiceMail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * @group Invoices
 *
 * Create and track client invoices with line-item calculations, multi-payment recording,
 * and automated overdue detection. Invoice numbers are auto-generated as `INV-YYYY-NNNNN`.
 *
 * **Payment status transitions:**
 * - `unpaid` → record first payment → `partially_paid` or `paid`
 * - `unpaid` + past `due_date` → `overdue` (set by daily job at 00:05)
 * - Any status + balance reaches zero → `paid`
 */
class InvoiceController extends Controller
{
    /**
     * List Invoices
     *
     * Filter by client, payment status, and issue date range.
     *
     * @queryParam payment_status string optional Filter by status (unpaid/partially_paid/paid/overdue). Example: unpaid
     * @queryParam date_from date optional Filter invoices issued on or after this date. Example: 2026-01-01
     * @queryParam date_to date optional Filter invoices issued on or before this date. Example: 2026-12-31
     * @response 200 {"success":true,"message":"Invoices retrieved successfully","data":[{"id":"01hx...","invoice_number":"INV-2026-00001","client_id":"01hx...","issue_date":"2026-05-01","due_date":"2026-05-31","total_amount":"1500.00","amount_paid":"0.00","balance_due":"1500.00","payment_status":"unpaid"}],"meta":{"current_page":1,"last_page":1,"per_page":15,"total":4,"from":1,"to":4},"links":{}}
     */
    public function index(ListInvoiceRequest $request): JsonResponse
    {
        $invoices = Invoice::query()
            ->filterByClient($request->client_id)
            ->filterByStatus($request->payment_status)
            ->filterByDateRange($request->date_from, $request->date_to)
            ->with(['client'])
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::paginated(
            $invoices->through(fn($i) => new InvoiceResource($i)),
            'Invoices retrieved successfully'
        );
    }

    /**
     * Create Invoice
     *
     * Line item totals (`quantity × unit_price`) and the overall `subtotal`, `total_amount`,
     * and `balance_due` are computed server-side. Invoice number is auto-generated if omitted.
     *
     * @response 201 {"success":true,"message":"Invoice created.","data":{"id":"01hx...","invoice_number":"INV-2026-00001","line_items":[{"description":"T2 Corporate Filing","quantity":1,"unit_price":"1200.00","total":"1200.00"},{"description":"HST (13%)","quantity":1,"unit_price":"156.00","total":"156.00"}],"subtotal":"1356.00","tax_amount":"0.00","total_amount":"1356.00","balance_due":"1356.00","payment_status":"unpaid"}}
     */
    public function store(CreateInvoiceRequest $request): JsonResponse
    {
        $invoice = new Invoice($request->safe()->except('line_items', 'tax_amount'));
        $invoice->line_items  = $request->line_items;
        $invoice->amount_paid = 0;
        $invoice->created_by  = $request->user()->id;

        $invoice->computeTotalsFromLineItems($request->float('tax_amount', 0));
        $invoice->recalcStatus();
        $invoice->save();

        return ApiResponse::created(new InvoiceResource($invoice->load('client')), 'Invoice created.');
    }

    /**
     * Get Invoice
     *
     * Includes the full payment history.
     *
     * @urlParam invoice string required The invoice's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"id":"01hx...","invoice_number":"INV-2026-00001","total_amount":"1356.00","amount_paid":"500.00","balance_due":"856.00","payment_status":"partially_paid","payments":[{"id":"01hx...","amount":"500.00","payment_method":"bank_transfer","received_date":"2026-05-15T14:00:00+00:00"}]}}
     */
    public function show(string $id): JsonResponse
    {
        $invoice = Invoice::with(['client', 'payments.receiver', 'creator'])->find($id);

        if (! $invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        return ApiResponse::success(new InvoiceResource($invoice));
    }

    /**
     * Update Invoice
     *
     * Only `unpaid` invoices can be edited. Recalculates totals when `line_items` or `tax_amount` change.
     *
     * @urlParam invoice string required The invoice's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Invoice updated.","data":{"id":"01hx...","total_amount":"1500.00","balance_due":"1500.00"}}
     * @response 422 {"success":false,"message":"Only unpaid invoices can be edited."}
     */
    public function update(UpdateInvoiceRequest $request, string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (! $invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        if ($invoice->payment_status !== Invoice::STATUS_UNPAID) {
            return ApiResponse::error('Only unpaid invoices can be edited.', 422);
        }

        $data = $request->safe()->except('line_items', 'tax_amount');
        foreach ($data as $key => $value) {
            $invoice->{$key} = $value;
        }

        if ($request->has('line_items')) {
            $invoice->line_items = $request->line_items;
            $invoice->computeTotalsFromLineItems($request->float('tax_amount', (float) $invoice->tax_amount));
        } elseif ($request->has('tax_amount')) {
            $invoice->computeTotalsFromLineItems($request->float('tax_amount'));
        }

        $invoice->recalcStatus();
        $invoice->save();

        return ApiResponse::success(new InvoiceResource($invoice->load('client')), 'Invoice updated.');
    }

    /**
     * Record Payment
     *
     * Records a payment against the invoice within a DB transaction. Accumulates `amount_paid`,
     * recalculates `balance_due`, and updates `payment_status` automatically.
     * Rejects if the invoice is already fully paid.
     *
     * @urlParam invoice string required The invoice's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Payment recorded successfully.","data":{"id":"01hx...","amount_paid":"1356.00","balance_due":"0.00","payment_status":"paid","payment_method":"bank_transfer","payment_received_date":"2026-05-20T14:00:00+00:00","payments":[{"id":"01hx...","amount":"1356.00","payment_method":"bank_transfer","received_date":"2026-05-20T14:00:00+00:00"}]}}
     * @response 422 {"success":false,"message":"This invoice is already fully paid."}
     */
    public function recordPayment(RecordPaymentRequest $request, string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (! $invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        if ($invoice->payment_status === Invoice::STATUS_PAID) {
            return ApiResponse::error('This invoice is already fully paid.', 422);
        }

        $receivedDate = $request->received_date ? now()->parse($request->received_date) : now();

        DB::transaction(function () use ($invoice, $request, $receivedDate) {
            Payment::create([
                'invoice_id'     => $invoice->id,
                'amount'         => $request->amount,
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'received_date'  => $receivedDate,
                'received_by'    => $request->user()->id,
            ]);

            $invoice->amount_paid            = round($invoice->amount_paid + $request->float('amount'), 2);
            $invoice->payment_method         = $request->payment_method;
            $invoice->payment_received_date  = $receivedDate;
            $invoice->recalcStatus();
            $invoice->save();
        });

        return ApiResponse::success(
            new InvoiceResource($invoice->load(['client', 'payments'])),
            'Payment recorded successfully.'
        );
    }

    /**
     * Send Invoice
     *
     * Queues an invoice email to the client's email address. Sets `sent_to_client=true` and `sent_date`.
     * The email is dispatched via the queue worker (not sent synchronously).
     *
     * @urlParam invoice string required The invoice's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Invoice queued for delivery.","data":{"id":"01hx...","sent_to_client":true,"sent_date":"2026-05-13T10:00:00+00:00"}}
     * @response 422 {"success":false,"message":"Client has no email address on file."}
     */
    public function send(string $id): JsonResponse
    {
        $invoice = Invoice::with('client')->find($id);

        if (! $invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        $email = $invoice->client?->email;

        if (! $email) {
            return ApiResponse::error('Client has no email address on file.', 422);
        }

        Mail::to($email)->queue(new InvoiceMail($invoice));

        $invoice->update([
            'sent_to_client' => true,
            'sent_date'      => now(),
        ]);

        return ApiResponse::success(new InvoiceResource($invoice), 'Invoice queued for delivery.');
    }

    /**
     * Delete Invoice
     *
     * Soft-deletes the invoice.
     *
     * @urlParam invoice string required The invoice's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Invoice deleted.","data":null}
     */
    public function destroy(string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (! $invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        $invoice->delete();

        return ApiResponse::success(null, 'Invoice deleted.');
    }

    /**
     * Client Invoices Summary
     *
     * Returns aggregated invoice totals and counts by payment status for a given client.
     *
     * @urlParam client string required The client's UUID. Example: 01hx8f3k2m...
     * @response 200 {"success":true,"message":"Operation successful","data":{"client_id":"01hx...","total_invoiced":"4800.00","total_paid":"3200.00","total_outstanding":"1600.00","overdue_amount":"800.00","invoice_counts":{"total":6,"unpaid":1,"partially_paid":1,"paid":3,"overdue":1}}}
     */
    public function clientSummary(string $clientId): JsonResponse
    {
        $client = Client::find($clientId);

        if (! $client) {
            return ApiResponse::notFound('Client not found.');
        }

        $invoices = Invoice::where('client_id', $clientId)->get();

        $byStatus = $invoices->groupBy('payment_status')
            ->map(fn($group) => $group->count());

        return ApiResponse::success([
            'client_id'          => $clientId,
            'total_invoiced'     => round($invoices->sum('total_amount'), 2),
            'total_paid'         => round($invoices->sum('amount_paid'), 2),
            'total_outstanding'  => round($invoices->where('payment_status', '!=', Invoice::STATUS_PAID)->sum('balance_due'), 2),
            'overdue_amount'     => round($invoices->where('payment_status', Invoice::STATUS_OVERDUE)->sum('balance_due'), 2),
            'invoice_counts'     => [
                'total'           => $invoices->count(),
                'unpaid'          => $byStatus->get(Invoice::STATUS_UNPAID, 0),
                'partially_paid'  => $byStatus->get(Invoice::STATUS_PARTIALLY_PAID, 0),
                'paid'            => $byStatus->get(Invoice::STATUS_PAID, 0),
                'overdue'         => $byStatus->get(Invoice::STATUS_OVERDUE, 0),
            ],
        ]);
    }
}
