<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Invoice;
use App\Support\Money;
use horstoeko\invoicesuite\InvoiceSuiteDocumentBuilder;
use horstoeko\invoicesuite\InvoiceSuitePdfDocumentBuilder;

/**
 * Creates the XRechnung (UN/CEFACT CII) and the ZUGFeRD PDF with horstoeko/invoicesuite.
 */
final class EInvoiceWriter
{
    /** InvoiceSuite provider for XRechnung 3.0 in CII syntax. */
    public const PROVIDER = 'xrechnungcii';

    public function __construct(
        private readonly InvoicePdfRenderer $pdfRenderer,
    ) {}

    /** XRechnung 3.0 as XML string. */
    public function xrechnung(Invoice $invoice): string
    {
        return $this->builder($invoice)->getContent();
    }

    /**
     * ZUGFeRD / Factur-X PDF (PDF/A-3) with the XRechnung embedded as "xrechnung.xml",
     * so the same KoSIT validator can check it.
     */
    public function zugferdPdf(Invoice $invoice): string
    {
        $visiblePage = $this->pdfRenderer->render($invoice);

        return InvoiceSuitePdfDocumentBuilder::createFromDocumentBuilderAndPdfContent($this->builder($invoice), $visiblePage)
            // PDF/A-3b: the visible page is not a tagged PDF, so "accessible" (3a) would be wrong.
            ->setPdfAConformanceLevelToBasic()
            ->setAdditionalCreatorTool('Ordavo E-Rechnung Demo')
            ->generatePdfDocumentAndGetContent();
    }

    private function builder(Invoice $invoice): InvoiceSuiteDocumentBuilder
    {
        $seller = $invoice->seller;
        $buyer = $invoice->buyer;

        $builder = InvoiceSuiteDocumentBuilder::createByProviderUniqueId(self::PROVIDER)
            ->setDocumentNo($invoice->number)
            ->setDocumentType('380') // commercial invoice
            ->setDocumentDate($invoice->issueDate)
            ->setDocumentCurrency($invoice->currency)
            ->setDocumentBuyerReference($invoice->buyerReference) // BT-10 (Leitweg-ID)
            ->setDocumentSupplyChainEvent($invoice->deliveryDate) // BT-72 delivery date
            ->setDocumentSellerName($seller->name)
            ->setDocumentSellerAddress($seller->street, null, null, $seller->postcode, $seller->city, $seller->countryCode)
            ->setDocumentSellerContact($seller->contactName, null, $seller->phone, null, $seller->email)
            ->setDocumentSellerCommunication('EM', $seller->email) // BT-34
            ->setDocumentBuyerName($buyer->name)
            ->setDocumentBuyerAddress($buyer->street, null, null, $buyer->postcode, $buyer->city, $buyer->countryCode)
            ->setDocumentBuyerCommunication('EM', $buyer->email) // BT-49
            ->setDocumentPaymentMeanAsCreditTransferSepa($invoice->iban, $invoice->accountHolder)
            ->setDocumentPaymentTerm($invoice->paymentTerms(), $invoice->dueDate());

        if ($seller->vatId !== null) {
            $builder->setDocumentSellerTaxRegistration('VA', $seller->vatId);
        }
        if ($invoice->note !== null) {
            $builder->setDocumentNote($invoice->note);
        }

        foreach ($invoice->lines as $line) {
            $builder->addDocumentPosition($line->id)
                ->setDocumentPositionProductDetails(null, $line->name)
                ->setDocumentPositionNetPrice(Money::toFloat($line->unitPriceCents))
                ->setDocumentPositionQuantities(Money::quantityToFloat($line->scaledQuantity), $line->unit->value)
                ->setDocumentPositionTax($line->vatRate === 0 ? 'Z' : 'S', 'VAT', null, (float) $line->vatRate)
                ->setDocumentPositionSummation(Money::toFloat($line->netAmount()));
        }

        foreach ($invoice->vatBreakdowns() as $vat) {
            $builder->addDocumentTax(
                $vat->category(),
                'VAT',
                Money::toFloat($vat->taxableAmount),
                Money::toFloat($vat->taxAmount),
                (float) $vat->rate,
            );
        }

        return $builder->setDocumentSummation(
            newNetAmount: Money::toFloat($invoice->netTotal()),
            newChargeTotalAmount: 0.0,
            newDiscountTotalAmount: 0.0,
            newTaxBasisAmount: Money::toFloat($invoice->netTotal()),
            newTaxTotalAmount: Money::toFloat($invoice->vatTotal()),
            newGrossAmount: Money::toFloat($invoice->grossTotal()),
            newDueAmount: Money::toFloat($invoice->grossTotal()),
            newPrepaidAmount: 0.0,
        );
    }
}
