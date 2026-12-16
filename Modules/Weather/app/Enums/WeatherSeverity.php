<?php

namespace Modules\Weather\Enums;

enum WeatherSeverity: string
{
    case Normal = 'normal';
    case Moderate = 'moderate';
    case Severe = 'severe';
}
