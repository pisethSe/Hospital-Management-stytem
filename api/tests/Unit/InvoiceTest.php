<?php

namespace Tests\Unit;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvoiceTest extends TestCase
{
    public static function settlements(): array
    {
        return [
            'no payments' => ['0.00', [], '30.30', '0.00', '30.30', 'unpaid'],
            'partial payment after discount' => ['5.00', ['10.10'], '25.30', '10.10', '15.20', 'partial'],
            'one cent still due' => ['0.00', ['30.29'], '30.30', '30.29', '0.01', 'partial'],
            'split payment' => ['5.00', ['10.10', '15.20'], '25.30', '25.30', '0.00', 'paid'],
            'fully discounted' => ['30.30', [], '0.00', '0.00', '0.00', 'paid'],
        ];
    }

    #[DataProvider('settlements')]
    public function test_recalculation_tracks_payments_and_discount(
        string $discount,
        array $payments,
        string $net,
        string $paid,
        string $due,
        string $status,
    ): void {
        $invoice = $this->getMockBuilder(Invoice::class)->onlyMethods(['save'])->getMock();
        $invoice->expects($this->once())->method('save')->willReturn(true);
        $invoice->discount = $discount;
        $invoice->setRelation('items', collect([
            new InvoiceItem(['total' => '10.10']),
            new InvoiceItem(['total' => '20.20']),
        ]));
        $invoice->setRelation('payments', collect($payments)->map(
            fn (string $amount) => new Payment(['amount' => $amount])
        ));

        $invoice->recalculate();

        $this->assertSame('30.30', $invoice->total_amount);
        $this->assertSame($net, $invoice->net_amount);
        $this->assertSame($paid, $invoice->paid_amount);
        $this->assertSame($due, $invoice->due_amount);
        $this->assertSame($status, $invoice->status);
    }
}
