<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\PhoneNumber;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

final class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'interests' => '[]',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'full_name',
        'headline',
        'hero_tagline',
        'hero_lead',
        'about_summary',
        'location',
        'email',
        'phone',
        'interests',
        'avatar_path',
        'cv_path',
        'cv_original_name',
        'cv_uploaded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'interests' => 'array',
            'cv_uploaded_at' => 'immutable_datetime',
        ];
    }

    public static function current(): self
    {
        return static::query()->orderBy('id')->firstOrFail();
    }

    public function avatarUrl(): ?string
    {
        if (! is_string($this->avatar_path) || $this->avatar_path === '') {
            return null;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    public function telHref(): string
    {
        return 'tel:'.PhoneNumber::toE164($this->phone);
    }

    /**
     * @return list<string>
     */
    public function aboutParagraphs(): array
    {
        $parts = preg_split("/\r?\n\s*\r?\n/", trim($this->about_summary)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $paragraph): bool => $paragraph !== ''));
    }

    public function hasUploadedCv(): bool
    {
        return is_string($this->cv_path)
            && $this->cv_path !== ''
            && Storage::disk('local')->exists($this->cv_path);
    }
}
