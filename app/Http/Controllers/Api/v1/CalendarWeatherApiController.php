<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\AddCalendarWeather as Request;
use App\Http\Resources\CalendarWeatherResource as Resource;
use App\Models\Calendar;
use App\Models\CalendarWeather;
use App\Models\Campaign;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CalendarWeatherApiController extends ApiController
{
    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign, Calendar $calendar)
    {
        $this->authorize('access', $campaign);

        return Resource::collection($calendar
            ->calendarWeather()
            ->paginate());
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function show(Campaign $campaign, Calendar $calendar, CalendarWeather $calendarWeather)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $calendar->entity);
        $this->ensureBelongsTo($calendar->campaign_id, $campaign->id);
        $this->ensureBelongsTo($calendarWeather->calendar_id, $calendar->id);

        return new Resource($calendarWeather);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign, Calendar $calendar)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $calendar->entity);
        $data = $request->validated();
        $data['calendar_id'] = $calendar->id;
        $model = CalendarWeather::create($data);

        return new Resource($model);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function update(Request $request, Campaign $campaign, Calendar $calendar, CalendarWeather $calendarWeather)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $calendar->entity);
        $this->ensureBelongsTo($calendar->campaign_id, $campaign->id);
        $this->ensureBelongsTo($calendarWeather->calendar_id, $calendar->id);
        $calendarWeather->update($request->validated());

        return new Resource($calendarWeather);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, Calendar $calendar, CalendarWeather $calendarWeather)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $calendar->entity);
        $this->ensureBelongsTo($calendar->campaign_id, $campaign->id);
        $this->ensureBelongsTo($calendarWeather->calendar_id, $calendar->id);
        $calendarWeather->delete();

        return response()->json(null, 204);
    }
}
