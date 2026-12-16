<?php

use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

it('shows public report details without exposing the reporter identity', function (): void {
    $reporter = User::factory()->create([
        'name' => 'Nama Pribadi Pelapor',
        'email' => 'private@example.test',
    ]);

    $report = Report::factory()->create([
        'user_id' => $reporter->id,
        'category_id' => Category::query()->where('name', 'Infrastruktur Jalan')->value('id'),
        'title' => 'Railing jalan rusak',
    ]);

    $this->get(route('reports.show', ['report' => $report->report_number]))
        ->assertOk()
        ->assertSee('Railing jalan rusak')
        ->assertSee('Warga kota')
        ->assertDontSee('Nama Pribadi Pelapor')
        ->assertDontSee('private@example.test');
});

it('renders citizen and admin screens with live database data', function (): void {
    $this->get(route('reports.index'))->assertOk()->assertSee('Suara warga');

    $citizen = User::factory()->create();
    $this->actingAs($citizen)
        ->get(route('reports.create'))
        ->assertOk()
        ->assertSee('Apa yang perlu');
    $this->get(route('reports.mine'))->assertOk()->assertSee('Laporan saya');

    $admin = User::factory()->create(['role' => 'admin']);
    $report = Report::factory()->create();
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Ringkasan layanan')
        ->assertSee('Analisis AI belum dikonfigurasi');
    $this->get(route('admin.reports.show', $report))
        ->assertOk()
        ->assertSee('Verifikasi', false);
});

it('requires a citizen account to create a report', function (): void {
    $this->post(route('reports.store'), [])
        ->assertRedirect(route('login'));
});

it('stores citizen reports with a tracking number and explicit AI fallback', function (): void {
    $citizen = User::factory()->create();
    $category = Category::query()->where('name', 'Drainase dan Banjir')->firstOrFail();

    $response = $this->actingAs($citizen)->post(route('reports.store'), [
        'title' => 'Saluran air tersumbat',
        'description' => 'Air menggenang karena saluran di depan rumah tersumbat cukup lama.',
        'address' => 'Jalan Kenanga, dekat taman',
        'latitude' => '-6.2000000',
        'longitude' => '106.8166660',
        'category_id' => $category->id,
    ]);

    $report = Report::query()->where('user_id', $citizen->id)->firstOrFail();

    $response->assertRedirect(route('reports.show', ['report' => $report->report_number]));
    expect($report->report_number)->toStartWith('LAP-');
    expect($report->status)->toBe('pending');
    expect($report->ai_analysis_status)->toBe('not_configured');
    expect($report->ai_analysis_message)->toContain('belum terhubung');

    $this->assertDatabaseHas('report_status_histories', [
        'report_id' => $report->id,
        'from_status' => null,
        'to_status' => 'pending',
    ]);
});

it('stores and displays a citizen uploaded report photo', function (): void {
    Storage::fake('public');
    $citizen = User::factory()->create();
    $category = Category::query()->where('name', 'Infrastruktur Jalan')->firstOrFail();
    $photo = UploadedFile::fake()->image('road-damage.png');

    $response = $this->actingAs($citizen)->post(route('reports.store'), [
        'title' => 'Jalan rusak di Jalan Merdeka',
        'description' => 'Lubang besar di jalan membahayakan pengendara yang melintas.',
        'address' => 'Jalan Merdeka',
        'latitude' => '-3.728738',
        'longitude' => '128.298930',
        'category_id' => $category->id,
        'photo' => $photo,
    ]);

    $report = Report::query()->where('user_id', $citizen->id)->firstOrFail();
    $mediaUrl = route('media.show', ['path' => $report->photo_path]);

    $response->assertRedirect(route('reports.show', ['report' => $report->report_number]));
    expect($report->photo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($report->photo_path);

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertSee($mediaUrl, false);
    $this->get($mediaUrl)->assertOk();
});

it('does not store a report photo when coordinates are outside valid ranges', function (): void {
    Storage::fake('public');
    $citizen = User::factory()->create();
    $category = Category::query()->where('name', 'Infrastruktur Jalan')->firstOrFail();

    $this->actingAs($citizen)
        ->from(route('reports.create'))
        ->post(route('reports.store'), [
            'title' => 'Jalan rusak di Jalan Merdeka',
            'description' => 'Lubang besar di jalan membahayakan pengendara yang melintas.',
            'address' => 'Jalan Merdeka',
            'latitude' => '-3.728738',
            'longitude' => '198.298930',
            'category_id' => $category->id,
            'photo' => UploadedFile::fake()->image('road-damage.png'),
        ])
        ->assertSessionHasErrors(['longitude']);

    $this->assertDatabaseMissing('reports', ['title' => 'Jalan rusak di Jalan Merdeka']);
    Storage::disk('public')->assertEmpty();
});

it('does not allow citizens to access admin reports', function (): void {
    $citizen = User::factory()->create();
    $report = Report::factory()->create();

    $this->actingAs($citizen)
        ->get(route('admin.reports.show', $report))
        ->assertForbidden();
});

it('serves uploaded public report media without requiring a filesystem symlink', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('reports/sample-report.png', 'image-content');

    $this->get(route('media.show', ['path' => 'reports/sample-report.png']))
        ->assertOk();
});

it('records admin status changes in public history and audit logs', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $report = Report::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.reports.update', $report), [
            'category_id' => $report->category_id,
            'status' => 'dispatched',
            'urgency' => 'high',
            'urgency_reason' => 'Lokasi ramai dan berisiko bagi pejalan kaki.',
            'assigned_agency' => 'Dinas Pekerjaan Umum',
            'verified' => '1',
            'notes' => 'Laporan diverifikasi dan diteruskan ke instansi terkait.',
        ])
        ->assertRedirect(route('admin.reports.show', ['report' => $report->id]));

    $this->assertDatabaseHas('report_status_histories', [
        'report_id' => $report->id,
        'from_status' => 'pending',
        'to_status' => 'dispatched',
        'agency' => 'Dinas Pekerjaan Umum',
    ]);
    $this->assertDatabaseHas('admin_audit_logs', [
        'user_id' => $admin->id,
        'report_id' => $report->id,
        'action' => 'report.updated',
    ]);
});

it('requires admin verification before a report can be dispatched', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $report = Report::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.reports.show', $report))
        ->put(route('admin.reports.update', $report), [
            'category_id' => $report->category_id,
            'status' => 'dispatched',
            'assigned_agency' => 'Dinas Pekerjaan Umum',
            'notes' => 'Diteruskan untuk penanganan.',
        ])
        ->assertSessionHasErrors('verified');
});

it('requires a follow-up note when a status changes', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $report = Report::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.reports.show', $report))
        ->put(route('admin.reports.update', $report), [
            'category_id' => $report->category_id,
            'status' => 'dispatched',
            'assigned_agency' => 'Dinas Pekerjaan Umum',
            'verified' => '1',
        ])
        ->assertSessionHasErrors('notes');
});

it('requires completion evidence or a public resolution note', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $report = Report::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.reports.show', $report))
        ->put(route('admin.reports.update', $report), [
            'category_id' => $report->category_id,
            'status' => 'completed',
            'assigned_agency' => 'Dinas Pekerjaan Umum',
            'verified' => '1',
        ])
        ->assertSessionHasErrors('notes');
});

it('registers new accounts as citizens', function (): void {
    $this->post(route('register.store'), [
        'name' => 'Warga Baru',
        'email' => 'warga@example.test',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertRedirect(route('reports.index'));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email' => 'warga@example.test',
        'role' => 'citizen',
    ]);
});
