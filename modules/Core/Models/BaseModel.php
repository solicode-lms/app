<?php

namespace Modules\Core\Models;

use App\Traits\BaseModelTrait;
use App\Traits\HasReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Core\App\Traits\HasDynamicAttributes;
use Modules\Core\App\Traits\HasStatInvalidation;

class BaseModel extends Model
{
    use HasReference, BaseModelTrait, HasDynamicAttributes, HasStatInvalidation;

    /**
     * Scopes système contextuels déclarés (ou générés par Gapp3) sur le modèle.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $systemContextScopes = [];
}
