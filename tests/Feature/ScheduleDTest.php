<?php
namespace Tests\Feature;

use App\Models\ScheduleD;
use App\Models\User;
use Database\Seeders\ScheduleDPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScheduleDTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ScheduleDPermissionSeeder::class);
        Storage::fake('schedule-d-imports');
    }

    private function manager(): User
    {
        $user = User::factory()->create();
        $user->assignRole('schedule-d-manager');
        return $user;
    }

    private function payload(array $override = []): array
    {
        return array_replace([
            'reference' => 'TEST-D-001', 'recipient_tin' => '0012345678',
            'recipient_name' => 'Synthetic Recipient', 'payment_date' => '2026-03-15',
            'gross_amount' => '1000.25', 'withheld_amount' => '100.25', 'currency' => 'ETB',
        ], $override);
    }

    private function createRecord(User $user, array $override = []): ScheduleD
    {
        $reference = $override['reference'] ?? 'TEST-D-001';
        $this->actingAs($user)->post(route('schedule-d.store'), $this->payload($override))->assertRedirect();
        return ScheduleD::forCustomer($user->customer_id)->where('reference', $reference)->firstOrFail();
    }

    private function csv(string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('schedule-d.csv', $contents);
    }

    private function sample(string $name): UploadedFile
    {
        return new UploadedFile(base_path('samples/'.$name), $name, null, null, true);
    }

    private function header(): string
    {
        return "reference,recipient_tin,recipient_name,payment_date,gross_amount,withheld_amount,currency\n";
    }

    public function test_guest_cannot_access_module(): void
    {
        $this->get(route('schedule-d.index'))->assertRedirect(route('login'));
        $this->post(route('schedule-d.store'), $this->payload())->assertRedirect(route('login'));
        $this->post(route('schedule-d.import'), ['file' => $this->sample('schedule-d-valid.csv')])->assertRedirect(route('login'));
    }

    public function test_manager_creates_reads_updates_searches_and_archives(): void
    {
        $user = $this->manager();
        $record = $this->createRecord($user, ['customer_id' => 999, 'created_by' => 999]);
        $this->assertDatabaseHas('schedule_ds', [
            'id' => $record->id, 'customer_id' => $user->customer_id,
            'created_by' => $user->id, 'recipient_tin' => '0012345678',
            'gross_minor' => 100025, 'withheld_minor' => 10025,
        ]);
        $this->get(route('schedule-d.show', $record))->assertOk()->assertSee('900.00');
        $this->get(route('schedule-d.index', ['q' => 'TEST-D-001']))->assertOk()->assertSee('Synthetic Recipient');
        $this->get(route('schedule-d.create'))->assertOk()->assertSee('New dividend record');
        $this->get(route('schedule-d.edit', $record))->assertOk();
        $this->put(route('schedule-d.update', $record), $this->payload(['gross_amount' => '2000.00', 'withheld_amount' => '200.00']))
            ->assertRedirect(route('schedule-d.show', $record));
        $this->assertSame('1800.00', $record->fresh()->net_amount);
        $this->delete(route('schedule-d.destroy', $record))->assertRedirect(route('schedule-d.index'));
        $this->assertSoftDeleted('schedule_ds', ['id' => $record->id]);
        $this->get(route('schedule-d.show', $record))->assertNotFound();
        $this->post(route('schedule-d.store'), $this->payload())->assertSessionHasErrors('reference');
    }

    public function test_manual_validation_rejects_invalid_fields_and_amounts(): void
    {
        $this->actingAs($this->manager())->post(route('schedule-d.store'), $this->payload([
            'reference' => '', 'recipient_tin' => 'abc', 'payment_date' => '2026-02-30',
            'gross_amount' => '12.345', 'currency' => 'XXX',
        ]))->assertSessionHasErrors(['reference', 'recipient_tin', 'payment_date', 'gross_amount', 'currency']);
        $this->post(route('schedule-d.store'), $this->payload(['gross_amount' => '0', 'withheld_amount' => '0']))->assertSessionHasErrors('gross_amount');
        $this->post(route('schedule-d.store'), $this->payload(['gross_amount' => '100', 'withheld_amount' => '101']))->assertSessionHasErrors('withheld_amount');
        $this->assertDatabaseCount('schedule_ds', 0);
    }

    public function test_duplicate_reference_is_scoped_to_customer_and_case_normalized(): void
    {
        $user = $this->manager();
        $this->createRecord($user);
        $this->post(route('schedule-d.store'), $this->payload(['reference' => 'test-d-001']))->assertSessionHasErrors('reference');
        $other = $this->manager();
        $this->createRecord($other);
        $this->assertDatabaseCount('schedule_ds', 2);
    }

    public function test_customer_cannot_see_edit_update_or_archive_another_customers_record(): void
    {
        $record = $this->createRecord($this->manager(), ['recipient_name' => 'Other Synthetic Customer']);
        $this->actingAs($this->manager());
        $this->get(route('schedule-d.index'))->assertOk()->assertDontSee('Other Synthetic Customer');
        $this->get(route('schedule-d.show', $record))->assertNotFound();
        $this->get(route('schedule-d.edit', $record))->assertNotFound();
        $this->put(route('schedule-d.update', $record), $this->payload())->assertNotFound();
        $this->delete(route('schedule-d.destroy', $record))->assertNotFound();
        $this->assertNotSoftDeleted('schedule_ds', ['id' => $record->id]);
    }

    public function test_viewer_can_read_but_cannot_mutate_or_import(): void
    {
        $manager = $this->manager();
        $record = $this->createRecord($manager);
        $viewer = User::factory()->create(['customer_id' => $manager->customer_id]);
        $viewer->assignRole('schedule-d-viewer');
        $this->actingAs($viewer)->get(route('schedule-d.show', $record))->assertOk();
        $this->get(route('schedule-d.index'))->assertOk()->assertDontSee('New dividend record');
        $this->get(route('schedule-d.create'))->assertForbidden();
        $this->post(route('schedule-d.store'), $this->payload())->assertForbidden();
        $this->get(route('schedule-d.edit', $record))->assertForbidden();
        $this->put(route('schedule-d.update', $record), $this->payload())->assertForbidden();
        $this->delete(route('schedule-d.destroy', $record))->assertForbidden();
        $this->post(route('schedule-d.import'), ['file' => $this->sample('schedule-d-valid.csv')])->assertForbidden();
    }

    public function test_inactive_unverified_pending_and_unprivileged_users_are_blocked(): void
    {
        $manager = $this->manager();
        $manager->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($manager)->get(route('schedule-d.index'))->assertForbidden();
        $manager->forceFill(['email_verified_at' => now(), 'status' => 'inactive'])->save();
        $this->actingAs($manager->fresh())->get(route('schedule-d.index'))->assertForbidden();
        $pending = $this->manager();
        $pending->customer()->update(['status' => 'pending']);
        $this->actingAs($pending->fresh())->get(route('schedule-d.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('schedule-d.index'))->assertForbidden();
    }

    public function test_valid_csv_import_persists_all_rows_and_deletes_temporary_upload(): void
    {
        $manager = $this->manager();
        $this->actingAs($manager)->post(route('schedule-d.import'), ['file' => $this->sample('schedule-d-valid.csv')])
            ->assertRedirect(route('schedule-d.index'))->assertSessionHas('success', '4 dividend record(s) imported.');
        $this->assertDatabaseCount('schedule_ds', 4);
        $this->assertDatabaseHas('schedule_ds', ['customer_id' => $manager->customer_id, 'recipient_tin' => '0012345678', 'gross_minor' => 125000]);
        $this->assertSame([], Storage::disk('schedule-d-imports')->allFiles());
    }

    public function test_valid_xlsx_import_preserves_identifier_text(): void
    {
        $manager = $this->manager();
        $this->actingAs($manager)->post(route('schedule-d.import'), ['file' => $this->sample('schedule-d-valid.xlsx')])
            ->assertRedirect(route('schedule-d.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('schedule_ds', 4);
        $this->assertDatabaseHas('schedule_ds', ['recipient_tin' => '0012345678']);
        $this->assertSame([], Storage::disk('schedule-d-imports')->allFiles());
    }

    public function test_invalid_csv_rolls_back_entire_import_and_reports_row(): void
    {
        $file = $this->csv($this->header()."OK-1,0012345678,Synthetic A,2026-03-15,100.00,10.00,ETB\nBAD-1,0012345678,Synthetic B,2026-03-15,10.00,20.00,ETB\n");
        $this->actingAs($this->manager())->post(route('schedule-d.import'), ['file' => $file])->assertSessionHasErrors('file');
        $this->assertStringContainsString('Row 3', session('errors')->first('file'));
        $this->assertDatabaseCount('schedule_ds', 0);
        $this->assertSame([], Storage::disk('schedule-d-imports')->allFiles());
    }

    public function test_invalid_xlsx_is_rejected(): void
    {
        $this->actingAs($this->manager())->post(route('schedule-d.import'), ['file' => $this->sample('schedule-d-invalid.xlsx')])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('schedule_ds', 0);
        $this->assertSame([], Storage::disk('schedule-d-imports')->allFiles());
    }

    public function test_invalid_header_and_duplicate_headers_are_rejected(): void
    {
        $this->actingAs($this->manager())->post(route('schedule-d.import'), ['file' => $this->csv("reference,recipient_tin,recipient_name,payment_date,gross_amount,gross_amount,currency\nX,0012345678,Synthetic,2026-03-15,100,10,ETB\n")])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('schedule_ds', 0);
    }

    public function test_duplicate_rows_and_existing_reference_reject_import(): void
    {
        $manager = $this->manager();
        $this->createRecord($manager);
        $this->post(route('schedule-d.import'), ['file' => $this->csv($this->header()."NEW,0012345678,Synthetic A,2026-03-15,100,10,ETB\nNEW,0012345678,Synthetic B,2026-03-15,100,10,ETB\n")])->assertSessionHasErrors('file');
        $this->post(route('schedule-d.import'), ['file' => $this->csv($this->header()."NEW,0012345678,Synthetic A,2026-03-15,100,10,ETB\nTEST-D-001,0012345678,Synthetic B,2026-03-15,100,10,ETB\n")])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('schedule_ds', 1);
    }

    public function test_file_validation_and_empty_and_formula_like_rows(): void
    {
        $this->actingAs($this->manager())->post(route('schedule-d.import'), [])->assertSessionHasErrors('file');
        $this->post(route('schedule-d.import'), ['file' => UploadedFile::fake()->create('malware.exe', 1)])->assertSessionHasErrors('file');
        $this->post(route('schedule-d.import'), ['file' => UploadedFile::fake()->create('large.csv', 10241, 'text/csv')])->assertSessionHasErrors('file');
        $this->post(route('schedule-d.import'), ['file' => $this->csv($this->header())])->assertSessionHasErrors('file');
        $this->post(route('schedule-d.import'), ['file' => $this->csv($this->header()."FORMULA,0012345678,=1+1,2026-03-15,100,10,ETB\n")])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('schedule_ds', 0);
    }

    public function test_headers_can_be_reordered_and_csv_template_is_downloadable(): void
    {
        $this->actingAs($this->manager())->get(route('schedule-d.template'))->assertOk()->assertDownload('schedule-d-template.csv');
        $file = $this->csv("currency,reference,recipient_tin,recipient_name,payment_date,gross_amount,withheld_amount\nUSD,NEW,0012345678,Synthetic,2026-03-15,100.00,10\n");
        $this->post(route('schedule-d.import'), ['file' => $file])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schedule_ds', ['reference' => 'NEW', 'currency' => 'USD', 'gross_minor' => 10000]);
    }
    public function test_formula_and_multi_sheet_workbooks_are_rejected(): void
    {
        $this->actingAs($this->manager())->post(route('schedule-d.import'), ['file' => $this->sample('schedule-d-formula.xlsx')])->assertSessionHasErrors('file');
        $this->post(route('schedule-d.import'), ['file' => $this->sample('schedule-d-multiple-sheets.xlsx')])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('schedule_ds', 0);
        $this->assertSame([], Storage::disk('schedule-d-imports')->allFiles());
    }

    public function test_row_limit_is_enforced_before_persistence(): void
    {
        $contents = $this->header();
        for ($i = 1; $i <= 5001; $i++) {
            $contents .= "LIMIT-{$i},0012345678,Synthetic,2026-03-15,100.00,10.00,ETB\n";
        }
        $this->actingAs($this->manager())->post(route('schedule-d.import'), ['file' => $this->csv($contents)])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('schedule_ds', 0);
    }

    public function test_module_response_is_not_cacheable(): void
    {
        $response = $this->actingAs($this->manager())->get(route('schedule-d.index'))->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Frame-Options', 'DENY');
    }
}
