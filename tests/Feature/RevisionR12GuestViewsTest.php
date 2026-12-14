<?php

namespace Tests\Feature;

use App\Exceptions\MissingDatabaseDriverException;
use App\Games\GameCatalog;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class RevisionR12GuestViewsTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Shows the catalog count and points every public entry point at sign-in.
    public function test_landing_advertises_the_catalog_without_offering_registration(): void
    {
        $page = $this->get(route('home'))->assertOk()
            ->assertSeeText('Log In')->assertDontSeeText('Sign Up')
            ->assertSeeText(count(GameCatalog::all()).' playable games');
        $xpath = $this->xpath($page->getContent());
        $loginUrl = route('login');

        foreach (['Log In', 'Get Started', 'Play Now', 'Explore Child Mode'] as $label) {
            $this->assertGreaterThan(0, $xpath->query("//a[@href='$loginUrl' and normalize-space(.)='$label']")->length);
        }

        foreach (['cdw' => 'CDW Sign In', 'super_admin' => 'Super Admin Sign In', 'parent' => 'Parent Sign In'] as $role => $label) {
            $url = route('login', ['role' => $role]);
            $this->assertSame(1, $xpath->query("//a[@href='$url' and normalize-space(.)='$label']")->length);
        }
    }

    // Preserves the sign-in fields and renders three visual portal choices outside the form.
    public function test_login_keeps_its_form_and_displays_three_portal_choices(): void
    {
        $page = $this->get(route('login'))->assertOk()
            ->assertSeeText('Sign in to KidLink')
            ->assertSeeText('Contact your daycare administrator')
            ->assertDontSeeText('Forgot password')
            ->assertDontSeeText('Direct Portal Access')
            ->assertDontSeeText('Child Mode')
            ->assertDontSeeText('(SY ');
        $xpath = $this->xpath($page->getContent());
        $loginUrl = route('login');

        $this->assertSame(3, $xpath->query('//button[@type="button" and @aria-pressed and not(ancestor::form)]')->length);
        $this->assertSame('super_admin', $xpath->evaluate('string(//button[@aria-pressed="true" and not(ancestor::form)]/@value)'));

        foreach (['Super Admin', 'Child Development Worker (CDW)', 'Parent'] as $label) {
            $this->assertSame(1, $xpath->query("//button[@aria-pressed and @aria-label='$label']")->length);
        }

        foreach (['email' => 'email', 'password' => 'password', 'remember' => 'checkbox'] as $name => $type) {
            $this->assertSame(1, $xpath->query("//form[@action='$loginUrl']//input[@name='$name' and @type='$type']")->length);
        }

        $this->assertSame(0, $xpath->query("//form[@action='$loginUrl']//*[@name='role']")->length);
        $this->assertSame(1, $xpath->query("//form[@action='$loginUrl']//button[@aria-label='Show password']")->length);
    }

    // Preselects the CDW option and renders the active year in the initial subtitle.
    public function test_login_preselects_cdw_from_the_query(): void
    {
        $year = $this->createActiveSchoolYear();
        $page = $this->get(route('login', ['role' => 'cdw']))->assertOk();
        $xpath = $this->xpath($page->getContent());

        $this->assertSame('cdw', $xpath->evaluate('string(//button[@aria-pressed="true"]/@value)'));
        $this->assertSame('Sign in to the CDW Portal', $xpath->evaluate('normalize-space(//p[@aria-live="polite"]/span[@x-show and not(@x-cloak)])'));
        $this->assertSame("(SY {$year->label})", $xpath->evaluate('normalize-space(//p[@aria-live="polite"]/span[@class="font-mono"])'));
        $this->assertSame('Sign in as CDW', $xpath->evaluate('normalize-space(//button[@type="submit"]/span[@x-show and not(@x-cloak)])'));
    }

    // Falls back to the default portal when the query has no matching choice.
    public function test_login_handles_unknown_and_array_role_queries(): void
    {
        foreach (['student', ['cdw']] as $role) {
            $page = $this->get(route('login', ['role' => $role]))->assertOk();
            $xpath = $this->xpath($page->getContent());
            $this->assertSame('super_admin', $xpath->evaluate('string(//button[@aria-pressed="true"]/@value)'));
        }
    }

    // Authenticates each account and redirects to its real role even with another portal selected.
    #[DataProvider('accountPortals')]
    public function test_login_redirects_by_the_account_role(string $role, string $dashboard, string $selected): void
    {
        $account = $this->account($role);

        $this->from(route('login', ['role' => $selected]))->post(route('login'), [
            'email' => $account->email,
            'password' => 'kidlink-test-password',
            'remember' => '1',
        ])->assertRedirectToRoute($dashboard);

        $this->assertAuthenticatedAs($account);
    }

    // Maps each portal account to its home and a different visual choice.
    public static function accountPortals(): array
    {
        return [
            'Super Admin' => ['super_admin', 'admin.dashboard', 'parent'],
            'CDW' => ['teacher', 'teacher.dashboard', 'super_admin'],
            'Parent' => ['parent', 'parent.dashboard', 'cdw'],
        ];
    }

    // Keeps server-side validation errors linked to the affected fields.
    public function test_sign_in_validation_errors_are_associated_with_the_fields(): void
    {
        $login = route('login', ['role' => 'parent']);
        $this->from($login)->post(route('login'), ['email' => 'invalid'])
            ->assertRedirect($login)->assertSessionHasErrors(['email', 'password']);
        $page = $this->get($login)->assertOk();
        $xpath = $this->xpath($page->getContent());

        foreach (['email', 'password'] as $field) {
            $this->assertSame(1, $xpath->query("//input[@id='$field' and @aria-invalid='true' and @aria-describedby='$field-error']")->length);
            $this->assertNotSame('', trim($xpath->evaluate("string(//p[@id='$field-error'])")));
        }
    }

    // Renders the existing throttle message in the email field's error text.
    public function test_sign_in_throttle_message_is_visible_in_the_form(): void
    {
        config(['kidlink.auth.login_max_attempts' => 1]);
        $this->freezeTime();
        $account = $this->account('teacher');
        $login = route('login');
        $credentials = ['email' => $account->email, 'password' => 'incorrect'];

        $this->from($login)->post($login, $credentials)->assertSessionHasErrors('email');
        $this->from($login)->post($login, $credentials)->assertRedirect($login);
        $xpath = $this->xpath($this->get($login)->assertOk()->getContent());

        $this->assertStringContainsString('Too many sign-in attempts.', $xpath->evaluate('string(//p[@id="email-error"])'));
    }

    // Renders all existing error templates with the standalone token-based card.
    public function test_error_templates_render_without_tailwind_or_alpine(): void
    {
        $views = array_fill_keys(['403', '404', '405', '413', '419', '429', '500', '503', 'concurrent-access'], []);
        $views['missing-database-driver'] = [
            'exception' => new MissingDatabaseDriverException('pgsql', 'pgsql'),
            'availableDrivers' => ['sqlite'],
            'suggested' => null,
        ];
        $views['session-expired'] = [
            'lifetimeMinutes' => config('session.lifetime'),
            'attempted' => route('home'),
            'loginUrl' => route('login'),
        ];

        foreach ($views as $view => $data) {
            $this->view('errors.'.$view, $data)
                ->assertSee('<main class="kl-error-card">', false)
                ->assertSee('<span class="kl-error-tag">', false)
                ->assertSee('background: rgb(var(--kl-background))', false)
                ->assertSee('assets/images/mascot/kido/', false)
                ->assertDontSee('tailwind.css', false)
                ->assertDontSee('alpine.min.js', false);
        }
    }

    // Queries rendered markup without depending on attribute order or formatting.
    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }
}
