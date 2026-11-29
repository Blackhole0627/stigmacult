<?php

namespace Database\Factories;

use App\Models\LegalPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LegalPage>
 */
class LegalPageFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->words(3, true);

        return [
            'key' => Str::slug($title, '_'),
            'slug' => Str::slug($title),
            'title' => ['pt_BR' => $title, 'pt_PT' => $title],
            'body' => null,
            'sort_order' => 9,
        ];
    }

    public function withText(string $html = '<p>Texto da página.</p>'): static
    {
        return $this->state(fn () => ['body' => ['pt_BR' => $html, 'pt_PT' => $html]]);
    }
}
