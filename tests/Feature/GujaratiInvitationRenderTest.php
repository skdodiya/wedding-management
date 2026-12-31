<?php

use App\Models\Guest;
use App\Models\InvitationTemplate;
use App\Services\InvitationRenderer;
use Illuminate\Support\Facades\File;

test('gujarati invitation text can be rendered with shaping capable browser', function () {
    $chrome = config('wedding.chrome_path');
    $edge = config('wedding.edge_path');
    if (! is_file($chrome) && ! is_file($edge)) {
        $this->markTestSkipped('Chrome or Edge is required for Gujarati invitation rendering.');
    }

    [$user, $family, $wedding] = weddingUser();

    $dir = storage_path('app/private/templates/'.$wedding->id);
    File::ensureDirectoryExists($dir);
    $imagePath = $dir.'/card.png';
    $image = imagecreatetruecolor(800, 1200);
    $bg = imagecolorallocate($image, 255, 248, 240);
    imagefilledrectangle($image, 0, 0, 800, 1200, $bg);
    imagepng($image, $imagePath);
    imagedestroy($image);

    $template = InvitationTemplate::factory()->create([
        'wedding_id' => $wedding->id,
        'image_path' => 'templates/'.$wedding->id.'/card.png',
        'image_width' => 800,
        'image_height' => 1200,
        'text_x' => 80,
        'text_y' => 180,
        'text_width' => 640,
        'text_height' => 160,
        'font_size' => 42,
    ]);

    $output = storage_path('app/private/invitations/test-gujarati.png');
    app(InvitationRenderer::class)->render($template, 'શ્રી રાહુલભાઈ પટેલ તથા પરિવાર', $output);

    expect(is_file($output))->toBeTrue();
    $size = getimagesize($output);
    expect($size[0])->toBeGreaterThan(100);
    expect(filesize($output))->toBeGreaterThan(1000);
});
