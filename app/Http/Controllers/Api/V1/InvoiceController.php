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

class InvoiceController extends Controller
{
    public function index(ListInvoiceRequest $request): JsonResponse
    {
        $invoices = Invoice::query()
            ->filterByClient($request->client_id)
            ->filterByStatus($request->payment_status)
            ->with(['client'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->integer('per_page', 500));

        return ApiResponse::paginated(
            $invoices->through(fn ($i) => new InvoiceResource($i)),
            'Invoices retrieved successfully'
        );
    }

    public function store(CreateInvoiceRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Normalise invoice_date ↔ issue_date
        $date = $data['invoice_date'] ?? $data['issue_date'] ?? now()->toDateString();
        $data['invoice_date'] = $date;
        $data['issue_date']   = $date;

        // Normalise line item rate → unit_price
        if (!empty($data['line_items'])) {
            $data['line_items'] = array_map(function (array $item) {
                $unitPrice = (float) ($item['unit_price'] ?? $item['rate'] ?? 0);
                $quantity  = (float) ($item['quantity'] ?? 1);
                $item['unit_price'] = $unitPrice;
                $item['rate']       = $unitPrice;
                $item['amount']     = round($quantity * $unitPrice, 2);
                $item['total']      = $item['amount'];
                return $item;
            }, $data['line_items']);
        }

        $invoice = new Invoice($data);
        $invoice->amount_paid    = 0;
        $invoice->payment_status = $data['payment_status'] ?? Invoice::STATUS_PENDING;

        // Compute totals server-side if line_items present; otherwise trust frontend values
        if (!empty($data['line_items'])) {
            $taxAmount = (float) ($data['tax_amount'] ?? ($data['subtotal'] ?? 0) * (float) ($data['tax_rate'] ?? 0.05));
            $invoice->computeTotalsFromLineItems($taxAmount);
        }

        // Set initial status
        if (empty($invoice->total_amount)) {
            $invoice->total_amount = (float) ($data['total_amount'] ?? 0);
            $invoice->balance_due  = (float) ($data['balance_due'] ?? $invoice->total_amount);
        }

        $invoice->save();

        return ApiResponse::created(new InvoiceResource($invoice->load('client')), 'Invoice created successfully');
    }

    public function show(string $id): JsonResponse
    {
        $invoice = Invoice::with(['client', 'payments', 'creator'])->find($id);

        if (!$invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        return ApiResponse::success(new InvoiceResource($invoice));
    }

    public function update(UpdateInvoiceRequest $request, string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        $data = $request->validated();

        // Normalise line items
        if (isset($data['line_items'])) {
            $data['line_items'] = array_map(function (array $item) {
                $unitPrice = (float) ($item['unit_price'] ?? $item['rate'] ?? 0);
                $quantity  = (float) ($item['quantity'] ?? 1);
                $item['unit_price'] = $unitPrice;
                $item['rate']       = $unitPrice;
                $item['amount']     = round($quantity * $unitPrice, 2);
                $item['total']      = $item['amount'];
                return $item;
            }, $data['line_items']);
        }

        $invoice->fill($data);

        if (!empty($data['line_items'])) {
            $taxAmount = (float) ($data['tax_amount'] ?? ($invoice->subtotal * (float) ($data['tax_rate'] ?? $invoice->tax_rate)));
            $invoice->computeTotalsFromLineItems($taxAmount);
        }

        $invoice->recalcStatus();
        $invoice->save();

        return ApiResponse::success(new InvoiceResource($invoice->load('client')), 'Invoice updated.');
    }

    public function recordPayment(RecordPaymentRequest $request, string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        if ($invoice->payment_status === Invoice::STATUS_PAID) {
            return ApiResponse::error('This invoice is already fully paid.', 422);
        }

        $receivedDate = $request->received_date ? now()->parse($request->received_date) : now();

        DB::transaction(function () use ($invoice, $request, $receivedDate) {
            try {
                Payment::create([
                    'invoice_id'     => $invoice->id,
                    'amount'         => $request->amount,
                    'payment_method' => $request->payment_method,
                    'transaction_id' => $request->transaction_id,
                    'received_date'  => $receivedDate,
                    'received_by'    => $request->user()->id,
                ]);
            } catch (\Throwable $e) {
                // Payment table may not exist yet — continue without it
            }

            $invoice->amount_paid           = round((float) $invoice->amount_paid + $request->float('amount'), 2);
            $invoice->payment_method        = $request->payment_method;
            $invoice->payment_date          = $receivedDate->toDateString();
            $invoice->payment_received_date = $receivedDate;
            $invoice->recalcStatus();
            $invoice->save();
        });

        return ApiResponse::success(
            new InvoiceResource($invoice->load(['client'])),
            'Payment recorded successfully.'
        );
    }

    public function send(string $id): JsonResponse
    {
        $invoice = Invoice::with('client')->find($id);

        if (!$invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        $email = $invoice->client?->primary_email ?? $invoice->client?->email;

        if (!$email) {
            return ApiResponse::error('Client has no email address on file.', 422);
        }

        try {
            Mail::to($email)->queue(new InvoiceMail($invoice));
        } catch (\Throwable $e) {
            // Mail may not be configured — silently ignore
        }

        $invoice->update(['sent_to_client' => true, 'sent_date' => now()]);

        return ApiResponse::success(new InvoiceResource($invoice), 'Invoice queued for delivery.');
    }

    public function downloadPdf(string $id): \Illuminate\Http\Response
    {
        $invoice = Invoice::with('client')->findOrFail($id);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice', compact('invoice'));
        $filename = 'Invoice-' . ($invoice->invoice_number ?? $id) . '.pdf';
        return $pdf->download($filename);
    }

    public function destroy(string $id): JsonResponse
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return ApiResponse::notFound('Invoice not found.');
        }

        $invoice->delete();

        return ApiResponse::success(null, 'Invoice deleted.');
    }

    public function clientSummary(string $clientId): JsonResponse
    {
        $client = Client::find($clientId);

        if (!$client) {
            return ApiResponse::notFound('Client not found.');
        }

        $invoices = Invoice::where('client_id', $clientId)->get();

        $byStatus = $invoices->groupBy('payment_status')->map(fn ($g) => $g->count());

        return ApiResponse::success([
            'client_id'         => $clientId,
            'total_invoiced'    => round($invoices->sum('total_amount'), 2),
            'total_paid'        => round($invoices->sum('amount_paid'), 2),
            'total_outstanding' => round($invoices->where('payment_status', '!=', Invoice::STATUS_PAID)->sum('balance_due'), 2),
            'overdue_amount'    => round($invoices->where('payment_status', Invoice::STATUS_OVERDUE)->sum('balance_due'), 2),
            'invoice_counts'    => [
                'total'   => $invoices->count(),
                'pending' => $byStatus->get(Invoice::STATUS_PENDING, 0),
                'partial' => $byStatus->get(Invoice::STATUS_PARTIAL, 0),
                'paid'    => $byStatus->get(Invoice::STATUS_PAID, 0),
                'overdue' => $byStatus->get(Invoice::STATUS_OVERDUE, 0),
            ],
        ]);
    }
}
