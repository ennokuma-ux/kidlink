<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UiComponentsTest extends TestCase
{
    // Lists the rendered markers for each shared component and its variants.
    public static function examples(): iterable
    {
        yield 'primary button' => ['<x-ui.button>Save</x-ui.button>', 'bg-kl-primary'];
        yield 'secondary button' => ['<x-ui.button variant="secondary">Cancel</x-ui.button>', 'border-kl-border'];
        yield 'danger button' => ['<x-ui.button variant="danger">Archive</x-ui.button>', 'bg-kl-danger-container text-kl-on-danger-container'];
        yield 'success button' => ['<x-ui.button variant="success">Approve</x-ui.button>', 'bg-kl-success-container text-kl-on-success-container'];
        yield 'warning button' => ['<x-ui.button variant="warning">Review</x-ui.button>', 'bg-kl-warning-container text-kl-on-warning-container'];
        yield 'neutral button' => ['<x-ui.button variant="neutral">Review</x-ui.button>', 'bg-kl-surface-muted text-kl-ink'];
        yield 'ghost link' => ['<x-ui.button variant="ghost" href="/board">Board</x-ui.button>', 'href="/board"'];
        yield 'small button' => ['<x-ui.button size="sm">Save</x-ui.button>', 'px-3 py-1.5 text-sm'];
        yield 'medium button' => ['<x-ui.button size="md">Save</x-ui.button>', 'px-4 py-2 text-sm'];
        yield 'large button' => ['<x-ui.button size="lg">Play</x-ui.button>', 'px-5 py-2.5 text-base'];
        yield 'loading button' => ['<x-ui.button loading>Save</x-ui.button>', 'aria-busy="true"'];
        yield 'disabled button' => ['<x-ui.button disabled>Save</x-ui.button>', ' disabled'];
        yield 'disabled link' => ['<x-ui.button href="/board" disabled>Board</x-ui.button>', 'role="link" aria-disabled="true"'];
        yield 'card' => ['<x-ui.card class="example">Profile</x-ui.card>', 'rounded-3xl border border-kl-border-soft'];
        yield 'card actions' => ['<x-ui.card title="Profile"><x-slot:actions>Edit</x-slot:actions></x-ui.card>', '>Edit</div>'];
        yield 'page title' => ['<x-ui.page-header title="Profile" />', '>Profile</h2>'];
        yield 'page subtitle' => ['<x-ui.page-header title="Profile" subtitle="Manage contact details" />', '>Manage contact details</p>'];
        yield 'page actions' => ['<x-ui.page-header title="Profile"><x-slot:actions>Contact</x-slot:actions></x-ui.page-header>', '>Contact</div>'];
        yield 'input field' => ['<x-ui.field name="contact" label="Contact" type="tel" required />', 'id="field-contact"'];
        yield 'select field' => ['<x-ui.field as="select" name="choice" label="Choice"><option>One</option></x-ui.field>', '<select'];
        yield 'textarea field' => ['<x-ui.field as="textarea" name="notes" label="Notes">Draft</x-ui.field>', '>Draft</textarea>'];
        yield 'table' => ['<x-ui.table :columns="[\'Name\']" caption="Children" />', 'scope="col"'];
        yield 'table header tint' => ['<x-ui.table :columns="[\'Name\']" caption="Children" />', 'bg-kl-table-head'];
        yield 'table mono columns' => ['<x-ui.table :columns="[\'Code\']" :mono-columns="[\'Code\']" caption="Children"><tr><x-ui.table-cell label="Code">A1</x-ui.table-cell></tr></x-ui.table>', 'class="min-w-0 font-mono">A1'];
        yield 'table cell' => ['<x-ui.table-cell label="Name">Lee</x-ui.table-cell>', 'aria-hidden="true">Name</span>'];
        yield 'empty table' => ['<x-ui.table :columns="[\'Name\']" caption="Children" is-empty><x-slot:empty>No children</x-slot:empty></x-ui.table>', 'No children'];
        yield 'empty icon' => ['<x-ui.empty-state message="No games" icon="game-controller" />', 'ico-game-controller'];
        yield 'empty mascot' => ['<x-ui.empty-state message="No games" mascot />', 'kidlink-mascot__img'];
        yield 'empty action' => ['<x-ui.empty-state message="No games"><x-slot:action>Browse games</x-slot:action></x-ui.empty-state>', 'Browse games'];
        yield 'neutral badge' => ['<x-ui.badge>Archived</x-ui.badge>', 'bg-kl-surface-muted'];
        yield 'success badge' => ['<x-ui.badge variant="success">Approved</x-ui.badge>', 'text-kl-on-success-container'];
        yield 'info badge' => ['<x-ui.badge variant="info">Active</x-ui.badge>', 'text-kl-on-info-container'];
        yield 'warning badge' => ['<x-ui.badge variant="warning">Pending</x-ui.badge>', 'text-kl-on-warning-container'];
        yield 'danger badge' => ['<x-ui.badge variant="danger">Rejected</x-ui.badge>', 'text-kl-on-danger-container'];
        yield 'violet badge' => ['<x-ui.badge variant="violet">ECCD</x-ui.badge>', 'text-kl-on-violet-container'];
        yield 'success alert' => ['<x-ui.alert variant="success">Saved</x-ui.alert>', 'ico-checkmark-circle'];
        yield 'info alert' => ['<x-ui.alert variant="info">News</x-ui.alert>', 'ico-lightbulb'];
        yield 'warning alert' => ['<x-ui.alert variant="warning">Review</x-ui.alert>', 'ico-flag'];
        yield 'danger alert' => ['<x-ui.alert variant="danger">Failed</x-ui.alert>', 'role="alert"'];
        yield 'dismissible alert' => ['<x-ui.alert dismissible>Saved</x-ui.alert>', 'aria-label="Dismiss message"'];
        yield 'confirm' => ['<x-ui.confirm title="Archive?" consequence="Moves the record to the archive." verb="Archive record" />', '<dialog'];
        yield 'typed confirm' => ['<x-ui.confirm title="Archive?" consequence="Moves the record to the archive." verb="Archive record" typed-verb="ARCHIVE" />', 'data-verb="ARCHIVE"'];
        yield 'stat' => ['<x-ui.stat label="Pending" :value="5" detail="Needs review" />', '>5</p>'];
        yield 'stat suffix' => ['<x-ui.stat title="Enrolled" :value="5" suffix="/ 12" />', 'font-mono text-sm text-kl-ink-muted">/ 12'];
        yield 'active chip' => ['<x-ui.chips label="Status" :items="[[\'href\' => \'?status=pending\', \'label\' => \'Pending\', \'active\' => true, \'count\' => 0]]" />', 'aria-current="page"'];
        yield 'progress' => ['<x-ui.progress label="Progress" :value="6" :max="10" color="purple" />', 'value="6" max="10" aria-label="Progress"'];
        yield 'tile' => ['<x-ui.tile title="Setup" variant="success" body="Complete" />', 'border-kl-brand-green bg-kl-success-container'];
        yield 'rainbow' => ['<x-ui.rainbow />', 'bg-kl-brand-purple'];
        yield 'initials avatar' => ['<x-ui.avatar initials="KL" />', '>KL</span>'];
        yield 'notification bell icon' => ['<x-notifications.bell-icon class="size-5" />', 'ico ico-notifications size-5" aria-hidden="true"'];
        yield 'header' => ['<x-ui.app-header>Page title</x-ui.app-header>', 'data-app-header'];
        yield 'header subtitle slot' => ['<x-ui.app-header><x-slot:subtitle>Center overview</x-slot:subtitle> Page title</x-ui.app-header>', '>Center overview</p>'];
        yield 'header status slot' => ['<x-ui.app-header><x-slot:status>Current school year</x-slot:status> Page title</x-ui.app-header>', 'Current school year'];
    }

    #[DataProvider('examples')]
    // Renders the shared component with the same Blade compiler as its callers.
    public function test_component_renders(string $template, string $expected): void
    {
        $this->assertStringContainsString($expected, Blade::render($template, deleteCachedView: true));
    }

    // Ensures a control's accessible name and descriptions point to real elements.
    public function test_field_connects_its_label_help_tooltip_and_error(): void
    {
        View::share('errors', (new ViewErrorBag)->put('default', new MessageBag(['contact' => ['Enter a phone number.']])));
        $html = Blade::render(
            '<x-ui.field name="contact" label="Contact" help="Use a local number." tooltip="Include the area code." required />',
            deleteCachedView: true,
        );

        $this->assertStringContainsString('for="field-contact"', $html);
        $this->assertStringContainsString('id="field-contact"', $html);
        $this->assertStringContainsString('required="required"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="field-contact-help field-contact-tip field-contact-error"', $html);
        $this->assertStringContainsString('Enter a phone number.', $html);
    }

    // Checks both theme selectors and the RGB values emitted for Tailwind.
    public function test_theme_tokens_emit_adult_and_child_variables(): void
    {
        $html = Blade::render('<x-theme-tokens />', deleteCachedView: true);

        $this->assertStringContainsString(':root {', $html);
        $this->assertStringContainsString('.theme-child {', $html);
        $this->assertSame(2, substr_count($html, '--kl-primary: 0 99 153;'));
        $this->assertStringContainsString('--kl-background: 247 250 255;', $html);
        $this->assertStringContainsString('--kl-border-soft: 212 217 224;', $html);
        $this->assertStringContainsString('--kl-table-head: 239 245 255;', $html);
        foreach (['info', 'success', 'warning', 'danger', 'violet'] as $variant) {
            $this->assertStringContainsString('--kl-'.$variant.'-container:', $html);
            $this->assertStringContainsString('--kl-on-'.$variant.'-container:', $html);
        }
        foreach (['red', 'yellow', 'green', 'blue', 'purple'] as $color) {
            $this->assertStringContainsString('--kl-brand-'.$color.':', $html);
        }
        $this->assertStringContainsString('--kl-topic-letters:', $html);
    }

    // Renders the local component gallery so a removed component cannot break it unnoticed.
    public function test_component_gallery_renders(): void
    {
        $this->get('/ui-kit')->assertOk()->assertSee(__('design.kit.announcements'));
    }
}
