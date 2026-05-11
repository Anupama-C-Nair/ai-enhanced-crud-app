<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AiService
{
    public function review(string $title, string $content): array
    {
        if ($this->isOpenAiEnabled()) {
            return $this->openAiReview($title, $content);
        }

        return $this->localReview($title, $content);
    }

    protected function isOpenAiEnabled(): bool
    {
        return ! empty(config('services.openai.key'));
    }

    protected function localReview(string $title, string $content): array
    {
        $cleanTitle = $this->cleanText($title);
        $cleanContent = $this->cleanText($content);
        $feedback = [];
        $status = 'ok';

        if (strlen($cleanTitle) < 5) {
            $feedback[] = 'Title is too short; use a more descriptive title.';
        }

        if (strlen($cleanContent) < 20) {
            $feedback[] = 'Content is brief; add more detail so the record is useful.';
        }

        if (preg_match('/\b(spam|fake|test)\b/i', $cleanTitle . ' ' . $cleanContent)) {
            $feedback[] = 'The content contains placeholder or spam-like text. Please write a real record.';
            $status = 'rejected';
        }

        if (count($feedback) === 0) {
            $feedback[] = 'Content looks good. AI optimization was applied successfully.';
        }

        return [
            'status' => $status,
            'feedback' => implode(' ', $feedback),
            'optimized' => $this->optimizeText($cleanContent),
            'source' => 'local',
        ];
    }

    protected function openAiReview(string $title, string $content): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.openai.key'),
            'Content-Type' => 'application/json',
        ])->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are an AI assistant that validates and improves user notes. Answer with JSON only.',
                ],
                [
                    'role' => 'user',
                    'content' => "Validate the following record and suggest a clean optimized version.\n\nTitle: {$title}\nContent: {$content}\n\nRespond with a JSON object containing keys: status, feedback, optimized. status should be ok, warning, or rejected.",
                ],
            ],
            'temperature' => 0.2,
            'max_tokens' => 280,
        ]);

        $aiText = data_get($response->json(), 'choices.0.message.content');

        if (! $response->successful() || $aiText === null) {
            return $this->localReview($title, $content);
        }

        $parsed = $this->parseOpenAiJson($aiText);

        if (! $parsed) {
            return $this->localReview($title, $content);
        }

        return array_merge($parsed, ['source' => 'openai']);
    }

    protected function parseOpenAiJson(string $content): ?array
    {
        $json = json_decode($content, true);

        if (! is_array($json) || empty($json['status']) || empty($json['feedback']) || empty($json['optimized'])) {
            return null;
        }

        return [
            'status' => in_array($json['status'], ['ok', 'warning', 'rejected'], true) ? $json['status'] : 'warning',
            'feedback' => (string) $json['feedback'],
            'optimized' => (string) $json['optimized'],
        ];
    }

    protected function optimizeText(string $content): string
    {
        $clean = preg_replace('/\s+/', ' ', trim(strip_tags($content)));
        $clean = preg_replace('/\s*([.!?])\s*/', '$1 ', $clean);
        $clean = Str::ucfirst($clean);

        if (strlen($clean) > 120) {
            $clean = Str::substr($clean, 0, 120);
            $clean = rtrim($clean, ' .,!?') . '.';
        }

        return $clean;
    }

    protected function cleanText(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags($text)));
    }
}
