<?php

namespace App\Services\Concerns;

use Illuminate\Support\Facades\Schema;

trait HasRapBranch
{
    public function lichchieuUsesRapBranch(): bool
    {
        return Schema::hasTable('lichchieu')
            && Schema::hasColumn('lichchieu', 'id_rap')
            && Schema::hasTable('rapchieu');
    }
}
