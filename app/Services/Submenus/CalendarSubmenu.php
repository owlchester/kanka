<?php

namespace App\Services\Submenus;

use App\Models\Calendar;
use App\Models\Entity;
use App\Models\Post;

class CalendarSubmenu extends BaseSubmenu
{
    public function extra(): array
    {
        /** @var Calendar $calendar */
        $calendar = $this->entity->child;
        // @phpstan-ignore-next-line
        $count = $calendar->calendarEvents()->whereHasMorph('remindable', [Entity::class, Post::class])->count();
        $items = [];
        if ($count > 0) {
            $items['second']['events'] = [
                'name' => __('crud.tabs.reminders'),
                'route' => 'calendars.events',
                'count' => $count,
            ];
        }

        return $items;
    }
}
