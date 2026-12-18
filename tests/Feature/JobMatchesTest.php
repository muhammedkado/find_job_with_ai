<?php

namespace Tests\Feature;

use App\Http\Controllers\JobSearchController;
use Tests\TestCase;

class JobMatchesTest extends TestCase
{
    public function test_sample_matches_separate_strengths_from_gaps_and_have_no_apply_link(): void
    {
        config(['services.rapidapi.key' => null]);

        $response = $this->postJson('/wizard/jobs', ['sample' => true])->assertOk();

        $this->assertTrue($response->json('meta.sample'));

        foreach ($response->json('jobs') as $job) {
            $this->assertIsArray($job['match_reasons']);
            $this->assertIsArray($job['match_gaps']);
            $this->assertNull($job['job_apply_link']);

            foreach ($job['match_reasons'] as $reason) {
                $this->assertDoesNotMatchRegularExpression('/^No\b/', $reason, 'gap listed as a strength');
            }
        }
    }

    public function test_gemini_gaps_are_parsed_and_old_responses_still_work(): void
    {
        $parse = new \ReflectionMethod(JobSearchController::class, 'parseGeminiResponse');

        $withGaps = $parse->invoke(new JobSearchController(), json_encode(['jobs' => [
            'a' => ['score' => 70, 'reasons' => ['Laravel'], 'gaps' => ['No Kubernetes']],
        ]]));
        $this->assertSame(['score' => 70, 'reasons' => ['Laravel'], 'gaps' => ['No Kubernetes']], $withGaps['a']);

        $withoutGaps = $parse->invoke(new JobSearchController(), json_encode(['jobs' => [
            'b' => ['score' => 40, 'reasons' => ['PHP']],
        ]]));
        $this->assertSame([], $withoutGaps['b']['gaps']);
    }
}
