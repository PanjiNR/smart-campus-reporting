<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$check = App\Models\DuplicateCheck::latest('id')->first();
$report = App\Models\Report::with('facility')->first();
$candidates = App\Models\Report::active()->forFacility($report->facility_id)->get();

// Estimasi token input berdasarkan prompt yang dikirim ke GeminiClient:
$candidateText = $candidates->map(fn($c) => $c->description)->implode(' ');
$promptApprox = "FASILITAS: " . $report->facility->fullLabel() . "\n" . $report->description . "\n" . $candidateText;
$estimatedInputTokens = (int) ceil(mb_strlen($promptApprox) / 4);
$estimatedOutputTokens = 35; // JSON terstruktur pendek (decision, matched_report_id, confidence, reason)

echo json_encode([
    'last_check_id' => $check?->id,
    'latency_ms' => $check?->latency_ms,
    'active_candidates_evaluated' => $candidates->count(),
    'estimated_input_tokens_per_request' => $estimatedInputTokens,
    'estimated_output_tokens_per_request' => $estimatedOutputTokens,
    'total_tokens_per_submission' => $estimatedInputTokens + $estimatedOutputTokens,
], JSON_PRETTY_PRINT);
