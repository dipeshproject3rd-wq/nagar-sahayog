<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('nagar:prune-temp-uploads')->hourly();
