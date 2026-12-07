<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('nazorat:backup')->dailyAt('02:00')->withoutOverlapping();
