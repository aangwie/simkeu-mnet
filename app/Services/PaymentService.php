<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private readonly LedgerService $ledger) {}

    /**
     * Catat pembayaran tagihan dan (bila perlu) mutasi kas utama.
     *
     * @param  array{payment_method:string, amount_paid:float|string, paid_at?:string|null, proof?:UploadedFile|null}  $data
     */
    public function record(Invoice $invoice, array $data, User $actor): Payment
    {
        $amount = (float) $data['amount_paid'];
        $method = $data['payment_method'];

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount_paid' => 'Nominal pembayaran harus lebih besar dari nol.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $amount, $method, $data, $actor) {
            /** @var Invoice $locked */
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $remaining = $locked->remaining_amount;

            if ($amount > $remaining + 0.01) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'Nominal melebihi sisa tagihan ('.rupiah($remaining).').',
                ]);
            }

            $commission = 0.0;
            if ($method === 'cash_collector') {
                $commission = $actor->commissionFor($amount);
            }

            $proofPath = null;
            if (! empty($data['proof']) && $data['proof'] instanceof UploadedFile) {
                $proofPath = $this->storeProof($data['proof']);
            }

            $payment = Payment::create([
                'invoice_id' => $locked->id,
                'collected_by' => $actor->id,
                'payment_method' => $method,
                'amount_paid' => $amount,
                'commission_earned' => $commission,
                'deposit_id' => null,
                'proof_image' => $proofPath,
                'paid_at' => ! empty($data['paid_at']) ? $data['paid_at'] : now(),
            ]);

            $this->syncInvoiceStatus($locked);

            // Uang tunai yang dipegang petugas tidak langsung masuk kas utama.
            if ($method === 'transfer_admin' || $method === 'cash_admin') {
                $this->ledger->record(
                    type: 'debit',
                    category: $method === 'transfer_admin' ? 'Tagihan Transfer' : 'Tagihan Tunai',
                    amount: $amount,
                    description: 'Pembayaran '.$locked->invoice_number.' - '.$locked->customer->name,
                    referenceId: $payment->id,
                    referenceType: Payment::class,
                    createdBy: $actor->id,
                    date: $payment->paid_at,
                );
            }

            return $payment->fresh(['invoice.customer', 'collector']);
        });
    }

    /**
     * Hitung ulang status invoice berdasarkan akumulasi pembayaran.
     */
    public function syncInvoiceStatus(Invoice $invoice): void
    {
        $paid = (float) $invoice->payments()->sum('amount_paid');
        $amount = (float) $invoice->amount;

        $status = match (true) {
            $paid <= 0 => 'unpaid',
            $paid + 0.01 >= $amount => 'paid',
            default => 'partial',
        };

        $invoice->forceFill(['status' => $status])->save();
    }

    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $invoice = $payment->invoice;
            $this->ledger->removeFor(Payment::class, $payment->id);
            $payment->delete();

            if ($invoice) {
                $this->syncInvoiceStatus($invoice);
            }
        });
    }

    private function storeProof(UploadedFile $file): string
    {
        $directory = public_path('uploads/proofs');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = 'proof-'.now()->format('YmdHis').'-'.uniqid().'.'.$file->getClientOriginalExtension();
        $file->move($directory, $filename);

        return 'uploads/proofs/'.$filename;
    }
}
