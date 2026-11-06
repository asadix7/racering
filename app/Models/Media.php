<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasFactory;
    use UsesUuid;
    protected $table    = 'media';
    public $timestamps  = true;
    protected $fillable = [
        'id',
        'user_id',
        'name',
        'description',
        'type',
        'path',
        'updated_at',
        'created_at',
    ];

    public function setPathAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['path'] = json_encode($value);
            return;
        }
        $this->attributes['path'] = $value;
    }
    public function getPathAttribute($value)
    {
        $decodeValue = json_decode($value, true);
        if (is_array($decodeValue)) {
            return $decodeValue;
        }
        return $value;
    }
    public function htmlTag($size = null)
    {
        $type = $this->type();
        $html = '';
        if ($type == 'image') {
            $html = '<img alt="' . htmlspecialchars($this->description ?? '') . '" src="' . $this->url($size) . '">';
        }
        if ($type == 'video') {
            $poster = isset($this->path['thumbnail']) ? ' poster="' . asset('uploads/' . $this->path['thumbnail']) . '"' : '';
            $html = '<video src="' . $this->url($size) . '#t=0.5" preload="metadata" muted playsinline' . $poster . '></video>';
        }
        return $html;
    }
    public function url($size = null)
    {
        if (is_null($size) || !isset($this->path[$size])) {
            $path = $this->original();
        } else {
            $path = @$this->path[$size];
        }
        return asset("uploads/{$path}");
    }
    public function pathAsUrl()
    {
        $result = [];
        if (is_array($this->path)) {
            foreach ($this->path as $crop_id => $path) {
                $result[$crop_id] = asset("uploads/{$path}");
            }
        } else {
            $result = getUploadDir() . $this->path;
        }
        return $result;
    }
    public function original()
    {
        return $this->path['original'] ?? $this->path;
    }
    public function size($disk)
    {
        return Storage::disk($disk)->size($this->original());
    }
    public function remove($disk)
    {
        //Delete Physical File
        Storage::disk($disk)->delete($this->path);
        //Delete From Galleries
        Meta::whereIn('key', ['gallery', 'pending_gallery'])->where('value', $this->id)->delete();
        //Delete Media Object
        $this->delete();
    }
    public function type()
    {
        $types = [
            'image' => ['jpg', 'jpeg', 'png',"webp"],
            'video' => ['mp4', 'avi', 'mkv', 'mov'],
        ];
        $result = 'unknown';
        foreach ($types as $type => $mimes) {
            if (in_array($this->type, $mimes)) {
                return $type;
            }
        }
        return $result;
    }
    public function typeIcon()
    {
        $type   = $this->type();
        $result = '';
        if ($type == 'image') {
            $result = '<i class="icon-picture  icon-gallery"></i>';
        }
        if ($type == 'video') {
            $result = '<i class="icon-video icon-gallery"></i>';
        }
        return $result;
    }
}
