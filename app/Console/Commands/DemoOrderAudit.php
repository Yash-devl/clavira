<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Review;
use App\Services\InvoiceService;
use Illuminate\Console\Command;

/**
 * Report what demo-mode checkout left behind in a database.
 *
 * Until 2026-12-14 a demo checkout wrote order.status = 'paid' having collected
 * nothing, because verifySignature() waves through any 'stub_' id while the
 * gateway is disabled. 'paid' feeds reported revenue, the verified-purchase
 * badge on reviews, and the GST invoice series, so every demo order since
 * launch has been telling those three things it was real money.
 *
 * The code no longer does that, but rows already written are untouched. This
 * command measures the backlog so somebody with database access can decide what
 * to correct.
 *
 * STRICTLY READ-ONLY. It runs SELECTs and prints. There is deliberately no
 * --fix: what the right correction is (void the orders, cancel them, reissue
 * the invoice series, strip review badges) is an accounting and tax question
 * for the owners, not something a command should guess. It also never shells
 * out, so it is safe on the Cloud server where proc_open is disabled.
 */
class DemoOrderAudit extends Command
{
    protected $signature = 'clavira:demo-audit';

    protected $description = 'Read-only: report orders, revenue, invoices and review badges left behind by demo checkout';

    /** What DashboardController counts as revenue. */
    private const REVENUE_STATUSES = ['paid', 'processing', 'shipped', 'delivered'];

    public function handle(): int
    {
        $this->newLine();
        $this->line('<options=bold>Demo-mode checkout audit</> — read-only, nothing is modified.');
        $this->newLine();

        // A demo payment is one the stub branch of RazorpayGateway::createOrder
        // wrote. 'gateway' is the reliable marker: gateway_payment_id was only
        // set to 'demo' from the confirm step, so it misses abandoned ones.
        $demoOrders = Order::whereHas('payments', fn ($q) => $q->where('gateway', 'stub'));

        $total = (clone $demoOrders)->count();

        if ($total === 0) {
            $this->info('No demo orders in this database. Nothing to clean up.');

            return self::SUCCESS;
        }

        $this->line("Orders with a demo (stub) payment: <options=bold>{$total}</>");
        $this->newLine();

        $this->byStatus($demoOrders);
        $this->revenue($demoOrders);
        $this->invoices($demoOrders);
        $this->reviewBadges();

        $this->newLine();
        $this->warn('Nothing above has been changed. Deciding what to correct — and whether the');
        $this->warn('invoice series has to be restated — is an accounting call for the owners.');
        $this->newLine();

        return self::SUCCESS;
    }

    private function byStatus($demoOrders): void
    {
        $rows = (clone $demoOrders)
            ->selectRaw('status, count(*) as n, sum(total) as amount')
            ->groupBy('status')
            ->orderByDesc('n')
            ->get();

        $this->line('<options=bold>By order status</>');
        $this->table(
            ['Status', 'Orders', 'Total value', 'Claims money?'],
            $rows->map(fn ($r) => [
                $r->status,
                $r->n,
                $this->money((float) $r->amount),
                in_array($r->status, self::REVENUE_STATUSES, true) ? 'YES' : 'no',
            ])->all()
        );
    }

    private function revenue($demoOrders): void
    {
        $inflated = (float) (clone $demoOrders)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->sum('total');

        $genuine = (float) Order::whereIn('status', self::REVENUE_STATUSES)
            ->whereDoesntHave('payments', fn ($q) => $q->where('gateway', 'stub'))
            ->sum('total');

        $this->line('<options=bold>Reported revenue</> (admin dashboard, before refunds)');
        $this->line('  Shown today        '.$this->money($inflated + $genuine));
        $this->line('  Of which demo      <fg=red>'.$this->money($inflated).'</>');
        $this->line('  Genuine            '.$this->money($genuine));
        $this->newLine();
    }

    private function invoices($demoOrders): void
    {
        $demoIds = (clone $demoOrders)->pluck('id');

        $issued = Invoice::whereIn('order_id', $demoIds)
            ->with('order:id,order_no,status,total')
            ->orderBy('fiscal_year')
            ->orderBy('sequence')
            ->get();

        $this->line('<options=bold>Tax invoices issued against a demo order</>');

        if ($issued->isEmpty()) {
            $this->line('  None. The invoice series is clean.');
            $this->newLine();
        } else {
            $this->table(
                ['Invoice no.', 'FY', 'Seq', 'Order', 'Order status', 'Value'],
                $issued->map(fn (Invoice $i) => [
                    $i->invoice_no,
                    $i->fiscal_year,
                    $i->sequence,
                    $i->order?->order_no ?? '—',
                    $i->order?->status ?? '—',
                    $this->money((float) ($i->order?->total ?? 0)),
                ])->all()
            );

            $this->error('  These numbers are consumed. The series is gapless by design, so');
            $this->error('  removing them leaves holes — restating is a decision for the owners.');
            $this->newLine();
        }

        // How many more could still be minted from what is already in the
        // database: the code change stops new demo orders reaching 'paid', but
        // pre-existing rows are still sitting in an invoiceable status.
        // No Order::invoice() relation exists, and adding one to a domain model
        // for an audit command is not worth the blast radius — subquery instead.
        $exposed = Order::whereIn('id', $demoIds)
            ->whereIn('status', InvoiceService::INVOICEABLE)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('invoices')
                ->whereColumn('invoices.order_id', 'orders.id'))
            ->count();

        if ($exposed > 0) {
            $this->line('<options=bold>Still exposed</>');
            $this->error("  {$exposed} demo order(s) remain in an invoiceable status with no invoice yet.");
            $this->line('  Each is one customer click away from taking another number out of the series.');
            $this->newLine();
        }
    }

    /**
     * hasPurchased() keys on email + product + order status, and reviews do not
     * record which order justified the badge. So this reports the reviews whose
     * badge rests ONLY on a demo order — there is no genuine qualifying order
     * behind them.
     */
    private function reviewBadges(): void
    {
        $suspect = Review::where('verified', true)
            ->get(['id', 'email', 'product_id', 'status'])
            ->filter(function (Review $r) {
                $genuine = Order::where('email', $r->email)
                    ->whereIn('status', self::REVENUE_STATUSES)
                    ->whereDoesntHave('payments', fn ($q) => $q->where('gateway', 'stub'))
                    ->whereHas('items', fn ($q) => $q->where('product_id', $r->product_id))
                    ->exists();

                return ! $genuine;
            });

        $this->line('<options=bold>Verified-purchase review badges</>');

        if ($suspect->isEmpty()) {
            $this->line('  None resting only on a demo order.');
        } else {
            $live = $suspect->where('status', 'approved')->count();
            $this->error("  {$suspect->count()} verified review(s) have no genuine qualifying order behind them.");
            $this->line("  {$live} of those are approved and visible on the storefront.");
            $this->line('  Review IDs: '.$suspect->pluck('id')->implode(', '));
        }

        $this->newLine();
    }

    /** Indian digit grouping, matching the invoice and order-email templates. */
    private function money(float $v): string
    {
        $s = number_format(abs($v), 2, '.', '');
        [$int, $dec] = explode('.', $s);

        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);

        $grouped = $rest !== '' && $rest !== false
            ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3
            : $last3;

        return ($v < 0 ? '-' : '').'Rs '.$grouped.'.'.$dec;
    }
}
