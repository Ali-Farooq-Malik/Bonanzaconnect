<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CronTask extends Model
{
    use HasFactory;

    public static function checkOngoingJob()
    {
        return false;
    }

    public static function startJob()
    {
        return true;
    }

    public static function endJob()
    {
        return true;
    }
}
