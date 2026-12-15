<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\InvoiceFormMapper;
use App\Services\SampleInvoice;
use DateTimeImmutable;
use Tests\TestCase;

class CreateInvoiceTest extends TestCase
{
    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        $form = (new InvoiceFormMapper())->toForm(SampleInvoice::create(new DateTimeImmutable('2026-12-15')));

        return array_replace_recursive($form, $overrides);
    }

    public function test_home_page_shows_both_functions(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Rechnung erstellen')
            ->assertSee('Eingehende E-Rechnung prüfen')
            ->assertSee('Demo mit erfundenen Daten – keine Steuerberatung.');
    }

    public function test_form_is_prefilled_with_sample_data_and_totals(): void
    {
        $this->get('/erstellen')
            ->assertOk()
            ->assertSee('Musterfirma Nord GmbH')
            ->assertSee('04011000-12345-34')
            ->assertSee('2.364,39 €');
    }

    public function test_totals_are_recalculated_on_the_server_for_changed_lines(): void
    {
        $form = $this->form();
        $form['lines'][0]['quantity'] = '10'; // 10 × 95 € instead of 8 × 95 €

        // Net 950 + 1.200 + 29,90 = 2.179,90 €; VAT 19 % on 2.150,00 = 408,50 €, 7 % on 29,90 = 2,09 €
        $this->post('/erstellen', $form)
            ->assertOk()
            ->assertSee('2.179,90 €')
            ->assertSee('408,50 €')
            ->assertSee('2.590,49 €')
            ->assertDontSee('Bitte prüfen Sie Ihre Eingaben');
    }

    public function test_xrechnung_download(): void
    {
        $response = $this->post('/erstellen/xrechnung', $this->form());

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertDownload('RE-2026-0001_xrechnung.xml');
        $this->assertStringContainsString('<rsm:CrossIndustryInvoice', $response->getContent());
    }

    public function test_zugferd_download(): void
    {
        $response = $this->post('/erstellen/zugferd', $this->form());

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('RE-2026-0001_zugferd.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_invalid_input_is_rejected_with_german_messages(): void
    {
        $form = $this->form();
        $form['lines'][0]['vat_rate'] = '16';
        $form['iban'] = 'DE00123';
        $form['buyer_reference'] = '';

        $this->from('/erstellen')->post('/erstellen/xrechnung', $form)
            ->assertRedirect('/erstellen')
            ->assertSessionHasErrors(['lines.0.vat_rate', 'iban', 'buyer_reference']);
    }

    public function test_validation_messages_are_shown_in_german(): void
    {
        $form = $this->form();
        $form['iban'] = 'DE00123';
        $form['buyer_reference'] = '';

        $this->from('/erstellen')->followingRedirects()->post('/erstellen/xrechnung', $form)
            ->assertOk()
            ->assertSee('Bitte prüfen Sie Ihre Eingaben')
            ->assertSee('Die IBAN ist ungültig (Format oder Prüfziffer).')
            ->assertSee('Käuferreferenz ist ein Pflichtfeld.');
    }

    public function test_at_least_one_line_is_required(): void
    {
        $form = $this->form();
        $form['lines'] = [];

        $this->from('/erstellen')->post('/erstellen', $form)->assertSessionHasErrors('lines');
    }
}
