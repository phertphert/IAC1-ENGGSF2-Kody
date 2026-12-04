<?php

namespace App\Services\Content;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class YouTubeOwnership
{
    public function assertOwnedByCreator(User $creator, ?string $videoUrl): void
    {
        $videoId = app(VideoEmbed::class)->youtubeVideoId($videoUrl);
        if ($videoId === null) {
            return;
        }
        if (! config('services.google.youtube_ownership_required', false)) {
            return;
        }

        $identity = DB::table('google_identities')->where('user_id', $creator->id)->first();
        if ($identity === null) {
            throw ValidationException::withMessages([
                'video_url' => 'To embed a YouTube video, link your Google account with your YouTube channel first under Your profile → Manage Google sign-in.',
            ]);
        }
        if (! is_string($identity->youtube_channel_id) || trim($identity->youtube_channel_id) === '') {
            throw ValidationException::withMessages([
                'video_url' => 'Your linked Google account does not have a verified YouTube channel connected yet. Connect your YouTube channel under Manage Google sign-in before embedding YouTube links.',
            ]);
        }

        $apiKey = (string) config('services.google.youtube_api_key', '');
        if ($apiKey === '') {
            return;
        }

        $response = Http::timeout(6)->get('https://www.googleapis.com/youtube/v3/videos', [
            'part' => 'snippet',
            'id' => $videoId,
            'key' => $apiKey,
        ]);

        $channelId = $response->ok() ? data_get($response->json(), 'items.0.snippet.channelId') : null;
        if (! is_string($channelId) || ! hash_equals($identity->youtube_channel_id, $channelId)) {
            throw ValidationException::withMessages([
                'video_url' => 'This YouTube video does not belong to your linked Google YouTube channel. Embed only videos uploaded to your own verified channel.',
            ]);
        }
    }
}
