<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Photo extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::deleted(fn (Photo $p) => Storage::disk('local')->delete([$p->file('full'), $p->file('thumb')]));
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function file(string $size): string
    {
        return "photos/{$this->path}-{$size}.jpg";
    }

    /** Re-draws the picture as JPEG, which also drops hidden data such as the GPS location. */
    public static function keep(Task $task, UploadedFile $file): ?self
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || $info[0] * $info[1] > 40_000_000) {
            return null;
        }
        $image = @imagecreatefromstring($file->getContent());
        if (! $image) {
            return null;
        }
        $turn = function_exists('exif_read_data') && $info[2] === IMAGETYPE_JPEG ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1;
        if ($angle = [3 => 180, 6 => -90, 8 => 90][$turn] ?? 0) {
            $image = imagerotate($image, $angle, 0);
        }
        $photo = new self(['task_id' => $task->id, 'path' => str_replace('-', '/', substr($task->day, 0, 7)).'/'.Str::random(32)]);
        foreach (['full' => 1600, 'thumb' => 420] as $size => $max) {
            [$w, $h] = [imagesx($image), imagesy($image)];
            $k = min(1, $max / max($w, $h));
            $out = imagecreatetruecolor(max(1, (int) ($w * $k)), max(1, (int) ($h * $k)));
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            imagecopyresampled($out, $image, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
            ob_start();
            imagejpeg($out, null, 80);
            Storage::disk('local')->put($photo->file($size), ob_get_clean());
        }
        $photo->save();

        return $photo;
    }
}
