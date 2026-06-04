<?php

namespace App\Services\Site;

use App\Models\RapChieu;
use App\Services\Concerns\HasRapBranch;
use Illuminate\Http\Request;

class RapService
{
    use HasRapBranch;

    /** @return list<object> */
    public function allPublic(): array
    {
        if (! $this->lichchieuUsesRapBranch()) {
            return [];
        }

        return RapChieu::query()
            ->select(['id', 'name', 'dia_chi'])
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function find(int $id): ?RapChieu
    {
        if (! $this->lichchieuUsesRapBranch()) {
            return null;
        }

        return RapChieu::query()
            ->select(['id', 'name', 'dia_chi'])
            ->find($id);
    }

    public function resolveSelected(Request $request): ?RapChieu
    {
        if (! $this->lichchieuUsesRapBranch()) {
            return null;
        }

        $raps = $this->allPublic();
        if ($raps === []) {
            return null;
        }

        $id = (int) $request->session()->get('cinepass_selected_rap_id', 0);
        if ($id > 0) {
            foreach ($raps as $rap) {
                if ((int) $rap->id === $id) {
                    return $rap;
                }
            }
        }

        $first = $raps[0];
        $request->session()->put('cinepass_selected_rap_id', (int) $first->id);

        return $first;
    }

    public function setSelectedId(Request $request, int $rapId): bool
    {
        if (! $this->lichchieuUsesRapBranch() || $rapId < 1) {
            return false;
        }

        $ok = RapChieu::query()->whereKey($rapId)->exists();
        if ($ok) {
            $request->session()->put('cinepass_selected_rap_id', $rapId);
        }

        return $ok;
    }
}
