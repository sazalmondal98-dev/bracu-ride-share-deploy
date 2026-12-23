<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPaymentMethod extends Model
{
    protected $fillable = ['user_id', 'method', 'wallet_identifier'];

    protected $hidden = ['wallet_identifier'];

    protected function casts(): array
    {
        return ['wallet_identifier' => 'encrypted'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}