<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('stock:alert')->dailyAt('07:00')->onOneServer();
