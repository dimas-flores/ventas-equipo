<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyProfile extends Model
{
    protected $table = 'businesses';

    protected $fillable = [
        'name',
        'nit_ruc',
        'receipt_series',
        'business_activity',
        'email',
        'website',
        'phone',
        'mobile',
        'address',
        'district',
        'province',
        'department',
        'country',
        'logo',
        'icon',
    ];
}
