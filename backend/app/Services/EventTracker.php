<?php

namespace App\Services;

use App\Enums\EventType;
use App\Models\AnalyticsEvent;
use App\Models\Project;
use App\Models\Property;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * تسجيل إحصائيات العقارات والمشاريع والسيارات:
 * المشاهدات (مع منع التكرار من نفس الزائر خلال 6 ساعات)، نقرات واتساب، نقرات الاتصال، المشاركة.
 */
class EventTracker
{
    /**
     * @return array{counted:bool,views_count:int,whatsapp_clicks:int,call_clicks:int,shares_count:int}
     */
    public function track(Property|Project|Vehicle $model, Request $request): array
    {
        /** @var EventType $type */
        $type = EventType::from((string) $request->input('type'));
        $ipHash = hash('sha256', ($request->ip() ?? 'unknown').'|'.config('app.key'));
        $counted = true;

        if ($type === EventType::View) {
            $dedupeKey = 'evt:view:'.$model->getMorphClass().':'.$model->id.':'.$ipHash;
            // نفس الزائر لا تُحسب زيارته أكثر من مرة كل 6 ساعات
            $counted = Cache::add($dedupeKey, 1, now()->addHours(6));

            if ($counted) {
                $model->increment('views_count');
            }
        } else {
            $column = match ($type) {
                EventType::WhatsappClick => 'whatsapp_clicks',
                EventType::CallClick => 'call_clicks',
                EventType::Share => 'shares_count',
                default => null,
            };

            if ($column) {
                $model->increment($column);
            }
        }

        if ($counted) {
            /** @var AnalyticsEvent $event */
            $event = $model->events()->make([
                'event_type' => $type,
                'ip_hash' => $ipHash,
                'created_at' => now(),
            ]);
            $event->save();
        }

        $model->refresh();

        return [
            'counted' => $counted,
            'views_count' => (int) $model->views_count,
            'whatsapp_clicks' => (int) $model->whatsapp_clicks,
            'call_clicks' => (int) $model->call_clicks,
            'shares_count' => (int) $model->shares_count,
        ];
    }
}
