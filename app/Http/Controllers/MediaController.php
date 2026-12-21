<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\MediaAttachment;
use App\Models\Site;
use App\Support\MediaStore;
use App\Support\UploadPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MediaController extends Controller
{
    /**
     * Render site media gallery.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $siteIds = $user->seesAllSites() ? null : $user->visibleSites()->modelKeys();

        return view('media.index', [
            'mediaItems' => MediaAttachment::with('site', 'dailyLog', 'siteRequest', 'user')
                ->whereNotIn('media_type', ['pdf', 'document'])
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->latest()->get(),
            'sites' => $user->visibleSites(),
            'logs' => DailyLog::with('site')
                ->when($siteIds !== null, fn ($q) => $q->whereIn('site_id', $siteIds))
                ->latest('report_date')->limit(50)->get(),
        ]);
    }

    /**
     * Store uploaded base64 media attachments.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canUploadMedia(), 403);

        $validator = Validator::make($request->all(), [
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'daily_log_id' => ['nullable', 'integer', 'exists:daily_logs,id'],
            'media_base64' => ['required', 'array', 'min:1', 'max:'.UploadPolicy::maxFiles()],
            'media_base64.*.data' => ['required', 'string', 'max:'.UploadPolicy::maxBase64Length()],
            'media_base64.*.type' => ['required', 'string', Rule::in(UploadPolicy::types())],
            'media_base64.*.name' => ['nullable', 'string', 'max:255'],
            'media_base64.*.mime' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('media_base64'));
        }

        $validated = $validator->validated();

        if (! $request->user()->canAccessSite((int) $validated['site_id'])) {
            return back()->with('error', 'You are not authorized to upload media for this site.')->withInput($request->except('media_base64'));
        }

        if (! empty($validated['daily_log_id'])) {
            $logSiteId = DailyLog::whereKey($validated['daily_log_id'])->value('site_id');
            if ((int) $logSiteId !== (int) $validated['site_id']) {
                return back()->withInput($request->except('media_base64'))->with('error', 'The selected progress log does not belong to the chosen site.');
            }
        }

        try {
            $count = MediaStore::persistUploads($request, [
                'site_id' => $validated['site_id'],
                'daily_log_id' => $validated['daily_log_id'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            return redirect()
                ->route('media.index')
                ->with('success', "{$count} media file(s) uploaded successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput($request->except('media_base64'));
        }
    }

    /**
     * Stream a media attachment inline for in-browser playback/preview.
     */
    public function file(Request $request, int $id): Response
    {
        $attachment = MediaAttachment::findOrFail($id);
        $this->authorizeAttachmentAccess($request, $attachment);
        $binary = $this->decodedBinary($attachment);

        $filename = trim((string) ($attachment->filename ?: 'media'));
        $filename = str_replace(['"', "\r", "\n"], '', $filename);

        return response($binary, 200, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Download a media attachment's decoded binary payload.
     */
    public function download(Request $request, int $id): Response
    {
        $attachment = MediaAttachment::findOrFail($id);
        $this->authorizeAttachmentAccess($request, $attachment);
        $binary = $this->decodedBinary($attachment);

        $filename = trim((string) ($attachment->filename ?: 'media-attachment'));
        $filename = str_replace(['"', "\r", "\n"], '', $filename);

        return response($binary, 200, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
        ]);
    }

    /**
     * Ensure the user may access media belonging to the attachment's site.
     */
    private function authorizeAttachmentAccess(Request $request, MediaAttachment $attachment): void
    {
        abort_unless(
            $request->user()->seesAllSites()
                || $request->user()->canAccessSite((int) $attachment->site_id)
                || $attachment->user_id === $request->user()->id,
            403
        );
    }

    /**
     * Decode the stored base64 payload (data-URI or raw) to binary.
     */
    private function decodedBinary(MediaAttachment $attachment): string
    {
        $raw = (string) $attachment->data;
        $payload = str_contains($raw, ',') && str_starts_with($raw, 'data:')
            ? substr($raw, strpos($raw, ',') + 1)
            : $raw;
        $binary = base64_decode($payload, true);

        abort_if($binary === false, 500, 'Stored media payload is corrupted.');

        return $binary;
    }

    /**
     * Delete a media attachment.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $attachment = MediaAttachment::findOrFail($id);
        abort_unless($request->user()->canUploadMedia(), 403);
        $this->authorizeAttachmentAccess($request, $attachment);

        try {
            $filename = $attachment->filename;
            $attachment->delete();

            return redirect()
                ->route('media.index')
                ->with('success', "Media '{$filename}' deleted successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
