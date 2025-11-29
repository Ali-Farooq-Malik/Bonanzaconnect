<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MpErpConnectionFlow extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'smp_id',
        'status'
    ];

    public static function getConnectionFlowArr($smp_id)
    {
        $retArr = [];

        $mpErpConnectionFlows = MpErpConnectionFlow::where('smp_id', $smp_id)->get();
        foreach ($mpErpConnectionFlows as $mpErpConnectionFlow) {
            $retArr[$mpErpConnectionFlow->task_id] = $mpErpConnectionFlow->status;
        }

        return $retArr;
    }
}
