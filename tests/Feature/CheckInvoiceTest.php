<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\InvoiceValidator;
use App\Validation\ValidationMessage;
use App\Validation\ValidationResult;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;

class CheckInvoiceTest extends TestCase
{
    /** Replaces the KoSIT validator (Java) with a mock returning the given result. */
    private function mockValidator(ValidationResult $result, int $expectedCalls = 1): void
    {
        $validator = Mockery::mock(InvoiceValidator::class);
        $validator->shouldReceive('validate')->times($expectedCalls)->andReturn($result);
        $this->app->instance(InvoiceValidator::class, $validator);
    }

    public function test_page_offers_upload_and_samples(): void
    {
        $this->get('/pruefen')
            ->assertOk()
            ->assertSee('type="file"', false)
            ->assertSee('Gültige XRechnung (XML)')
            ->assertSee('Fehlerhafte XRechnung (XML)');
    }

    public function test_valid_xml_is_shown_readable_with_a_green_result(): void
    {
        $this->mockValidator(ValidationResult::acceptable([], 'EN16931 XRechnung (CII)'));
        $file = UploadedFile::fake()->createWithContent('rechnung.xml', file_get_contents(base_path('samples/xrechnung-gueltig.xml')));

        $this->post('/pruefen', ['invoice' => $file])
            ->assertOk()
            ->assertSee('Gültig – 0 Fehler, 0 Warnungen')
            ->assertSee('Rechnung RE-2026-0001')
            ->assertSee('Musterfirma Nord GmbH')
            ->assertSee('Beispiel Handels AG')
            ->assertSee('Softwareentwicklung')
            ->assertSee('2.364,39 €')
            ->assertSee('DE02 1203 0000 0000 2020 51');
    }

    public function test_zugferd_pdf_is_read_from_the_embedded_xml(): void
    {
        $this->mockValidator(ValidationResult::acceptable([], 'EN16931 XRechnung (CII)'));
        $file = UploadedFile::fake()->createWithContent('rechnung.pdf', file_get_contents(base_path('samples/zugferd-gueltig.pdf')));

        $this->post('/pruefen', ['invoice' => $file])
            ->assertOk()
            ->assertSee('gelesen aus ZUGFeRD-PDF')
            ->assertSee('Rechnung RE-2026-0001');
    }

    public function test_validation_errors_are_listed_with_rule_id_and_text(): void
    {
        $this->mockValidator(ValidationResult::rejected([
            new ValidationMessage('error', 'BR-DE-15', 'Das Element "Buyer reference" (BT-10) muss übermittelt werden.'),
            new ValidationMessage('warning', 'BR-DE-21', 'Hinweis zur Spezifikationskennung.'),
        ], 'EN16931 XRechnung (CII)'));

        $this->post('/pruefen/beispiel/fehlerhaft')
            ->assertOk()
            ->assertSee('Ungültig – 1 Fehler, 1 Warnungen')
            ->assertSee('BR-DE-15')
            ->assertSee('Das Element &quot;Buyer reference&quot; (BT-10) muss übermittelt werden.', false);
    }

    public function test_missing_validator_shows_a_message_instead_of_crashing(): void
    {
        $this->mockValidator(ValidationResult::unavailable('Java konnte nicht gestartet werden.'));

        $this->post('/pruefen/beispiel/gueltig')
            ->assertOk()
            ->assertSee('Prüfung nicht möglich')
            ->assertSee('Java konnte nicht gestartet werden.')
            ->assertSee('Rechnung RE-2026-0001');
    }

    public function test_wrong_file_type_is_rejected(): void
    {
        $this->mockValidator(ValidationResult::acceptable([], null), expectedCalls: 0);
        $file = UploadedFile::fake()->createWithContent('rechnung.txt', 'Hallo');

        $this->from('/pruefen')->post('/pruefen', ['invoice' => $file])
            ->assertRedirect('/pruefen')
            ->assertSessionHasErrors('invoice');
    }

    public function test_pdf_extension_with_other_content_is_rejected(): void
    {
        // Real uploads are already stopped by the MIME check (fileinfo); fake uploads take the
        // MIME type from the extension, so this test covers the second check in the reader.
        $this->mockValidator(ValidationResult::acceptable([], null), expectedCalls: 0);
        $file = UploadedFile::fake()->createWithContent('rechnung.pdf', "\x89PNG\r\n\x1a\n" . str_repeat("\0", 64));

        $this->post('/pruefen', ['invoice' => $file])
            ->assertStatus(422)
            ->assertSee('Die Datei ist keine gültige PDF-Datei.');
    }

    public function test_too_large_file_is_rejected(): void
    {
        $this->mockValidator(ValidationResult::acceptable([], null), expectedCalls: 0);
        $file = UploadedFile::fake()->create('rechnung.pdf', 5121, 'application/pdf'); // 5 MB + 1 KB

        $this->from('/pruefen')->post('/pruefen', ['invoice' => $file])
            ->assertRedirect('/pruefen')
            ->assertSessionHasErrors('invoice');
    }

    public function test_non_invoice_xml_shows_a_read_error(): void
    {
        $this->mockValidator(ValidationResult::acceptable([], null), expectedCalls: 0);
        $file = UploadedFile::fake()->createWithContent('notiz.xml', '<?xml version="1.0"?><notiz>Hallo</notiz>');

        $this->post('/pruefen', ['invoice' => $file])
            ->assertStatus(422)
            ->assertSee('nicht als E-Rechnung erkannt');
    }

    public function test_unknown_sample_returns_404(): void
    {
        $this->post('/pruefen/beispiel/unbekannt')->assertNotFound();
    }
}
