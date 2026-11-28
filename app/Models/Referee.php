<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RefereeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Referee extends Model
{
    /** @use HasFactory<RefereeFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'position',
        'private_email',
        'sort_order',
        'is_public',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'private_email',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_public' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Referee>  $query
     * @return Builder<Referee>
     */
    public function scopePublicListing(Builder $query): Builder
    {
        return $query
            ->where('is_public', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->select(['id', 'name', 'position']);
    }
}
