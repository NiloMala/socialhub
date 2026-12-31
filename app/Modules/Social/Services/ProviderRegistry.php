<?php

namespace App\Modules\Social\Services;

use App\Modules\Social\Providers\BlueskyProvider;
use App\Modules\Social\Providers\FacebookProvider;
use App\Modules\Social\Providers\InstagramProvider;
use App\Modules\Social\Providers\LinkedInProvider;
use App\Modules\Social\Providers\MetaGraph;
use App\Modules\Social\Providers\PinterestProvider;
use App\Modules\Social\Providers\SocialProvider;
use App\Modules\Social\Providers\TelegramProvider;
use App\Modules\Social\Providers\ThreadsProvider;
use App\Modules\Social\Providers\TikTokProvider;
use App\Modules\Social\Providers\YouTubeProvider;
use InvalidArgumentException;

/** Redes conhecidas, implementações disponíveis e matriz de capacidades. */
class ProviderRegistry
{
    private const PROVIDERS = ['bluesky' => BlueskyProvider::class, 'telegram' => TelegramProvider::class,
        'facebook' => FacebookProvider::class, 'instagram' => InstagramProvider::class,
        'linkedin' => LinkedInProvider::class, 'threads' => ThreadsProvider::class,
        'youtube' => YouTubeProvider::class, 'tiktok' => TikTokProvider::class,
        'pinterest' => PinterestProvider::class];

    private const NAMES = [
        'bluesky' => 'Bluesky', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok',
        'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'x' => 'X', 'threads' => 'Threads',
        'pinterest' => 'Pinterest', 'google_business' => 'Google Business Profile', 'telegram' => 'Telegram',
    ];

    private const CAPABILITIES = [
        'text', 'images', 'video', 'carousel', 'stories', 'reels', 'shorts',
        'scheduling', 'metrics', 'comments', 'direct_messages', 'webhooks',
    ];

    /** @return list<string> */
    public function available(): array
    {
        return array_keys(self::PROVIDERS);
    }

    public function get(string $key): SocialProvider
    {
        $class = self::PROVIDERS[$key] ?? throw new InvalidArgumentException("Provedor sem implementação: {$key}");

        return app($class);
    }

    public function describe(): array
    {
        return array_map(function (string $key, string $name) {
            $bluesky = $key === 'bluesky';
            $capabilities = array_fill_keys(self::CAPABILITIES, 'unknown');

            if ($bluesky) {
                // "supported" só depois de implementado e testado.
                $capabilities = array_merge($capabilities, [
                    'text' => 'supported', 'images' => 'supported', 'video' => 'planned', 'carousel' => 'supported',
                    'scheduling' => 'supported', 'metrics' => 'supported', 'comments' => 'planned',
                    'stories' => 'unsupported', 'reels' => 'unsupported', 'shorts' => 'unsupported',
                ]);
            }

            if ($key === 'telegram') {
                $capabilities = array_merge($capabilities, [
                    'text' => 'supported', 'images' => 'supported', 'video' => 'planned', 'carousel' => 'supported',
                    'scheduling' => 'supported', 'metrics' => 'unsupported', 'comments' => 'planned',
                    'stories' => 'unsupported', 'reels' => 'unsupported', 'shorts' => 'unsupported',
                ]);
            }

            $meta = in_array($key, ['facebook', 'instagram'], true);

            if ($meta) {
                $capabilities = array_merge($capabilities, [
                    'text' => 'supported', 'images' => 'supported', 'video' => 'supported',
                    'carousel' => $key === 'instagram' ? 'supported' : 'planned',
                    'scheduling' => 'supported', 'metrics' => 'supported', 'comments' => 'planned',
                    'stories' => 'supported', 'reels' => $key === 'instagram' ? 'supported' : 'planned', 'shorts' => 'unsupported',
                ]);
            }

            if ($key === 'linkedin') {
                $capabilities = array_merge($capabilities, [
                    'text' => 'supported', 'images' => 'supported', 'video' => 'planned', 'carousel' => 'supported',
                    'scheduling' => 'supported', 'metrics' => 'planned', 'comments' => 'planned',
                    'stories' => 'unsupported', 'reels' => 'unsupported', 'shorts' => 'unsupported',
                ]);
            }

            if ($key === 'threads') {
                $capabilities = array_merge($capabilities, [
                    'text' => 'supported', 'images' => 'supported', 'video' => 'supported', 'carousel' => 'supported',
                    'scheduling' => 'supported', 'metrics' => 'supported', 'comments' => 'planned',
                    'stories' => 'unsupported', 'reels' => 'unsupported', 'shorts' => 'unsupported',
                ]);
            }

            if ($key === 'youtube') {
                $capabilities = array_merge($capabilities, [
                    'text' => 'unsupported', 'images' => 'unsupported', 'video' => 'supported', 'carousel' => 'unsupported',
                    'scheduling' => 'supported', 'metrics' => 'supported', 'comments' => 'planned',
                    'stories' => 'unsupported', 'reels' => 'unsupported', 'shorts' => 'planned',
                ]);
            }

            if ($key === 'tiktok') {
                // O vídeo vai como rascunho: a pessoa publica no aplicativo.
                $capabilities = array_merge($capabilities, [
                    'text' => 'unsupported', 'images' => 'unsupported', 'video' => 'supported', 'carousel' => 'unsupported',
                    'scheduling' => 'supported', 'metrics' => 'planned', 'comments' => 'planned',
                    'stories' => 'unsupported', 'reels' => 'unsupported', 'shorts' => 'unsupported',
                ]);
            }

            if ($key === 'pinterest') {
                $capabilities = array_merge($capabilities, [
                    'text' => 'unsupported', 'images' => 'supported', 'video' => 'planned', 'carousel' => 'planned',
                    'scheduling' => 'supported', 'metrics' => 'planned', 'comments' => 'planned',
                    'stories' => 'unsupported', 'reels' => 'unsupported', 'shorts' => 'unsupported',
                ]);
            }

            return [
                'key' => $key,
                'name' => $name,
                'available' => isset(self::PROVIDERS[$key]) && (! $meta || app(MetaGraph::class)->configured())
                    && ($key !== 'linkedin' || app(LinkedInProvider::class)->configured())
                    && ($key !== 'threads' || app(ThreadsProvider::class)->configured())
                    && ($key !== 'youtube' || app(YouTubeProvider::class)->configured())
                    && ($key !== 'tiktok' || app(TikTokProvider::class)->configured())
                    && ($key !== 'pinterest' || app(PinterestProvider::class)->configured()),
                'auth_method' => ['bluesky' => 'app_password', 'telegram' => 'bot_token', 'facebook' => 'oauth', 'instagram' => 'oauth',
                    'linkedin' => 'oauth', 'threads' => 'oauth', 'youtube' => 'oauth', 'tiktok' => 'oauth', 'pinterest' => 'oauth'][$key] ?? null,
                'capabilities' => $capabilities,
                // app.bsky.feed.post e app.bsky.embed.images
                'limits' => $key === 'telegram' ? [
                    'text_max_graphemes' => 4096, 'caption_max' => 1024, 'images_max' => 4, 'image_max_bytes' => 2_000_000,
                ] : ($bluesky ? [
                    'text_max_graphemes' => 300, 'text_max_bytes' => 3000,
                    'images_max' => 4, 'image_max_bytes' => 2_000_000,
                ] : null),
            ];
        }, array_keys(self::NAMES), self::NAMES);
    }
}
