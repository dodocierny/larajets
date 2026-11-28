<?php

declare(strict_types=1);

namespace App\Common\Model;

use App\Common\Service\AuthorContext;
use Illuminate\Database\Eloquent\Model;

trait HasAuthorColumns
{
    public static function bootHasAuthorColumns(): void
    {
        static::creating(static function (Model $model): void {
            $authorId = app(AuthorContext::class)->resolveAuthorId();

            if (null === $model->getAttribute('created_by')) {
                $model->setAttribute('created_by', $authorId);
            }

            $model->setAttribute('updated_by', $authorId);
        });

        static::updating(static function (Model $model): void {
            $model->setAttribute('updated_by', app(AuthorContext::class)->resolveAuthorId());
        });
    }
}
