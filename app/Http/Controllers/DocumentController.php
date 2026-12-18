<?php

namespace App\Http\Controllers;

use App\Models\MediaAttachment;
use App\Models\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    /**
     * Render the site documents register (PDFs and other non-media files).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : $user->visibleSites()->modelKeys();

        $documents = MediaAttachment::with('site.project', 'siteStage', 'dailyLog', 'siteRequest', 'user')
            ->whereIn('media_type', ['pdf', 'document'])
            ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->when($request->filled('site_id'), fn ($q) => $q->where('site_id', $request->integer('site_id')))
            ->latest()
            ->get();

        return view('documents.index', [
            'documents' => $documents,
            'sites' => $user->seesAllSites()
                ? Site::with('project')->orderBy('name')->get()
                : $user->visibleSites(),
            'selectedSite' => $request->integer('site_id') ?: null,
        ]);
    }
}
