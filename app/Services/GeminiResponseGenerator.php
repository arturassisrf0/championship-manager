<?php

declare(strict_types=1);

namespace App\Services;

use Gemini\Data\Schema;

interface GeminiResponseGenerator
{
    public function generateStructuredResponse(string $prompt, Schema $schema): array;
}
