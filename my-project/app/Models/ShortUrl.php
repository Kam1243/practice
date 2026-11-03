<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShortUrl extends Model
{
    use HasFactory;

    protected $fillable = ['original_url','short_code','user_id','company_id','number_clicked'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // Scopes for visibility
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        if ($user->isAdmin()) {
            return $query->where('company_id', $user->company_id);
        }

        if ($user->isMember()) {
            return $query->where('user_id', $user->id);
        }

        return $query->whereRaw('0 = 1');
    }

//    public function adminUser()
//    {
//     return $this->hasMany(User::class,'id')
//     ->where('role_id',2);
//    }



}
