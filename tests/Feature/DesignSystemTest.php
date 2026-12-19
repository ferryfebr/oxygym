<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_design_tokens_file_contains_reference_tokens(): void
    {
        $tokens = file_get_contents(resource_path('css/tokens.css'));

        $this->assertStringContainsString('--bg-base: #0A0A0B;', $tokens);
        $this->assertStringContainsString('--silver-gradient', $tokens);
        $this->assertStringContainsString('--danger: #E5675F;', $tokens);
    }

    public function test_brand_logo_files_are_present(): void
    {
        foreach (['logo-full.svg', 'logo-mark.svg', 'logo-wordmark.svg', 'logo-full.png', 'logo-mark.png'] as $file) {
            $this->assertFileExists(public_path('brand/'.$file));
        }
    }

    public function test_rupiah_input_component_formats_value_and_keeps_raw_hidden_value(): void
    {
        $html = Blade::render('<x-input-rupiah name="price" label="Harga" :value="100000" required />');

        $this->assertStringContainsString('value="100.000"', $html);
        $this->assertStringContainsString('data-rupiah-input', $html);
        $this->assertStringContainsString('type="hidden" name="price" value="100000"', $html);
    }

    public function test_pos_sidebar_is_second_after_dashboard(): void
    {
        $this->withoutVite();
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $html = $this->actingAs($owner)->get('/manage/dashboard')->assertOk()->getContent();

        $dashboard = strpos($html, '<span class="nav-label">Dasbor</span>');
        $pos = strpos($html, '<span class="nav-label">POS</span>');
        $transaction = strpos($html, '<span class="nav-label">Transaksi</span>');
        $pt = strpos($html, '<span class="nav-label">PT</span>');

        $this->assertNotFalse($dashboard);
        $this->assertNotFalse($pos);
        $this->assertNotFalse($transaction);
        $this->assertNotFalse($pt);
        $this->assertLessThan($pos, $dashboard);
        $this->assertLessThan($transaction, $pos);
        $this->assertLessThan($pt, $transaction);
    }

    public function test_button_component_renders_variants(): void
    {
        $html = Blade::render('<x-button variant="primary">Simpan</x-button>');

        $this->assertStringContainsString('btn btn--primary', $html);
        $this->assertStringContainsString('Simpan', $html);
    }

    public function test_input_component_renders_label_and_error(): void
    {
        $html = Blade::render('<x-input name="email" label="Email" error="Email tidak valid." />');

        $this->assertStringContainsString('field__label', $html);
        $this->assertStringContainsString('is-invalid', $html);
        $this->assertStringContainsString('Email tidak valid.', $html);
    }

    public function test_card_component_renders_title(): void
    {
        $html = Blade::render('<x-card title="Ringkasan">Isi</x-card>');

        $this->assertStringContainsString('class="card"', $html);
        $this->assertStringContainsString('Ringkasan', $html);
    }

    public function test_table_component_renders_headers_and_rows(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-table :headers="['Nama', ['label' => 'Sisa Kuota', 'numeric' => true]]">
                <tr><td data-label="Nama">Budi</td><td data-label="Sisa Kuota" class="is-numeric">3</td></tr>
            </x-table>
            BLADE);

        $this->assertStringContainsString('table-wrap', $html);
        $this->assertStringContainsString('Sisa Kuota', $html);
        $this->assertStringContainsString('Budi', $html);
    }

    public function test_badge_component_maps_status(): void
    {
        $html = Blade::render('<x-badge status="expiring" />');

        $this->assertStringContainsString('badge--warning', $html);
        $this->assertStringContainsString('HAMPIR HABIS', $html);
    }

    public function test_modal_component_uses_alpine_store(): void
    {
        $html = Blade::render('<x-modal name="void" title="Void transaksi">Isi</x-modal>');

        $this->assertStringContainsString('$store.modals.isOpen', $html);
        $this->assertStringContainsString('modal-backdrop', $html);
        $this->assertStringContainsString('Void transaksi', $html);
    }

    public function test_toast_component_uses_alpine_store(): void
    {
        $html = Blade::render('<x-toast />');

        $this->assertStringContainsString('toast-stack', $html);
        $this->assertStringContainsString('$store.toasts.items', $html);
    }

    public function test_app_layout_renders_shell_and_sidebar(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());

        $view = $this->view('layouts.app');

        $view->assertSee('app-shell', false);
        $view->assertSee('app-sidebar', false);
        $view->assertSee('class="content"', false);
        $view->assertSee('sidebar__nav', false);
    }

    public function test_management_shell_has_mobile_hamburger_drawer(): void
    {
        $this->withoutVite();
        $owner = User::factory()->owner()->create(['must_change_password' => false]);

        $html = $this->actingAs($owner)->get('/manage/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('mobile-menu-toggle', $html);
        $this->assertStringContainsString('sidebar-backdrop', $html);
        $this->assertStringContainsString('sidebar--open', $html);
        $this->assertStringContainsString('mobileOpen = true', $html);
        $this->assertStringContainsString('mobileOpen = false', $html);
        $this->assertStringNotContainsString('sidebar-toggle', $html);
        $this->assertStringNotContainsString('collapsed', $html);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.icon-btn.mobile-menu-toggle', $css);
        $this->assertStringContainsString('.app-shell:not(.app-shell--portal) .sidebar--open', $css);
        $this->assertStringContainsString('width: 320px', $css);
        $this->assertStringContainsString('transform: translateX(-100%)', $css);
    }

    public function test_password_fields_do_not_request_browser_generated_passwords(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $this->assertStringNotContainsString(
                'autocomplete="new-password"',
                $file->getContents(),
                "{$file->getRelativePathname()} masih meminta browser membuat password otomatis.",
            );
        }
    }
}
