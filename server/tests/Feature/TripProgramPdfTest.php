<?php

namespace Tests\Feature;

use App\Filament\Resources\Trips\Pages\CreateTrip;
use App\Filament\Resources\Trips\Pages\EditTrip;
use App\Models\Departure;
use App\Models\Trip;
use App\Models\TripProgram;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TripProgramPdfTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('trip-programs');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_employee_can_upload_replace_and_remove_the_program(): void
    {
        $this->actingAs(User::factory()->active()->create());

        Livewire::test(CreateTrip::class)->fillForm([
            'title' => 'Put u Split',
            'destination' => 'Split',
            'program_pdf' => [UploadedFile::fake()->create('Prvi program.pdf', 20480, 'application/pdf')],
        ])->call('create')->assertHasNoFormErrors();

        $trip = Trip::sole();
        $firstFile = $trip->program_pdf;
        Storage::disk('trip-programs')->assertExists($firstFile);
        $this->assertNotSame('Prvi program.pdf', $firstFile);

        Livewire::test(EditTrip::class, ['record' => $trip->id])
            ->fillForm(['program_pdf' => [UploadedFile::fake()->createWithContent('Novi program.pdf', "%PDF-1.4\nNovi program")]])
            ->call('save')->assertHasNoFormErrors();

        $newFile = $trip->refresh()->program_pdf;
        Storage::disk('trip-programs')->assertMissing($firstFile)->assertExists($newFile);

        Livewire::test(EditTrip::class, ['record' => $trip->id])
            ->fillForm(['program_pdf' => []])->call('save')->assertHasNoFormErrors();

        $this->assertNull($trip->refresh()->program_pdf);
        Storage::disk('trip-programs')->assertMissing($newFile);
    }

    #[TestWith(['not-a-pdf'])]
    #[TestWith(['foreign-path'])]
    public function test_invalid_upload_preserves_the_saved_program(string $scenario): void
    {
        $this->actingAs(User::factory()->active()->create());
        $trip = $this->tripWithPdf();
        $other = $this->tripWithPdf(['program_pdf' => 'tudi-program.pdf']);

        $upload = match ($scenario) {
            'not-a-pdf' => UploadedFile::fake()->createWithContent('program.pdf', 'običan tekst')->mimeType('text/plain'),
            'foreign-path' => $other->program_pdf,
        };

        Livewire::test(EditTrip::class, ['record' => $trip->id])
            ->fillForm(['program_pdf' => [$upload]])->call('save')->assertHasFormErrors(['program_pdf']);

        $this->assertSame('program.pdf', $trip->refresh()->program_pdf);
        Storage::disk('trip-programs')->assertExists([$trip->program_pdf, $other->program_pdf]);
    }

    public function test_published_pdf_opens_inline_and_missing_file_leaves_the_written_program(): void
    {
        $trip = $this->tripWithPdf();
        $page = route('trips.show', $trip->slug);
        $document = route('trips.program-pdf', $trip->slug);

        $this->get($page)->assertOk()
            ->assertSee('data-itinerary="pdf"', false)
            ->assertSee('href="'.$document.'" target="_blank"', false)
            ->assertSee('Pogledaj cijeli program (PDF)');

        $this->get($document)->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=program-putovanja.pdf')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeaderMissing('Set-Cookie');
        $this->withHeader('Range', 'bytes=0-7')->get($document)->assertStatus(206);

        $trip->update(['program' => 'Razgled grada']);
        Storage::disk('trip-programs')->delete($trip->program_pdf);

        $this->get($page)->assertOk()->assertSee('Razgled grada')->assertDontSee('Pogledaj cijeli program (PDF)');
        $this->get($document)->assertNotFound();
    }

    public function test_unpublished_pdf_is_employee_only_and_soft_delete_preserves_it_for_restore(): void
    {
        $trip = $this->tripWithPdf(['status' => 'draft']);
        $document = route('trips.program-pdf', $trip->slug);
        $preview = route('admin.preview.trips.program-pdf', $trip);

        $this->get($document)->assertNotFound();
        $this->get($preview)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($preview)->assertForbidden();
        $this->actingAs(User::factory()->active()->create())->get($preview)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(route('admin.preview.trips', $trip))->assertOk()->assertSee($preview);

        $trip->update(['status' => 'published']);
        $trip->delete();
        $this->get($document)->assertNotFound();
        $this->get($preview)->assertNotFound();
        Storage::disk('trip-programs')->assertExists($trip->program_pdf);
        $trip->restore();
        $this->get($document)->assertOk();
        $trip->forceDelete();
        Storage::disk('trip-programs')->assertMissing('program.pdf');
    }

    public function test_changing_departures_keeps_the_pdf_and_shows_the_selected_written_program(): void
    {
        $trip = $this->tripWithPdf();
        $program = TripProgram::factory()->for($trip)->days(1, 'Prva ruta')->create();
        $first = Departure::factory()->for($trip)->create(['trip_program_id' => $program->id]);
        $secondProgram = TripProgram::factory()->for($trip)->days(1, 'Druga ruta')->create();
        $second = Departure::factory()->for($trip)->create(['trip_program_id' => $secondProgram->id]);
        $pdfUrl = route('trips.program-pdf', $trip->slug);

        $this->get(route('trips.show', ['trip' => $trip->slug, 'departure' => $first->id]))->assertOk()
            ->assertSeeInOrder([$pdfUrl, 'Prva ruta 1'])->assertDontSee('Druga ruta 1');
        $this->get(route('trips.show', ['trip' => $trip->slug, 'departure' => $second->id]))->assertOk()
            ->assertSeeInOrder([$pdfUrl, 'Druga ruta 1'])->assertDontSee('Prva ruta 1');
    }

    private function tripWithPdf(array $attributes = []): Trip
    {
        $trip = Trip::factory()->create($attributes + ['status' => 'published', 'program_pdf' => 'program.pdf']);
        Storage::disk('trip-programs')->put($trip->program_pdf, "%PDF-1.4\nOgledni program\n");

        return $trip;
    }
}
