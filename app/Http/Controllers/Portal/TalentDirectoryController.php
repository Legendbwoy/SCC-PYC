<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Modules\Membership\Models\Member;
use App\Support\Membership\MemberFieldOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TalentDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $skill = trim((string) $request->query('skill', ''));
        $occupation = trim((string) $request->query('occupation', ''));

        $query = Member::query()
            ->with('groups:id,name')
            ->where('status', 'active')
            ->where(function ($sub): void {
                $sub->where(function ($s): void {
                    $s->whereNotNull('skills_talents')->where('skills_talents', '!=', '');
                })->orWhere(function ($s): void {
                    $s->whereNotNull('occupation')->where('occupation', '!=', '');
                });
            })
            ->orderBy('first_name')
            ->orderBy('last_name');

        if ($q !== '') {
            $escaped = addcslashes($q, '%_\\');
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('first_name', 'like', "%{$escaped}%")
                    ->orWhere('last_name', 'like', "%{$escaped}%")
                    ->orWhere('skills_talents', 'like', "%{$escaped}%")
                    ->orWhere('occupation', 'like', "%{$escaped}%")
                    ->orWhere('institution_or_workplace', 'like', "%{$escaped}%");
            });
        }

        if ($skill !== '') {
            $escapedSkill = addcslashes($skill, '%_\\');
            $query->where('skills_talents', 'like', "%{$escapedSkill}%");
        }

        if ($occupation !== '') {
            $query->where('occupation', $occupation);
        }

        return view('portal.talent-directory', [
            'members' => $query->paginate(18)->withQueryString(),
            'skillOptions' => MemberFieldOptions::skillsTalents(),
            'occupationOptions' => MemberFieldOptions::occupationCategories(),
            'filters' => [
                'q' => $q,
                'skill' => $skill,
                'occupation' => $occupation,
            ],
        ]);
    }
}
