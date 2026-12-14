<?php

namespace App\Services;

use App\Models\Recipe;
use App\Models\RecipeImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Работа с изображениями рецептов (библиотека GD, встроена в PHP).
 *
 * 1. Оригинал сохраняется на приватный диск (storage/app/private) — без водяного знака.
 * 2. Из оригинала делается публичная копия с водяным знаком (название рецепта, правый нижний угол).
 * 3. Из оригинала делается миниатюра 350x200 webp «как contain» (пропорции сохранены,
 *    картинка видна целиком, свободное место прозрачное) + водяной знак.
 * При смене названия рецепта копии и миниатюры перерисовываются из оригиналов.
 */
class RecipeImageService
{
    private const THUMB_WIDTH = 350;
    private const THUMB_HEIGHT = 200;

    /** Сохранить новый файл картинки для рецепта */
    public function store(Recipe $recipe, string $sourcePath, string $extension, bool $isDefault = false): RecipeImage
    {
        $extension = strtolower($extension === 'jpeg' ? 'jpg' : $extension);
        $name = Str::uuid()->toString();
        $original = "recipes/{$recipe->id}/{$name}.{$extension}";

        Storage::disk('local')->put($original, file_get_contents($sourcePath));

        $image = $recipe->images()->create([
            'original_path' => $original,
            'path' => "recipes/{$recipe->id}/{$name}.{$extension}",
            'thumbnail' => "recipes/{$recipe->id}/thumb_{$name}.webp",
            'is_default' => $isDefault,
        ]);

        $this->render($image, $recipe->title);

        return $image;
    }

    /** Перерисовать водяные знаки на всех картинках рецепта (после смены названия) */
    public function rewatermark(Recipe $recipe): void
    {
        foreach ($recipe->images as $image) {
            $this->render($image, $recipe->title);
        }
    }

    /** Удалить картинку: файлы + запись в БД */
    public function delete(RecipeImage $image): void
    {
        Storage::disk('local')->delete($image->original_path);
        Storage::disk('public')->delete([$image->path, $image->thumbnail]);
        $image->delete();
    }

    /** Удалить все файлы рецепта (при окончательном удалении) */
    public function deleteAll(Recipe $recipe): void
    {
        Storage::disk('local')->deleteDirectory("recipes/{$recipe->id}");
        Storage::disk('public')->deleteDirectory("recipes/{$recipe->id}");
    }

    /** Создать копию с водяным знаком и миниатюру из оригинала */
    private function render(RecipeImage $image, string $title): void
    {
        $source = imagecreatefromstring(Storage::disk('local')->get($image->original_path));
        $width = imagesx($source);
        $height = imagesy($source);

        // 1) Полноразмерная копия с водяным знаком
        $full = imagecreatetruecolor($width, $height);
        imagealphablending($full, false);
        imagesavealpha($full, true);
        imagecopy($full, $source, 0, 0, 0, 0, $width, $height);
        imagealphablending($full, true);
        $this->watermark($full, $title, max(14, (int) ($width / 30)));
        $this->save($full, Storage::disk('public')->path($image->path));

        // 2) Миниатюра 350x200: вписываем картинку целиком (аналог CSS object-fit: contain)
        $scale = min(self::THUMB_WIDTH / $width, self::THUMB_HEIGHT / $height);
        $w = (int) round($width * $scale);
        $h = (int) round($height * $scale);
        $thumb = imagecreatetruecolor(self::THUMB_WIDTH, self::THUMB_HEIGHT);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagefill($thumb, 0, 0, imagecolorallocatealpha($thumb, 0, 0, 0, 127)); // прозрачный фон
        imagecopyresampled(
            $thumb, $source,
            (int) ((self::THUMB_WIDTH - $w) / 2), (int) ((self::THUMB_HEIGHT - $h) / 2),
            0, 0, $w, $h, $width, $height
        );
        imagealphablending($thumb, true);
        $this->watermark($thumb, $title, 11);
        $this->save($thumb, Storage::disk('public')->path($image->thumbnail));
    }

    /** Нарисовать текст (название рецепта) в правом нижнем углу */
    private function watermark(\GdImage $img, string $text, int $size): void
    {
        $font = $this->fontPath();
        $box = imagettfbbox($size, 0, $font, $text);
        $textWidth = abs($box[2] - $box[0]);
        $margin = (int) max(6, $size / 2);
        $x = imagesx($img) - $textWidth - $margin;
        $y = imagesy($img) - $margin;

        $shadow = imagecolorallocatealpha($img, 0, 0, 0, 60);
        $white = imagecolorallocatealpha($img, 255, 255, 255, 30);
        imagettftext($img, $size, 0, $x + 1, $y + 1, $shadow, $font, $text);
        imagettftext($img, $size, 0, $x, $y, $white, $font, $text);
    }

    /**
     * TTF-шрифт с кириллицей: свой из resources/fonts, иначе DejaVu из Docker-образа,
     * иначе системный Arial (Windows без Docker).
     */
    private function fontPath(): string
    {
        $candidates = [
            resource_path('fonts/watermark.ttf'),
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            'C:/Windows/Fonts/arialbd.ttf',
            'C:/Windows/Fonts/arial.ttf',
        ];

        foreach ($candidates as $font) {
            if (is_file($font)) {
                return $font;
            }
        }

        throw new \RuntimeException('Не найден TTF-шрифт для водяного знака (положите его в resources/fonts/watermark.ttf)');
    }

    /** Сохранить картинку в формате по расширению файла */
    private function save(\GdImage $img, string $path): void
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        match (pathinfo($path, PATHINFO_EXTENSION)) {
            'png' => imagepng($img, $path),
            'webp' => imagewebp($img, $path, 85),
            default => imagejpeg($img, $path, 90),
        };
    }
}
