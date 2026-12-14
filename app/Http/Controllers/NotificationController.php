<?php

namespace App\Http\Controllers;

use App\Models\UserNotificationPreference;
use App\Services\StaffNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            StaffNotificationService::recentForUser($request->user())
        );
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        StaffNotificationService::markRead($request->user(), $id);

        return response()->json([
            'ok' => true,
            'unread_count' => StaffNotificationService::recentForUser($request->user())['unread_count'],
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        StaffNotificationService::markAllRead($request->user());

        return response()->json([
            'ok' => true,
            'unread_count' => 0,
        ]);
    }

    public function clearAll(): JsonResponse
    {
        StaffNotificationService::clearAll();

        return response()->json([
            'ok' => true,
            'unread_count' => 0,
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse|RedirectResponse
    {
        $soundKeys = array_keys(UserNotificationPreference::availableSounds());
        $allowedKeys = array_merge(['default'], $soundKeys);

        $data = $request->validate([
            'sound_mode' => ['required', 'in:default,enabled,disabled'],
            'sound_key' => ['required_without_all:order_sound_key,reservation_sound_key,low_stock_sound_key', 'nullable', Rule::in($allowedKeys)],
            'order_sound_key' => ['nullable', Rule::in($allowedKeys)],
            'reservation_sound_key' => ['nullable', Rule::in($allowedKeys)],
            'low_stock_sound_key' => ['nullable', Rule::in($allowedKeys)],
            'volume' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $soundEnabled = match ($data['sound_mode']) {
            'enabled' => true,
            'disabled' => false,
            default => null,
        };

        $normalize = static fn (?string $val): ?string => ($val === null || $val === 'default') ? null : $val;

        $existing = UserNotificationPreference::where('user_id', $request->user()->id)->first();

        $orderSoundKey = array_key_exists('order_sound_key', $data)
            ? $normalize($data['order_sound_key'])
            : (array_key_exists('sound_key', $data) ? $normalize($data['sound_key']) : $existing?->order_sound_key);

        $reservationSoundKey = array_key_exists('reservation_sound_key', $data)
            ? $normalize($data['reservation_sound_key'])
            : $existing?->reservation_sound_key;

        $lowStockSoundKey = array_key_exists('low_stock_sound_key', $data)
            ? $normalize($data['low_stock_sound_key'])
            : $existing?->low_stock_sound_key;

        $legacySoundKey = array_key_exists('sound_key', $data)
            ? $normalize($data['sound_key'])
            : ($orderSoundKey ?? $existing?->sound_key);

        UserNotificationPreference::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'sound_enabled' => $soundEnabled,
                'sound_key' => $legacySoundKey,
                'order_sound_key' => $orderSoundKey,
                'reservation_sound_key' => $reservationSoundKey,
                'low_stock_sound_key' => $lowStockSoundKey,
                'volume' => (int) $data['volume'],
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'sound' => StaffNotificationService::resolveSoundPreferences($request->user()),
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Your personal notification sound preferences have been saved.');
    }
}
