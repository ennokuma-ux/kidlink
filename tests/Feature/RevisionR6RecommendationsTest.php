<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdScoring;
use App\Modules\Expert\Actions\RunExpertSystem;
use App\Modules\Expert\Enums\Category;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Expert\Services\RuleGuide;
use App\Modules\Expert\Services\RuleText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

final class RevisionR6RecommendationsTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use CreatesEccdFixtures;
    use RefreshDatabase;

    // Lists every active rule with its code, plain name, and meaning, and hides inactive rules.
    public function test_codes_panel_lists_every_active_rule_in_plain_words(): void
    {
        $this->startAttendanceDay();
        ExpertRule::where('code', 'GAME-01')->update(['active' => false]);
        $page = $this->get(route('teacher.recommendations.index'))->assertOk()->assertSee(__('expert.codes_title'));

        foreach (ExpertRule::where('active', true)->get() as $rule) {
            $page->assertSee('data-rule-code="'.$rule->code.'"', false)->assertSee(RuleText::localized($rule->name))
                ->assertSee(RuleGuide::meaning($rule->code, $rule->name));
        }
        $page->assertDontSee('data-rule-code="GAME-01"', false);
        $this->assertSame(11, count(__('expert.meanings')));
    }

    // Shows the plain rule name first and the five numbered steps in order.
    public function test_card_leads_with_the_plain_name_and_numbered_steps(): void
    {
        $row = $this->eccdRecommendation('Lia');

        $this->get(route('teacher.recommendations.index'))->assertOk()
            ->assertSeeInOrder([__('expert.meanings.ECCD-01'), 'ECCD-01'])
            ->assertSeeInOrder(array_values(__('expert.steps')))
            ->assertSee(RuleText::recommendation($row));
    }

    // Records a follow-up only after acceptance, writes the audit row, and limits it to the assigned CDW.
    public function test_follow_up_status_is_recorded_and_audited(): void
    {
        $row = $this->eccdRecommendation('Lia');
        $this->post(route('teacher.recommendations.follow-up', $row), ['follow_up_note' => 'Too early'])->assertSessionHasErrors('follow_up_note');
        $this->post(route('teacher.recommendations.accept', $row), ['review_note' => 'Plan made', 'share' => '0'])->assertSessionHasNoErrors();

        $this->actingAs($this->account('teacher'))->post(route('teacher.recommendations.follow-up', $row))->assertForbidden();
        $this->actingAs($this->account('super_admin'))->post(route('teacher.recommendations.follow-up', $row))->assertForbidden();
        $this->actingAs($this->worker)->post(route('teacher.recommendations.follow-up', $row), ['follow_up_note' => 'Met the family'])
            ->assertSessionHasNoErrors();

        $row->refresh();
        $this->assertSame(RecommendationStatus::FollowedUp, $row->status);
        $this->assertNotNull($row->followed_up_at);
        $this->assertSame($this->worker->id, $row->followed_up_by);
        $this->assertSame(1, AuditLog::where('action', 'expert.followed_up')->where('subject_id', (string) $row->id)->count());
        $this->get(route('teacher.recommendations.index', ['tab' => 'history']))->assertOk()->assertSee('Met the family');
        $this->post(route('teacher.recommendations.follow-up', $row))->assertSessionHasErrors('follow_up_note');
    }

    #[DataProvider('categories')]
    // Shows one chip per category with its code prefix and keeps only that category's recommendations.
    public function test_category_chip_filters_recommendations(string $category, string $prefix): void
    {
        $this->eccdRecommendation('Lia');

        $page = $this->get(route('teacher.recommendations.index', ['category' => $category]))->assertOk()
            ->assertSee('data-category-chip="'.$category.'"', false)->assertSee($prefix);
        $category === Category::Eccd->value ? $page->assertSee('Lia') : $page->assertDontSee('Lia');
    }

    // Lists every category with the code prefix its chip shows.
    public static function categories(): array
    {
        return ['ECCD' => ['eccd', 'ECCD'], 'LINK' => ['linked', 'LINK'], 'ATT' => ['attendance', 'ATT'],
            'EVAL' => ['evaluation', 'EVAL'], 'GAME' => ['game', 'GAME']];
    }

    // Opens the explainer by default and remembers when a user closes it.
    public function test_explainer_preference_is_remembered(): void
    {
        $this->startAttendanceDay();
        $open = '/<details id="recommendation-guide"[^>]*\sopen[\s>]/';
        $this->assertMatchesRegularExpression($open, $this->get(route('teacher.recommendations.index'))->getContent());

        $this->postJson(route('recommendations.guide'), ['open' => false])->assertNoContent()
            ->assertCookie(config('kidlink.expert.guide_cookie'), '0');
        $closed = $this->withCookie(config('kidlink.expert.guide_cookie'), '0')->get(route('teacher.recommendations.index'))->getContent();
        $this->assertDoesNotMatchRegularExpression($open, $closed);
        $this->postJson(route('recommendations.guide'), [])->assertJsonValidationErrors('open');
    }

    // Returns followed-up rows to accepted on rollback and restores the columns afterwards.
    public function test_follow_up_migration_rolls_back_safely(): void
    {
        $row = $this->eccdRecommendation('Lia');
        $row->update(['status' => RecommendationStatus::FollowedUp, 'followed_up_at' => now(), 'follow_up_note' => 'Done']);
        $migration = require database_path('migrations/2026_12_03_000015_add_recommendation_follow_up.php');
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA defer_foreign_keys = ON');
        }

        $migration->down();
        $this->assertFalse(Schema::hasColumn('expert_recommendations', 'followed_up_at'));
        $this->assertSame('accepted', DB::table('expert_recommendations')->where('id', $row->id)->value('status'));
        $migration->up();
        $this->assertTrue(Schema::hasColumn('expert_recommendations', 'followed_up_by'));
    }

    // Creates a child with a low domain score and returns the ECCD-01 recommendation the rules produce.
    private function eccdRecommendation(string $name): ExpertRecommendation
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild(attributes: ['first_name' => $name]);
        $this->lowDomainScore($child);
        app(RunExpertSystem::class)->execute(Trigger::Nightly);

        return ExpertRecommendation::where('student_id', $child->id)->where('rule_id', ExpertRule::where('code', 'ECCD-01')->value('id'))->sole();
    }

    // Stores a finalized evaluation whose Gross Motor scaled score is at the ECCD-01 boundary.
    private function lowDomainScore(Student $child): EccdEvaluation
    {
        $evaluation = $this->storedEccdEvaluation($child, ['sequence' => 1, 'tested_on' => '2026-06-10', 'standard_score' => null,
            'interpretation_band' => app(EccdScoring::class)->interpretation(ScoreType::Standard, null)?->id, 'status' => EvaluationStatus::Finalized]);
        $this->storedEccdDomain($child, 'Gross Motor', scaled: 6, evaluation: $evaluation);

        return $evaluation;
    }
}
