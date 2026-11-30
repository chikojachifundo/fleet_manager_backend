<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class VehicleCertificate extends Model implements Auditable
{
    /** @use HasFactory<\Database\Factories\VehicleCertificateFactory> */
    use HasFactory;
    use \OwenIt\Auditing\Auditable;


    protected $guarded = [];
    protected $appends = ['formatted_issue_date', 'formatted_expiry_date'];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function getFormattedIssueDateAttribute()
    {
        return Carbon::createFromFormat('Y-m-d', $this->attributes['issue_date'])->format('d-M-Y');
    }

    public function getFormattedExpiryDateAttribute()
    {
        return Carbon::createFromFormat('Y-m-d', $this->attributes['expiry_date'])->format('d-M-Y');
    }
}
