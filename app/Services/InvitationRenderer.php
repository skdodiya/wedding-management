<?php

namespace App\Services;

use App\Models\InvitationTemplate;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class InvitationRenderer
{
    public function render(InvitationTemplate $template, string $invitationName, string $outputPath): void
    {
        $source = storage_path('app/private/'.$template->image_path);
        if (! is_file($source)) {
            $source = storage_path('app/'.$template->image_path);
        }

        if (! is_file($source)) {
            throw new RuntimeException('Invitation template image is missing.');
        }

        $font = config('wedding.gujarati_font');
        if (! is_file($font)) {
            throw new RuntimeException('Noto Sans Gujarati font is missing.');
        }

        File::ensureDirectoryExists(dirname($outputPath));

        $workDir = storage_path('app/tmp/invites/'.Str::uuid());
        File::ensureDirectoryExists($workDir);

        $cardCopy = $workDir.'/card.'.$this->extension($source);
        File::copy($source, $cardCopy);
        File::copy($font, $workDir.'/NotoSansGujarati-Regular.ttf');

        $htmlPath = $workDir.'/card.html';
        File::put($htmlPath, $this->html($template, $invitationName, basename($cardCopy)));

        $screenshot = $workDir.'/out.png';
        $this->screenshot($htmlPath, $screenshot, (int) $template->image_width, (int) $template->image_height);

        if (! is_file($screenshot)) {
            throw new RuntimeException('Invitation rendering failed.');
        }

        File::copy($screenshot, $outputPath);
        File::deleteDirectory($workDir);
    }

    private function html(InvitationTemplate $template, string $name, string $cardFile): string
    {
        $align = in_array($template->text_align, ['left', 'center', 'right'], true) ? $template->text_align : 'center';
        $justify = match ($align) {
            'left' => 'flex-start',
            'right' => 'flex-end',
            default => 'center',
        };

        $safeName = e($name);
        $color = e($template->font_color);
        $width = (int) $template->image_width;
        $height = (int) $template->image_height;

        return <<<HTML
<!DOCTYPE html>
<html lang="gu">
<head>
<meta charset="utf-8">
<style>
@font-face {
  font-family: 'Noto Sans Gujarati';
  src: url('NotoSansGujarati-Regular.ttf') format('truetype');
  font-weight: 400;
  font-style: normal;
}
html, body { margin: 0; padding: 0; width: {$width}px; height: {$height}px; overflow: hidden; background: #fff; }
.card { position: relative; width: {$width}px; height: {$height}px; }
.card img { width: {$width}px; height: {$height}px; display: block; }
.name {
  position: absolute;
  left: {$template->text_x}px;
  top: {$template->text_y}px;
  width: {$template->text_width}px;
  height: {$template->text_height}px;
  display: flex;
  align-items: center;
  justify-content: {$justify};
  text-align: {$align};
  color: {$color};
  font-family: 'Nirmala UI', 'Noto Sans Gujarati', sans-serif;
  font-size: {$template->font_size}px;
  font-weight: 700;
  line-height: 1.35;
  font-feature-settings: "kern" 1, "liga" 1;
  overflow: hidden;
  white-space: pre-wrap;
  word-break: break-word;
}
</style>
</head>
<body>
  <div class="card">
    <img src="{$cardFile}" alt="">
    <div class="name">{$safeName}</div>
  </div>
</body>
</html>
HTML;
    }

    private function screenshot(string $htmlPath, string $outputPath, int $width, int $height): void
    {
        $browser = $this->browserPath();
        $htmlUrl = 'file:///'.str_replace('\\', '/', $htmlPath);
        $command = sprintf(
            '"%s" --headless=new --disable-gpu --hide-scrollbars --allow-file-access-from-files --window-size=%d,%d --screenshot="%s" "%s"',
            $browser,
            $width,
            $height,
            $outputPath,
            $htmlUrl
        );

        exec($command, $output, $code);

        if ($code !== 0 || ! is_file($outputPath)) {
            throw new RuntimeException('Unable to render invitation with the local browser. '.$command);
        }
    }

    private function browserPath(): string
    {
        foreach ([config('wedding.chrome_path'), config('wedding.edge_path')] as $path) {
            if (is_string($path) && is_file($path)) {
                return $path;
            }
        }

        throw new RuntimeException('Chrome or Edge is required to render Gujarati invitation text.');
    }

    private function extension(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'png';
    }
}
