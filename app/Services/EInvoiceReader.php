<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\ReadInvoice;
use App\Exceptions\UnreadableInvoiceException;
use horstoeko\invoicesuite\InvoiceSuiteDocumentReader;
use horstoeko\invoicesuite\InvoiceSuitePdfDocumentReader;
use Throwable;

/**
 * Reads an XRechnung / ZUGFeRD / Factur-X file (XML or PDF with embedded XML) for display.
 */
final class EInvoiceReader
{
    private const FORMATS = [
        'xrechnungcii' => 'XRechnung 3.0 (UN/CEFACT CII)',
        'xrechnungublinvoice' => 'XRechnung 3.0 (UBL Invoice)',
        'xrechnungublcreditnote' => 'XRechnung 3.0 (UBL Gutschrift)',
        'zffxminimum' => 'ZUGFeRD / Factur-X – Profil MINIMUM',
        'zffxbasicwl' => 'ZUGFeRD / Factur-X – Profil BASIC WL',
        'zffxbasic' => 'ZUGFeRD / Factur-X – Profil BASIC',
        'zffxcomfort' => 'ZUGFeRD / Factur-X – Profil EN 16931',
        'zffxextended' => 'ZUGFeRD / Factur-X – Profil EXTENDED',
        'peppol' => 'Peppol BIS Billing 3.0 (UBL)',
    ];

    /**
     * @param  string  $content  raw file content
     * @param  string  $extension  "xml" or "pdf"
     *
     * @throws UnreadableInvoiceException
     */
    public function read(string $content, string $extension): ReadInvoice
    {
        $isPdf = strtolower($extension) === 'pdf';
        $xml = $isPdf ? $this->extractXml($content) : $content;

        $this->assertSafeXml($xml);

        try {
            $document = InvoiceSuiteDocumentReader::createFromContent($xml);
        } catch (Throwable) {
            throw new UnreadableInvoiceException(
                'Die Datei wurde nicht als E-Rechnung erkannt (unterstützt: XRechnung, ZUGFeRD/Factur-X, Peppol).'
            );
        }

        return $this->map($document, $isPdf ? 'ZUGFeRD-PDF' : 'XML', $xml);
    }

    private function extractXml(string $pdf): string
    {
        if (!str_starts_with($pdf, '%PDF-')) {
            throw new UnreadableInvoiceException('Die Datei ist keine gültige PDF-Datei.');
        }

        try {
            $reader = InvoiceSuitePdfDocumentReader::createFromContent($pdf);
            $attachment = $reader->getInvoiceDocumentAttachment();
        } catch (Throwable) {
            $attachment = null;
        }

        $xml = $attachment?->getAttachmentContent();
        if (!is_string($xml) || $xml === '') {
            throw new UnreadableInvoiceException(
                'Die PDF enthält keine eingebettete E-Rechnung (kein ZUGFeRD/Factur-X-XML gefunden).'
            );
        }

        return $xml;
    }

    /**
     * Rejects documents with a DTD before any XML parser sees them, so external or
     * recursive entities (XXE, "billion laughs") cannot be used. E-invoices never need a DTD.
     */
    private function assertSafeXml(string $xml): void
    {
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $xml) === 1) {
            throw new UnreadableInvoiceException('XML mit DTD/Entity-Deklarationen wird aus Sicherheitsgründen nicht verarbeitet.');
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $loaded = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            throw new UnreadableInvoiceException('Die Datei enthält kein wohlgeformtes XML.');
        }
    }

    private function map(InvoiceSuiteDocumentReader $doc, string $sourceType, string $xml): ReadInvoice
    {
        $doc->getDocumentNo($number)
            ->getDocumentDate($issueDate)
            ->getDocumentCurrency($currency)
            ->getDocumentBuyerReference($buyerReference)
            ->getDocumentSellerName($sellerName)
            ->getDocumentBuyerName($buyerName)
            ->getDocumentSummation($net, $charges, $allowances, $taxBasis, $taxTotal, $taxTotal2, $gross, $due, $prepaid, $rounding);

        $seller = ['name' => $sellerName, 'street' => null, 'postcode' => null, 'city' => null, 'country' => null,
            'vatId' => null, 'email' => null, 'contact' => null, 'phone' => null];
        if ($doc->firstDocumentSellerAddress()) {
            $doc->getDocumentSellerAddress($seller['street'], $l2, $l3, $seller['postcode'], $seller['city'], $seller['country'], $sub);
        }
        if ($doc->firstDocumentSellerTaxRegistration()) {
            $doc->getDocumentSellerTaxRegistration($type, $seller['vatId']);
        }
        if ($doc->firstDocumentSellerCommunication()) {
            $doc->getDocumentSellerCommunication($type, $seller['email']);
        }
        if ($doc->firstDocumentSellerContact()) {
            $doc->getDocumentSellerContact($seller['contact'], $department, $seller['phone'], $fax, $contactEmail);
        }

        $buyer = ['name' => $buyerName, 'street' => null, 'postcode' => null, 'city' => null, 'country' => null, 'email' => null];
        if ($doc->firstDocumentBuyerAddress()) {
            $doc->getDocumentBuyerAddress($buyer['street'], $l2, $l3, $buyer['postcode'], $buyer['city'], $buyer['country'], $sub);
        }
        if ($doc->firstDocumentBuyerCommunication()) {
            $doc->getDocumentBuyerCommunication($type, $buyer['email']);
        }

        $lines = [];
        if ($doc->firstDocumentPosition()) {
            do {
                $doc->getDocumentPosition($id, $parentId, $status, $statusReason)
                    ->getDocumentPositionProductDetails($productId, $name, $description, $sellerId, $buyerId, $globalId, $globalIdType, $industryId, $modelId, $batchId, $brand, $model, $origin)
                    ->getDocumentPositionQuantities($quantity, $unit, $q2, $u2, $q3, $u3, $q4, $u4);
                $unitPrice = $rate = $lineNet = null;
                if ($doc->firstDocumentPositionNetPrice()) {
                    $doc->getDocumentPositionNetPrice($unitPrice, $basisQuantity, $basisUnit);
                }
                if ($doc->firstDocumentPositionTax()) {
                    $doc->getDocumentPositionTax($category, $taxType, $taxAmount, $rate, $reason, $reasonCode);
                }
                if ($doc->firstDocumentPositionSummation()) {
                    $doc->getDocumentPositionSummation($lineNet, $c, $d, $t, $g);
                }
                $lines[] = ['id' => $id, 'name' => $name, 'quantity' => $quantity, 'unit' => $unit,
                    'unitPrice' => $unitPrice, 'vatRate' => $rate, 'netAmount' => $lineNet];
            } while ($doc->nextDocumentPosition());
        }

        $taxes = [];
        if ($doc->firstDocumentTax()) {
            do {
                $doc->getDocumentTax($category, $taxType, $basis, $amount, $rate, $reason, $reasonCode, $dueDate, $dueCode);
                $taxes[] = ['category' => $category, 'rate' => $rate, 'basis' => $basis, 'amount' => $amount];
            } while ($doc->nextDocumentTax());
        }

        $payment = ['iban' => null, 'accountHolder' => null, 'terms' => null, 'dueDate' => null];
        if ($doc->firstDocumentPaymentMean()) {
            $doc->getDocumentPaymentMean($typeCode, $meanName, $cardId, $cardHolder, $buyerIban,
                $payment['iban'], $payment['accountHolder'], $proprietaryId, $bic, $reference, $mandate);
        }
        if ($doc->firstDocumentPaymentTerm()) {
            $doc->getDocumentPaymentTerm($terms, $payment['dueDate'], $mandate);
            $payment['terms'] = $terms !== null ? trim($terms) : null;
        }

        $notes = [];
        if ($doc->firstDocumentNote()) {
            do {
                $doc->getDocumentNote($content, $contentCode, $subjectCode);
                if (filled($content)) {
                    $notes[] = trim($content);
                }
            } while ($doc->nextDocumentNote());
        }

        $providerId = $doc->getCurrentDocumentFormatProvider()?->getUniqueId() ?? '';

        return new ReadInvoice(
            format: self::FORMATS[$providerId] ?? ($providerId !== '' ? $providerId : 'unbekannt'),
            sourceType: $sourceType,
            number: $number,
            issueDate: $issueDate,
            currency: $currency,
            buyerReference: $buyerReference,
            seller: $seller,
            buyer: $buyer,
            lines: $lines,
            taxes: $taxes,
            totals: ['net' => $net, 'taxBasis' => $taxBasis, 'tax' => $taxTotal, 'gross' => $gross, 'due' => $due],
            payment: $payment,
            notes: $notes,
            xml: $xml,
        );
    }
}
