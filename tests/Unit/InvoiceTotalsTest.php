<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\VatBreakdown;
use App\Services\SampleInvoice;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class InvoiceTotalsTest extends TestCase
{
    private function invoice(): \App\Data\Invoice
    {
        return SampleInvoice::create(new DateTimeImmutable('2026-12-15'));
    }

    public function test_line_amounts_are_quantity_times_unit_price(): void
    {
        $amounts = array_map(fn ($line) => $line->netAmount(), $this->invoice()->lines);

        $this->assertSame([76000, 120000, 2990], $amounts);
    }

    public function test_net_vat_and_gross_totals_are_correct(): void
    {
        $invoice = $this->invoice();

        $this->assertSame(198990, $invoice->netTotal());   // 1.989,90 €
        $this->assertSame(37449, $invoice->vatTotal());    //   374,49 €
        $this->assertSame(236439, $invoice->grossTotal()); // 2.364,39 €
    }

    public function test_vat_is_grouped_and_rounded_per_rate(): void
    {
        $this->assertEquals(
            [new VatBreakdown(19, 196000, 37240), new VatBreakdown(7, 2990, 209)],
            $this->invoice()->vatBreakdowns(),
        );
    }

    public function test_due_date_is_issue_date_plus_payment_term(): void
    {
        $this->assertSame('2026-12-29', $this->invoice()->dueDate()->format('Y-m-d'));
    }
}
