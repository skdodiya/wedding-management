<?php

namespace Database\Factories;

use App\Models\InvitationTemplate;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationTemplate>
 */
class InvitationTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'name' => 'Main Card',
            'image_path' => 'templates/sample.png',
            'image_width' => 800,
            'image_height' => 1200,
            'text_x' => 80,
            'text_y' => 200,
            'text_width' => 640,
            'text_height' => 140,
            'font_family' => 'Noto Sans Gujarati',
            'font_size' => 42,
            'font_color' => '#4a1c2a',
            'text_align' => 'center',
            'is_active' => true,
        ];
    }
}
